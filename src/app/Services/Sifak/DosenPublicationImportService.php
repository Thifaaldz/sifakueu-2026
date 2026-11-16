<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\DosenPublikasi;
use App\Services\Shared\Audit\AuditService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * M5 — impor data publikasi dosen hasil ekspor Google Scholar, SINTA, atau Scopus (CSV)
 * ke profil dosen, lalu rumpun ilmu dosen ditetapkan ulang (Gambar 4.14).
 *
 * Kolom CSV yang dikenali (header tidak peka huruf besar/kecil):
 * nidn | email | nama_dosen, title | judul, year | tahun, type | jenis, publisher | penerbit | source title,
 * doi | doi_url | link, field | bidang, keywords | kata_kunci | author keywords.
 */
class DosenPublicationImportService
{
    public function __construct(
        private readonly RumpunIlmuService $rumpun,
        private readonly AuditService $audit,
    ) {}

    /**
     * @return array{imported: int, skipped: int, dosen: int, errors: list<string>, rumpun: array<int, string|null>}
     */
    public function importCsv(string $contents, string $source = 'manual', ?Dosen $defaultDosen = null): array
    {
        if (! in_array($source, config('sifak_flow.m5.publication_import_sources', []), true)) {
            throw ValidationException::withMessages(['source' => 'Sumber publikasi tidak dikenal.']);
        }

        $rows = $this->parse($contents);

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV kosong atau header tidak dikenali.']);
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $touched = [];

        foreach ($rows as $line => $row) {
            $dosen = $this->resolveDosen($row) ?? $defaultDosen;
            $title = trim((string) ($row['title'] ?? ''));

            if (! $dosen || $title === '') {
                $skipped++;
                $errors[] = 'Baris ' . ($line + 2) . ': ' . (! $dosen ? 'dosen tidak ditemukan (NIDN/email).' : 'judul kosong.');

                continue;
            }

            DosenPublikasi::updateOrCreate(
                ['tenant_id' => $dosen->tenant_id, 'dosen_id' => $dosen->id, 'title' => Str::limit($title, 250, '')],
                [
                    'year' => is_numeric($row['year'] ?? null) ? (int) $row['year'] : null,
                    'type' => $row['type'] ?? null,
                    'publisher' => $row['publisher'] ?? null,
                    'doi_url' => $row['doi_url'] ?? null,
                    'field' => $row['field'] ?? null,
                    'keywords' => $this->keywords($row['keywords'] ?? null),
                    'source' => $source,
                ]
            );

            $imported++;
            $touched[$dosen->id] = $dosen;
        }

        $rumpun = [];
        foreach ($touched as $dosen) {
            $rumpun[$dosen->id] = $this->rumpun->determineForDosen($dosen->fresh())['name'] ?? null;
        }

        $this->audit->record('DOSEN_PUBLICATION_IMPORTED', 'M5', null, [], [
            'source' => $source,
            'imported' => $imported,
            'skipped' => $skipped,
            'dosen' => count($touched),
        ]);

        return ['imported' => $imported, 'skipped' => $skipped, 'dosen' => count($touched), 'errors' => array_slice($errors, 0, 20), 'rumpun' => $rumpun];
    }

    /**
     * @return list<array<string, string>>
     */
    private function parse(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $contents));

        if (count($lines) < 2) {
            return [];
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($column) => $this->normalizeHeader((string) $column), str_getcsv($lines[0], $delimiter));
        $rows = [];

        foreach (array_slice($lines, 1) as $line) {
            if (trim($line) === '') {
                continue;
            }

            $values = str_getcsv($line, $delimiter);
            $row = [];

            foreach ($header as $index => $key) {
                if ($key !== null && isset($values[$index]) && trim($values[$index]) !== '') {
                    $row[$key] = trim($values[$index]);
                }
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private function normalizeHeader(string $column): ?string
    {
        $column = Str::of($column)->lower()->trim()->replace(['-', ' '], '_')->value();

        return match ($column) {
            'nidn', 'nidn_dosen' => 'nidn',
            'email', 'email_dosen' => 'email',
            'nama', 'nama_dosen', 'dosen', 'author', 'authors' => 'name',
            'title', 'judul', 'judul_publikasi', 'document_title' => 'title',
            'year', 'tahun', 'publication_year' => 'year',
            'type', 'jenis', 'document_type' => 'type',
            'publisher', 'penerbit', 'source_title', 'jurnal', 'journal' => 'publisher',
            'doi', 'doi_url', 'link', 'url' => 'doi_url',
            'field', 'bidang', 'subject_area' => 'field',
            'keywords', 'kata_kunci', 'author_keywords', 'index_keywords' => 'keywords',
            default => null,
        };
    }

    private function resolveDosen(array $row): ?Dosen
    {
        if (filled($row['nidn'] ?? null)) {
            return Dosen::query()->where('nidn', $row['nidn'])->first();
        }

        if (filled($row['email'] ?? null)) {
            return Dosen::query()->where('email', $row['email'])->first();
        }

        return filled($row['name'] ?? null) ? Dosen::query()->where('name', $row['name'])->first() : null;
    }

    private function keywords(?string $value): array
    {
        return collect(preg_split('/[;,|]/', (string) $value))
            ->map(fn ($keyword) => trim($keyword))
            ->filter()
            ->values()
            ->all();
    }
}
