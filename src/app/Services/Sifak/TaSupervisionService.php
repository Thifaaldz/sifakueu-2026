<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\TaProgressLog;
use App\Models\TugasAkhir;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * M7 — pemilihan judul TA dan pembimbing (Gambar 4.16):
 * mahasiswa memilih/menginput judul -> rumpun ilmu judul ditentukan (TF-IDF + cosine) ->
 * dosen dengan rumpun sejalan dan tersedia direkomendasikan (profiling M5) -> mahasiswa memilih
 * pembimbing dari daftar rekomendasi -> dosen menyetujui (acc) atau menolak; bila ditolak,
 * mahasiswa memilih ulang. Konsultasi skripsi baru dibuka setelah acc.
 */
class TaSupervisionService
{
    public function __construct(
        private readonly RumpunIlmuService $rumpun,
        private readonly AdvisorRecommendationService $advisors,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function setTitle(TugasAkhir $ta, array $data): TugasAkhir
    {
        if ($ta->supervisionApproved() && $ta->pembimbing_1_id && ($data['judul'] ?? $ta->judul) !== $ta->judul && empty($data['force'])) {
            throw ValidationException::withMessages(['judul' => 'Judul tidak dapat diganti setelah pembimbing menyetujui; ajukan perubahan melalui pembimbing.']);
        }

        $ta->update(array_filter([
            'judul' => $data['judul'] ?? $ta->judul,
            'judul_en' => $data['judul_en'] ?? null,
            'topik' => $data['topik'] ?? null,
            'keywords' => $data['keywords'] ?? null,
        ], fn ($value) => $value !== null));

        $top = $this->rumpun->determineForTugasAkhir($ta->fresh());
        $this->log($ta, 'title_set', 'Judul ditetapkan; rumpun ilmu: ' . ($top['name'] ?? 'belum teridentifikasi') . '.');

        return $ta->fresh();
    }

    public function recommendSupervisors(TugasAkhir $ta, ?int $limit = null): Collection
    {
        return $this->advisors->recommend($ta, 'pembimbing', [], null, $limit);
    }

    public function chooseSupervisor(TugasAkhir $ta, Dosen $dosen): TugasAkhir
    {
        if ($ta->supervision_status === 'approved') {
            throw ValidationException::withMessages(['pembimbing' => 'Pembimbing sudah disetujui.']);
        }

        if (blank($ta->judul)) {
            throw ValidationException::withMessages(['judul' => 'Pilih atau input judul TA terlebih dahulu.']);
        }

        $recommended = $this->recommendSupervisors($ta, 100)->pluck('dosen_id')->all();

        if (! in_array($dosen->id, $recommended, true)) {
            throw ValidationException::withMessages(['pembimbing' => 'Dosen harus dipilih dari daftar rekomendasi (rumpun ilmu sejalan dan tersedia).']);
        }

        $ta->update([
            'proposed_pembimbing_id' => $dosen->id,
            'supervision_status' => 'pending',
            'supervision_note' => null,
            'supervision_responded_at' => null,
        ]);

        $this->log($ta, 'supervisor_requested', 'Mengajukan pembimbing: ' . $dosen->name . '.');

        if ($dosen->user_id) {
            $this->notifications->notifyMany(
                [$dosen->user_id],
                'TA_SUPERVISION_REQUESTED',
                'Permohonan Pembimbingan TA',
                ($ta->mahasiswa?->name ?? 'Mahasiswa') . ' (' . ($ta->mahasiswa?->nim ?? '-') . ') memohon pembimbingan untuk judul "' . $ta->judul . '".',
                $ta
            );
        }

        return $ta->fresh();
    }

    /**
     * Dosen menyetujui (acc) atau menolak permohonan pembimbingan.
     */
    public function respond(TugasAkhir $ta, Dosen $dosen, bool $approve, ?string $note = null): TugasAkhir
    {
        if ($ta->supervision_status !== 'pending' || (int) $ta->proposed_pembimbing_id !== (int) $dosen->id) {
            throw ValidationException::withMessages(['pembimbing' => 'Tidak ada permohonan pembimbingan untuk dosen ini.']);
        }

        if ($approve) {
            $ta->update([
                'pembimbing_1_id' => $dosen->id,
                'supervision_status' => 'approved',
                'supervision_note' => $note,
                'supervision_responded_at' => now(),
                'status' => in_array($ta->status, ['draft', null], true) ? 'active' : $ta->status,
            ]);

            app(TaService::class)->ensureDocuments($ta);
            $this->log($ta, 'supervisor_approved', 'Pembimbingan disetujui oleh ' . $dosen->name . '; konsultasi skripsi dibuka.');
        } else {
            $ta->update([
                'proposed_pembimbing_id' => null,
                'supervision_status' => 'rejected',
                'supervision_note' => $note,
                'supervision_responded_at' => now(),
            ]);

            $this->log($ta, 'supervisor_rejected', 'Pembimbingan ditolak oleh ' . $dosen->name . ($note ? ': ' . $note : '') . '. Mahasiswa memilih ulang.');
        }

        if ($ta->mahasiswa?->user_id) {
            $this->notifications->notifyMany(
                [$ta->mahasiswa->user_id],
                $approve ? 'TA_SUPERVISION_APPROVED' : 'TA_SUPERVISION_REJECTED',
                $approve ? 'Pembimbingan Disetujui' : 'Pembimbingan Ditolak',
                $approve
                    ? $dosen->name . ' menyetujui pembimbingan. Konsultasi skripsi dapat dimulai.'
                    : $dosen->name . ' belum dapat membimbing' . ($note ? ' (' . $note . ')' : '') . '. Silakan pilih ulang pembimbing dari daftar rekomendasi.',
                $ta
            );
        }

        return $ta->fresh();
    }

    private function log(TugasAkhir $ta, string $type, string $note): void
    {
        TaProgressLog::create([
            'tenant_id' => $ta->tenant_id,
            'tugas_akhir_id' => $ta->id,
            'progress_type' => $type,
            'old_status' => $ta->getOriginal('status'),
            'new_status' => $ta->status,
            'progress_percent' => (float) ($ta->progress_percent ?? 0),
            'note' => $note,
            'actor_id' => Auth::id(),
            'created_at' => now(),
        ]);

        $this->audit->record('TA_' . strtoupper($type), 'M7', $ta, [], ['note' => $note]);
    }
}
