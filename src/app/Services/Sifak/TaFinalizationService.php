<?php

namespace App\Services\Sifak;

use App\Jobs\Sifak\CompileTaDocumentJob;
use App\Models\StoredFile;
use App\Models\TaDocument;
use App\Models\TaDocumentVersion;
use App\Models\TugasAkhir;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;
use App\Services\Shared\Storage\TenantStorageService;
use App\Support\Documents\SimplePdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * M7 — validasi kelengkapan, kompilasi dokumen utuh, dan finalisasi (Gambar 4.16):
 * seluruh bab disetujui -> validasi kelengkapan bab dan format daftar pustaka -> job latar belakang
 * mengompilasi PDF/DOCX sesuai template tenant -> dokumen siap didaftarkan sidang (M1) ->
 * setelah lulus sidang, status final dan diarsipkan ke repositori.
 */
class TaFinalizationService
{
    public function __construct(
        private readonly TaProgressService $progress,
        private readonly TaRepositoryService $repository,
        private readonly TenantStorageService $storage,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function checklist(TugasAkhir $ta): array
    {
        $readiness = $this->progress->readiness($ta);

        return [
            'judul' => filled($ta->judul),
            'pembimbing' => filled($ta->pembimbing_1_id) && $ta->supervisionApproved(),
            'required_sections_approved' => $readiness['pending_sections'] === [],
            'required_sections_filled' => $this->missingSections($ta) === [],
            'bibliography_format' => $this->bibliographyErrors($ta) === [],
            'metadata' => filled($ta->program_studi_id) && filled($ta->mahasiswa_id),
            'unresolved_comments' => ! $ta->documents()->whereHas('currentVersion.comments', fn ($query) => $query->where('status', 'open'))->exists(),
        ];
    }

    /**
     * Pesan kekurangan dokumen agar mahasiswa dapat melengkapi (cabang "Dokumen valid? Tidak").
     *
     * @return list<string>
     */
    public function problems(TugasAkhir $ta): array
    {
        $checklist = $this->checklist($ta);
        $problems = [];

        if (! $checklist['judul']) {
            $problems[] = 'Judul TA belum diisi.';
        }

        if (! $checklist['pembimbing']) {
            $problems[] = 'Pembimbing belum menyetujui pembimbingan.';
        }

        if (! $checklist['required_sections_approved']) {
            $problems[] = 'Bab belum disetujui pembimbing: ' . implode(', ', $this->progress->readiness($ta)['pending_sections']) . '.';
        }

        if (! $checklist['required_sections_filled']) {
            $problems[] = 'Bagian wajib belum diisi: ' . implode(', ', $this->missingSections($ta)) . '.';
        }

        foreach ($this->bibliographyErrors($ta) as $error) {
            $problems[] = $error;
        }

        if (! $checklist['metadata']) {
            $problems[] = 'Metadata mahasiswa/program studi belum lengkap.';
        }

        if (! $checklist['unresolved_comments']) {
            $problems[] = 'Masih ada komentar pembimbing yang belum diselesaikan.';
        }

        return $problems;
    }

    /**
     * Validasi lalu kompilasi dokumen utuh di latar belakang (dokumen dikompilasi hanya apabila
     * seluruh bab disetujui dosen pembimbing).
     */
    public function finalize(TugasAkhir $ta): TugasAkhir
    {
        $problems = $this->problems($ta);

        if ($problems !== []) {
            throw ValidationException::withMessages(['ta' => array_merge(['Dokumen belum valid, mohon lengkapi:'], $problems)]);
        }

        $ta->update(['status' => 'compiling']);
        $this->audit->record('TA_COMPILATION_QUEUED', 'M7', $ta, [], ['checklist' => $this->checklist($ta)]);

        CompileTaDocumentJob::dispatchFlow($ta->tenant_id, $ta->id, Auth::id());

        return $ta->fresh();
    }

    /**
     * Isi job kompilasi: dokumen utuh PDF dan DOCX sesuai template tenant -> siap didaftarkan sidang.
     */
    public function compile(TugasAkhir $ta): TugasAkhir
    {
        $sections = $this->orderedSections($ta);

        if ($sections->isEmpty()) {
            throw ValidationException::withMessages(['ta' => 'Kompilasi ditolak, belum ada isi dokumen TA.']);
        }

        $base = ($ta->mahasiswa?->nim ?? $ta->id) . '/final/tugas_akhir_' . now()->format('YmdHis');
        $pdf = $this->buildPdf($ta, $sections);
        $pdfFile = $this->storeFile($ta, $base . '.pdf', $pdf, 'application/pdf');
        $docxFile = null;

        if (in_array('docx', config('sifak_flow.m7.compile_formats', []), true) && class_exists(ZipArchive::class)) {
            $docx = $this->buildDocx($ta, $sections);
            $docxFile = $docx !== null ? $this->storeFile($ta, $base . '.docx', $docx, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') : null;
        }

        $anchor = $ta->documents()->orderBy('id')->first();
        $version = TaDocumentVersion::create([
            'tenant_id' => $ta->tenant_id,
            'ta_document_id' => $anchor->id,
            'version_number' => ((int) $anchor->versions()->max('version_number')) + 1,
            'stored_file_id' => $pdfFile->id,
            'submitted_by' => Auth::id(),
            'submitted_at' => now(),
            'change_summary' => 'Kompilasi dokumen utuh (PDF' . ($docxFile ? '/DOCX' : '') . ') sesuai template tenant',
            'status' => 'reviewed',
            'checksum' => $pdfFile->checksum,
        ]);

        $ta->update([
            'final_document_version_id' => $version->id,
            'compiled_pdf_file_id' => $pdfFile->id,
            'compiled_docx_file_id' => $docxFile?->id,
            'compiled_at' => now(),
            'status' => 'ready_for_sidang',
            'progress_percent' => 100,
        ]);

        $this->audit->record('TA_DOCUMENT_COMPILED', 'M7', $ta, [], ['pdf_file_id' => $pdfFile->id, 'docx_file_id' => $docxFile?->id]);
        $this->notifications->notifyMany(
            collect([$ta->mahasiswa?->user_id, $ta->pembimbing1?->user_id]),
            'TA_DOCUMENT_COMPILED',
            'Dokumen TA Siap Didaftarkan Sidang',
            'Dokumen utuh "' . $ta->judul . '" telah dikompilasi dan siap didaftarkan sidang.',
            $ta
        );

        return $ta->fresh();
    }

    /**
     * Setelah dinyatakan lulus sidang: dokumen berstatus final dan diarsipkan ke repositori.
     */
    public function finalizeAfterDefense(TugasAkhir $ta): TugasAkhir
    {
        if (! $ta->final_document_version_id) {
            $this->compile($ta);
            $ta->refresh();
        }

        $ta->update(['status' => 'final', 'finalized_at' => now()]);
        $ta->documents()->whereIn('status', ['approved'])->update(['status' => 'final']);

        $item = $this->repository->createOrUpdate($ta->fresh(), ['status' => 'archived']);
        $this->repository->publish($item);

        $this->audit->record('TA_FINALIZED_AFTER_DEFENSE', 'M7', $ta, [], ['repository_item_id' => $item->id]);

        return $ta->fresh();
    }

    /**
     * @return list<string>
     */
    private function missingSections(TugasAkhir $ta): array
    {
        $filled = $ta->documents()
            ->with(['section', 'currentVersion'])
            ->get()
            ->filter(fn (TaDocument $document) => $document->currentVersion && (filled($document->currentVersion->content) || $document->currentVersion->stored_file_id))
            ->map(fn (TaDocument $document) => $document->section?->code)
            ->all();

        return array_values(array_diff(config('sifak_flow.m7.required_sections', []), $filled));
    }

    /**
     * Format daftar pustaka: jumlah entri minimal dan setiap entri memuat penulis, tahun, dan judul
     * (gaya APA: "Nama, A. (2024). Judul ...").
     *
     * @return list<string>
     */
    private function bibliographyErrors(TugasAkhir $ta): array
    {
        $document = $ta->documents()->whereHas('section', fn ($query) => $query->where('code', 'DAFTAR_PUSTAKA'))->with('currentVersion')->first();
        $content = (string) $document?->currentVersion?->content;

        if ($content === '') {
            // Daftar pustaka diunggah sebagai berkas: format diperiksa pembimbing secara manual.
            return $document?->currentVersion?->stored_file_id ? [] : ['Daftar pustaka belum diisi.'];
        }

        $entries = collect(preg_split('/\r\n|\r|\n/', strip_tags($content)))->map(fn ($line) => trim($line))->filter()->values();
        $errors = [];
        $min = (int) config('sifak_flow.m7.min_bibliography_entries', 5);

        if ($entries->count() < $min) {
            $errors[] = "Daftar pustaka minimal {$min} entri (saat ini {$entries->count()}).";
        }

        $invalid = $entries->reject(fn (string $entry) => (bool) preg_match('/^[^()]{2,}\(\s*(\d{4}[a-z]?|n\.d\.|t\.t\.)\s*\)\.?\s+.{5,}/iu', $entry));

        if ($invalid->isNotEmpty()) {
            $errors[] = 'Format daftar pustaka tidak sesuai (Penulis. (Tahun). Judul.) pada ' . $invalid->count() . ' entri, contoh: "' . str($invalid->first())->limit(60) . '".';
        }

        return $errors;
    }

    /**
     * @return Collection<int, array{code: string, name: string, content: string}>
     */
    private function orderedSections(TugasAkhir $ta): Collection
    {
        return $ta->documents()
            ->with(['section', 'currentVersion'])
            ->get()
            ->filter(fn (TaDocument $document) => $document->currentVersion)
            ->sortBy(fn (TaDocument $document) => $document->section?->sequence ?? 999)
            ->map(fn (TaDocument $document) => [
                'code' => (string) $document->section?->code,
                'name' => (string) ($document->section?->name ?? 'Bagian'),
                'content' => filled($document->currentVersion->content)
                    ? trim(html_entity_decode(strip_tags((string) $document->currentVersion->content), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                    : '[Isi bagian ini berupa berkas unggahan versi ' . $document->currentVersion->version_number . '.]',
            ])
            ->values();
    }

    private function buildPdf(TugasAkhir $ta, Collection $sections): string
    {
        $pdf = (new SimplePdf($ta->judul ?? 'Tugas Akhir'))
            ->space(120)
            ->heading(strtoupper((string) $ta->judul), 16)
            ->space(30)
            ->paragraph('TUGAS AKHIR', 12, bold: true, align: 'center')
            ->space(30)
            ->paragraph((string) $ta->mahasiswa?->name, 12, align: 'center')
            ->paragraph((string) $ta->mahasiswa?->nim, 12, align: 'center')
            ->space(30)
            ->paragraph('Pembimbing: ' . ($ta->pembimbing1?->name ?? '-'), 11, align: 'center')
            ->paragraph(strtoupper((string) ($ta->programStudi?->name ?? '')), 11, align: 'center');

        foreach ($sections as $section) {
            $pdf->space(40)->heading(strtoupper($section['name']), 13)->space(8)->paragraph($section['content']);
        }

        return $pdf->output();
    }

    private function buildDocx(TugasAkhir $ta, Collection $sections): ?string
    {
        $paragraph = fn (string $text, bool $bold = false, bool $center = false) => '<w:p>' . ($center ? '<w:pPr><w:jc w:val="center"/></w:pPr>' : '')
            . '<w:r>' . ($bold ? '<w:rPr><w:b/></w:rPr>' : '') . '<w:t xml:space="preserve">' . htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</w:t></w:r></w:p>';

        $body = $paragraph(strtoupper((string) $ta->judul), true, true)
            . $paragraph('TUGAS AKHIR', true, true)
            . $paragraph((string) $ta->mahasiswa?->name . ' (' . $ta->mahasiswa?->nim . ')', false, true)
            . $paragraph('Pembimbing: ' . ($ta->pembimbing1?->name ?? '-'), false, true);

        foreach ($sections as $section) {
            $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>' . $paragraph(strtoupper($section['name']), true, true);

            foreach (preg_split('/\r\n|\r|\n/', $section['content']) as $line) {
                $body .= $paragraph($line);
            }
        }

        $temp = tempnam(sys_get_temp_dir(), 'sifak_docx_');
        $zip = new ZipArchive();

        if ($zip->open($temp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>' . $body . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="2268" w:right="1701" w:bottom="1701" w:left="2268" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr></w:body></w:document>');
        $zip->close();

        $contents = (string) file_get_contents($temp);
        @unlink($temp);

        return $contents;
    }

    private function storeFile(TugasAkhir $ta, string $relative, string $content, string $mime): StoredFile
    {
        $path = $this->storage->put('ta', $relative, $content);

        return StoredFile::create([
            'tenant_id' => $ta->tenant_id,
            'module' => 'ta',
            'owner_type' => TugasAkhir::class,
            'owner_id' => (string) $ta->id,
            'original_name' => basename($relative),
            'stored_name' => basename($path),
            'disk' => config('filesystems.default'),
            'path' => $path,
            'mime_type' => $mime,
            'size' => strlen($content),
            'checksum' => hash('sha256', $content),
            'version' => 1,
            'status' => 'active',
            'uploaded_by' => Auth::id(),
        ]);
    }
}
