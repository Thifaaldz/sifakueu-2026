<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\RevisionCycle;
use App\Models\StoredFile;
use App\Models\TaApproval;
use App\Models\TaComment;
use App\Models\TaDocument;
use App\Models\TaDocumentVersion;
use App\Models\TaProgressLog;
use App\Models\TugasAkhir;
use App\Models\TaReview;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\File\FileService;
use App\Services\Shared\Notification\NotificationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TaDocumentService
{
    public function __construct(
        private readonly FileService $files,
        private readonly TaProgressService $progress,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Gambar 4.16: mahasiswa menginput daftar isi, daftar pustaka, dan bab 1-5 berbasis template.
     * Setiap perubahan disimpan sebagai versi baru (tidak menimpa versi lama) dan dicatat pada log revisi.
     */
    public function saveContent(TaDocument $document, string $content, ?string $summary = null): TaDocumentVersion
    {
        $this->ensureConsultationOpen($document->tugasAkhir);

        if (blank(trim(strip_tags($content)))) {
            throw ValidationException::withMessages(['content' => 'Isi bagian tidak boleh kosong.']);
        }

        $current = $document->currentVersion;

        if ($current && $current->content === $content) {
            throw ValidationException::withMessages(['content' => 'Tidak ada perubahan dibanding versi terakhir.']);
        }

        $versionNumber = ((int) $document->versions()->max('version_number')) + 1;
        $version = TaDocumentVersion::create([
            'tenant_id' => $document->tenant_id,
            'ta_document_id' => $document->id,
            'version_number' => $versionNumber,
            'content' => $content,
            'submitted_by' => Auth::id(),
            'change_summary' => $summary ?: 'Perubahan isi ' . ($document->section?->name ?? 'bagian'),
            'status' => 'draft',
            'checksum' => hash('sha256', $content),
        ]);

        $document->update(['current_version_id' => $version->id, 'status' => 'draft']);
        $this->logRevision($document, $version, 'Versi ' . $versionNumber . ' disimpan: ' . $version->change_summary);
        $this->audit->record('TA_VERSION_SAVED', 'M7', $version, $current?->only(['id', 'version_number', 'checksum']) ?? [], $version->only(['id', 'version_number', 'checksum']));

        return $version;
    }

    /**
     * Template isi bagian sesuai jenis bagian (konfigurasi tenant sifak_m7.templates).
     */
    public function templateFor(TaDocument $document): string
    {
        return (string) config('sifak_m7.templates.' . ($document->section?->template_type ?? 'chapter'), '');
    }

    public function uploadVersion(TaDocument $document, UploadedFile $file, ?string $summary = null): TaDocumentVersion
    {
        $this->ensureConsultationOpen($document->tugasAkhir);

        $versionNumber = ((int) $document->versions()->max('version_number')) + 1;
        $ta = $document->tugasAkhir;
        $storedFile = $this->files->upload($file, 'ta', $document, [
            'directory' => ($ta->mahasiswa?->nim ?? $ta->id) . '/' . strtolower($document->section?->code ?? 'section'),
            'extensions' => config('sifak_m7.upload.extensions'),
            'max_kb' => config('sifak_m7.upload.max_kb'),
            'status' => 'active',
        ]);

        $version = TaDocumentVersion::create([
            'tenant_id' => $document->tenant_id,
            'ta_document_id' => $document->id,
            'version_number' => $versionNumber,
            'stored_file_id' => $storedFile->id,
            'submitted_by' => Auth::id(),
            'change_summary' => $summary,
            'status' => 'draft',
            'checksum' => $storedFile->checksum,
        ]);

        $document->update([
            'current_version_id' => $version->id,
            'status' => 'draft',
        ]);

        $this->logRevision($document, $version, 'Versi ' . $versionNumber . ' diunggah' . ($summary ? ': ' . $summary : '.'));
        $this->audit->record('TA_VERSION_UPLOADED', 'M7', $version, [], $version->toArray());

        return $version;
    }

    public function submit(TaDocument $document): TaDocumentVersion
    {
        $version = $document->currentVersion;

        if (! $version) {
            throw ValidationException::withMessages(['version' => 'Belum ada versi dokumen untuk disubmit.']);
        }

        $version->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'submitted_by' => Auth::id(),
        ]);
        $document->update(['status' => 'submitted']);
        $document->tugasAkhir->update(['status' => 'in_review']);

        foreach ([$document->tugasAkhir->pembimbing1, $document->tugasAkhir->pembimbing2] as $dosen) {
            if ($dosen?->user_id) {
                $this->notifications->create($dosen->user_id, 'TA_DOCUMENT_SUBMITTED', 'Dokumen TA Menunggu Review', 'Mahasiswa mengirim ' . $document->section->name . ' untuk direview.', reference: $document);
            }
        }

        $this->audit->record('TA_VERSION_SUBMITTED', 'M7', $version, [], $version->fresh()->toArray());

        return $version->fresh();
    }

    public function addComment(TaDocumentVersion $version, Dosen $reviewer, string $comment, array $meta = []): TaComment
    {
        $taComment = TaComment::create([
            'tenant_id' => $version->tenant_id,
            'ta_document_version_id' => $version->id,
            'reviewer_id' => $reviewer->id,
            'comment' => $comment,
            'page_reference' => $meta['page_reference'] ?? null,
            'section_reference' => $meta['section_reference'] ?? null,
            'status' => 'open',
        ]);

        $this->audit->record('TA_COMMENT_ADDED', 'M7', $taComment, [], $taComment->toArray());

        return $taComment;
    }

    public function requestRevision(TaDocumentVersion $version, Dosen $reviewer, string $summary): TaReview
    {
        $this->ensureSupervisor($version->document->tugasAkhir, $reviewer);

        $review = TaReview::create([
            'tenant_id' => $version->tenant_id,
            'ta_document_version_id' => $version->id,
            'reviewer_id' => $reviewer->id,
            'review_status' => 'revision_required',
            'summary' => $summary,
            'reviewed_at' => now(),
        ]);

        $version->update(['status' => 'reviewed']);
        $version->document->update(['status' => 'revision_required']);
        $version->document->tugasAkhir->update(['status' => 'revision']);

        RevisionCycle::firstOrCreate(
            ['tenant_id' => $version->tenant_id, 'tugas_akhir_id' => $version->document->tugas_akhir_id, 'status' => 'open'],
            ['source' => 'supervisor', 'started_at' => now()]
        );

        $this->logRevision($version->document, $version, 'Bab dikembalikan untuk direvisi: ' . $summary);
        $this->notifyStudent($version->document, 'TA_SECTION_REVISION', 'Bab Perlu Direvisi', ($version->document->section?->name ?? 'Bagian') . ' dikembalikan untuk direvisi: ' . $summary);
        $this->audit->record('TA_REVISION_REQUESTED', 'M7', $review, [], $review->toArray());

        return $review;
    }

    public function approve(TaDocumentVersion $version, Dosen $approver, ?string $note = null, ?float $score = null): TaApproval
    {
        $document = $version->document;
        $this->ensureSupervisor($document->tugasAkhir, $approver);

        if ($score !== null && ($score < 0 || $score > 100)) {
            throw ValidationException::withMessages(['score' => 'Nilai bab harus 0-100.']);
        }

        $document->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        $version->update(['status' => 'reviewed', 'score' => $score]);

        $approval = TaApproval::create([
            'tenant_id' => $document->tenant_id,
            'ta_document_id' => $document->id,
            'approver_id' => $approver->id,
            'approval_type' => 'section',
            'status' => 'approved',
            'note' => $note,
            'approved_at' => now(),
        ]);

        $this->progress->recalculate($document->tugasAkhir, 'Section approved: ' . $document->section?->code);
        $this->logRevision($document, $version, ($document->section?->name ?? 'Bagian') . ' disetujui' . ($score !== null ? ' dengan nilai ' . $score : '') . '.');
        $this->notifyStudent($document, 'TA_SECTION_APPROVED', 'Bab Disetujui', ($document->section?->name ?? 'Bagian') . ' telah disetujui pembimbing.');
        $this->audit->record('TA_SECTION_APPROVED', 'M7', $approval, [], $approval->toArray());

        return $approval;
    }

    /**
     * Konsultasi skripsi dimulai setelah pembimbingan disetujui (acc) dosen (Tabel 4.5).
     */
    private function ensureConsultationOpen(?TugasAkhir $ta): void
    {
        if (! $ta || ! $ta->supervisionApproved()) {
            throw ValidationException::withMessages(['ta' => 'Konsultasi skripsi belum dibuka: pembimbing belum menyetujui (acc) pembimbingan.']);
        }

        if (in_array($ta->status, ['final', 'finalized', 'archived'], true)) {
            throw ValidationException::withMessages(['ta' => 'Dokumen TA sudah final dan tidak dapat diubah.']);
        }
    }

    private function ensureSupervisor(?TugasAkhir $ta, Dosen $dosen): void
    {
        if ($ta && ! in_array($dosen->id, array_filter([$ta->pembimbing_1_id, $ta->pembimbing_2_id]), true)) {
            throw ValidationException::withMessages(['reviewer' => 'Hanya dosen pembimbing yang dapat menilai dan menyetujui bab.']);
        }
    }

    private function logRevision(TaDocument $document, TaDocumentVersion $version, string $note): void
    {
        $ta = $document->tugasAkhir;

        TaProgressLog::create([
            'tenant_id' => $document->tenant_id,
            'tugas_akhir_id' => $document->tugas_akhir_id,
            'progress_type' => 'revision_log',
            'old_status' => $ta?->status,
            'new_status' => $ta?->status,
            'progress_percent' => (float) ($ta?->progress_percent ?? 0),
            'note' => '[' . ($document->section?->code ?? 'SECTION') . ' v' . $version->version_number . '] ' . $note,
            'actor_id' => Auth::id(),
            'created_at' => now(),
        ]);
    }

    private function notifyStudent(TaDocument $document, string $type, string $title, string $message): void
    {
        if ($userId = $document->tugasAkhir?->mahasiswa?->user_id) {
            $this->notifications->create($userId, $type, $title, $message, reference: $document);
        }
    }
}
