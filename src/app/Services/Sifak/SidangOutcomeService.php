<?php

namespace App\Services\Sifak;

use App\Models\SidangRegistration;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;

/**
 * M1 — tindak lanjut hasil sidang (Gambar 4.10, setelah penguji menginput hasil dan revisi):
 * berita acara PDF dibuat, status studi diperbarui, dan dokumen TA diarsipkan ke M7.
 */
class SidangOutcomeService
{
    private const PASSING_DECISIONS = ['lulus'];

    public function __construct(
        private readonly SidangDocumentService $documents,
        private readonly TaFinalizationService $finalization,
        private readonly MonitoringEvaluationService $monitoring,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function process(SidangRegistration $registration): void
    {
        $registration->loadMissing(['result', 'type', 'mahasiswa', 'tugasAkhir', 'assignments.dosen']);
        $result = $registration->result;

        if (! $result) {
            return;
        }

        $minute = $this->documents->generateMinutes($registration);
        $passed = in_array($result->decision, self::PASSING_DECISIONS, true);
        $isFinalDefense = $this->isFinalDefense($registration);
        $mahasiswa = $registration->mahasiswa;

        if ($mahasiswa) {
            $stage = match (true) {
                $passed && $isFinalDefense => 'lulus_sidang_ta',
                $passed => 'lulus_sempro',
                $isFinalDefense => 'mengulang_sidang_ta',
                default => 'mengulang_sempro',
            };

            $payload = $mahasiswa->profile_payload ?? [];
            $payload['tahap_studi'] = $stage;
            $payload['tahap_studi_updated_at'] = now()->toDateTimeString();
            $updates = ['profile_payload' => $payload];

            // Lulus sidang TA tanpa revisi terbuka: status studi menjadi lulus.
            if ($passed && $isFinalDefense && ! $registration->revisions()->whereNotIn('status', ['validated', 'resolved', 'closed'])->exists()) {
                $updates['status'] = 'graduated';
            }

            $mahasiswa->update($updates);
            $this->audit->record('STUDY_STATUS_UPDATED', 'M1', $mahasiswa, [], ['tahap_studi' => $stage, 'status' => $updates['status'] ?? $mahasiswa->status]);
        }

        // Sidang TA lulus -> dokumen TA berstatus final dan diarsipkan ke repositori M7.
        if ($passed && $isFinalDefense && $registration->tugasAkhir) {
            $this->finalization->finalizeAfterDefense($registration->tugasAkhir);
        }

        if ($mahasiswa) {
            $this->monitoring->evaluate($mahasiswa->fresh());
        }

        $this->notifications->notifyMany(
            collect([$mahasiswa?->user_id])->merge($registration->assignments->pluck('dosen.user_id')),
            'SIDANG_RESULT_PUBLISHED',
            'Hasil Sidang Ditetapkan',
            'Hasil ' . ($registration->type?->name ?? 'sidang') . ': ' . str_replace('_', ' ', $result->decision) . ' (nilai ' . $result->final_score . '). Berita acara tersedia.',
            $minute
        );
    }

    private function isFinalDefense(SidangRegistration $registration): bool
    {
        $code = strtoupper((string) $registration->type?->code);

        return $code !== '' && ! str_contains($code, 'SEMPRO') && ! str_contains($code, 'PROPOSAL');
    }
}
