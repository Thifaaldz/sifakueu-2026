<?php

namespace App\Support\Siakad;

use Illuminate\Support\Str;
use ZipArchive;

/**
 * M4 — ekstraksi data dari berkas KRS/KHS hasil unduhan SIAKAD (Gambar 4.13):
 * NIM, semester, mata kuliah (kode, nama), SKS, dan nilai.
 *
 * Format yang didukung:
 * - CSV/TXT dengan header (nim, semester, kode_mk, nama_mk, sks, nilai) atau baris teks bebas;
 * - XLSX (lembar pertama) dengan header yang sama;
 * - PDF berbasis teks (bukan hasil pindai). PDF yang memakai font CID tanpa teks terbaca akan
 *   menghasilkan data kosong sehingga ditolak dan mahasiswa diminta mengunggah format CSV/XLSX.
 */
class KrsKhsExtractor
{
    /**
     * @return array{nim: ?string, semester: ?string, semester_number: ?int, declared_total_sks: ?int, ips: ?float, ipk: ?float, courses: list<array{code: string, name: ?string, sks: int, grade: ?string, score: ?float}>}
     */
    public function extract(string $path, string $extension): array
    {
        $extension = strtolower($extension);

        $rows = match ($extension) {
            'csv', 'txt' => $this->tabular((string) file_get_contents($path)),
            'xlsx' => $this->xlsxRows($path),
            'pdf' => null,
            default => [],
        };

        if ($rows !== null && $this->looksTabular($rows)) {
            return $this->fromTable($rows);
        }

        $text = match ($extension) {
            'pdf' => $this->pdfText((string) file_get_contents($path)),
            'xlsx' => implode("\n", array_map(fn ($row) => implode(' ', $row), $rows ?? [])),
            default => (string) file_get_contents($path),
        };

        return $this->fromText($text);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function looksTabular(array $rows): bool
    {
        $header = array_map(fn ($cell) => $this->key((string) $cell), $rows[0] ?? []);

        return in_array('code', $header, true) && in_array('sks', $header, true);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function fromTable(array $rows): array
    {
        $header = array_map(fn ($cell) => $this->key((string) $cell), array_shift($rows));
        $result = $this->emptyResult();

        foreach ($rows as $row) {
            $item = [];
            foreach ($header as $index => $key) {
                if ($key !== null) {
                    $item[$key] = trim((string) ($row[$index] ?? ''));
                }
            }

            $result['nim'] ??= ($item['nim'] ?? null) ?: null;
            $result['semester'] ??= ($item['semester'] ?? null) ?: null;

            if (blank($item['code'] ?? null)) {
                continue;
            }

            $result['courses'][] = [
                'code' => Str::upper(preg_replace('/\s+/', '', $item['code'])),
                'name' => $item['name'] ?? null,
                'sks' => (int) ($item['sks'] ?? 0),
                'grade' => $this->grade($item['grade'] ?? null),
                'score' => is_numeric($item['score'] ?? null) ? (float) $item['score'] : null,
            ];
        }

        $result['semester_number'] = $this->semesterNumber((string) $result['semester']);

        return $result;
    }

    private function fromText(string $text): array
    {
        $result = $this->emptyResult();
        $normalized = preg_replace("/[ \t]+/", ' ', str_replace("\r", "\n", $text));

        if (preg_match('/\bNIM\b\s*[:.]?\s*([0-9]{6,20})/i', $normalized, $match)) {
            $result['nim'] = $match[1];
        }

        if (preg_match('/\b(?:Semester|Periode|Tahun Akademik)\b\s*[:.]?\s*([^\n]{1,40})/i', $normalized, $match)) {
            $result['semester'] = trim($match[1]);
            $result['semester_number'] = $this->semesterNumber($match[1]);
        }

        if (preg_match('/Total\s+SKS\s*[:.]?\s*(\d{1,3})/i', $normalized, $match)) {
            $result['declared_total_sks'] = (int) $match[1];
        }

        if (preg_match('/\bIPS\b\s*[:.]?\s*([0-4][.,]\d{1,2})/i', $normalized, $match)) {
            $result['ips'] = (float) str_replace(',', '.', $match[1]);
        }

        if (preg_match('/\bIPK\b\s*[:.]?\s*([0-4][.,]\d{1,2})/i', $normalized, $match)) {
            $result['ipk'] = (float) str_replace(',', '.', $match[1]);
        }

        // Baris mata kuliah: [no] KODE NAMA SKS [NILAI]
        $pattern = '/^\s*(?:\d{1,3}[.)]?\s+)?([A-Z]{2,5}[- ]?\d{2,5}[A-Z]?)\s+(.+?)\s+(\d{1,2})(?:\s+([A-E][+-]?))?(?:\s+(\d{1,3}(?:[.,]\d+)?))?\s*$/m';

        if (preg_match_all($pattern, $normalized, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $result['courses'][] = [
                    'code' => Str::upper(preg_replace('/[\s-]+/', '', $match[1])),
                    'name' => trim($match[2]),
                    'sks' => (int) $match[3],
                    'grade' => $this->grade($match[4] ?? null),
                    'score' => isset($match[5]) && $match[5] !== '' ? (float) str_replace(',', '.', $match[5]) : null,
                ];
            }
        }

        return $result;
    }

    /**
     * @return list<list<string>>
     */
    private function tabular(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
        $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $contents), fn ($line) => trim($line) !== ''));

        if ($lines === []) {
            return [];
        }

        $delimiter = collect([',', ';', "\t"])->sortByDesc(fn ($candidate) => substr_count($lines[0], $candidate))->first();

        return array_map(fn ($line) => str_getcsv($line, $delimiter), $lines);
    }

    /**
     * @return list<list<string>>
     */
    private function xlsxRows(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            return [];
        }

        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $doc = @simplexml_load_string($xml);
            foreach ($doc?->si ?? [] as $si) {
                $shared[] = isset($si->t) ? (string) $si->t : implode('', array_map(fn ($r) => (string) $r->t, iterator_to_array($si->r ?? [], false)));
            }
        }

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheet === false || ! ($doc = @simplexml_load_string($sheet))) {
            return [];
        }

        $rows = [];
        foreach ($doc->sheetData->row ?? [] as $row) {
            $cells = [];
            foreach ($row->c as $cell) {
                $ref = preg_replace('/\d+/', '', (string) $cell['r']);
                $column = 0;
                foreach (str_split($ref) as $char) {
                    $column = $column * 26 + (ord($char) - 64);
                }

                $value = isset($cell->v) ? (string) $cell->v : (isset($cell->is->t) ? (string) $cell->is->t : '');
                $cells[$column - 1] = (string) $cell['t'] === 's' ? ($shared[(int) $value] ?? '') : $value;
            }

            if ($cells !== []) {
                $filled = array_fill(0, max(array_keys($cells)) + 1, '');
                $rows[] = array_replace($filled, $cells);
            }
        }

        return $rows;
    }

    /**
     * Ekstraksi teks sederhana dari PDF berbasis teks (stream FlateDecode / tanpa kompresi).
     */
    private function pdfText(string $pdf): string
    {
        $text = '';

        if (! preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams)) {
            return '';
        }

        foreach ($streams[1] as $stream) {
            $decoded = @gzuncompress($stream);
            $decoded = $decoded === false ? (@gzinflate($stream) ?: $stream) : $decoded;

            if (! str_contains($decoded, 'Tj') && ! str_contains($decoded, 'TJ')) {
                continue;
            }

            preg_match_all('/(\[(?:[^\]\\\\]|\\\\.)*\]\s*TJ|\((?:[^()\\\\]|\\\\.)*\)\s*(?:Tj|\'|")|T\*|Td|TD|Tm|ET)/s', $decoded, $ops);

            foreach ($ops[1] as $op) {
                if (in_array($op, ['T*', 'Td', 'TD', 'Tm', 'ET'], true)) {
                    $text .= "\n";

                    continue;
                }

                preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/s', $op, $strings);
                $text .= implode('', array_map(fn ($value) => stripcslashes($value), $strings[1])) . ' ';
            }
        }

        return preg_replace("/ *\n+ */", "\n", $text);
    }

    private function key(string $header): ?string
    {
        $header = Str::of($header)->lower()->trim()->replace(['-', ' ', '.'], '_')->value();

        return match ($header) {
            'nim', 'no_induk', 'nomor_induk_mahasiswa' => 'nim',
            'semester', 'periode', 'tahun_akademik', 'semester_akademik' => 'semester',
            'kode', 'kode_mk', 'kode_matakuliah', 'kode_mata_kuliah', 'kd_mk', 'course_code' => 'code',
            'nama', 'nama_mk', 'mata_kuliah', 'matakuliah', 'nama_mata_kuliah', 'course_name' => 'name',
            'sks', 'kredit', 'credit' => 'sks',
            'nilai', 'nilai_huruf', 'huruf', 'grade', 'huruf_mutu' => 'grade',
            'nilai_angka', 'angka', 'score', 'nilai_akhir' => 'score',
            default => null,
        };
    }

    private function grade(?string $grade): ?string
    {
        $grade = Str::upper(trim((string) $grade));

        return preg_match('/^[A-E][+-]?$/', $grade) ? $grade : null;
    }

    private function semesterNumber(string $value): ?int
    {
        return preg_match('/\b([1-9]|1[0-4])\b/', $value, $match) ? (int) $match[1] : null;
    }

    private function emptyResult(): array
    {
        return ['nim' => null, 'semester' => null, 'semester_number' => null, 'declared_total_sks' => null, 'ips' => null, 'ipk' => null, 'courses' => []];
    }
}
