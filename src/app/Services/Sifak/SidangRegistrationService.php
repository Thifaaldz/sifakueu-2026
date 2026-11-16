<?php

namespace App\Services\Sifak;

use App\Models\Mahasiswa;
use App\Models\SidangRegistration;
use App\Models\SidangType;
use App\Models\TugasAkhir;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SidangRegistrationService
{
    public function __construct(
        private readonly SidangRequirementService $requirements,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
        private readonly SidangVerificationService $examiners,
    ) {}

    /** Status yang boleh diajukan (draft baru, ditolak, atau diminta perbaikan). */
    public const SUBMITTABLE_STATUSES = ['draft', 'rejected', 'revision_required'];

    public function createForStudent(Mahasiswa $mahasiswa, SidangType $type, array $data = []): SidangRegistration
    {
        $ta = $data['tugas_akhir_id'] ?? TugasAkhir::query()->where('mahasiswa_id', $mahasiswa->id)->latest('id')->value('id');

        $registration = SidangRegistration::create([
            'tenant_id' => $mahasiswa->tenant_id,
            'sidang_type_id' => $type->id,
            'mahasiswa_id' => $mahasiswa->id,
            'tugas_akhir_id' => $ta,
            'semester_id' => $data['semester_id'] ?? null,
            'tahun_akademik_id' => $data['tahun_akademik_id'] ?? null,
            'registration_number' => $this->number($type),
            'status' => $data['status'] ?? 'draft',
        ]);

        $this->requirements->validate($registration);
        $this->audit->record('SIDANG_REGISTRATION_CREATED', 'M1', $registration, [], $registration->toArray());

        return $registration;
    }

    /**
     * Gambar 4.10 (Revisi 57): sistem memvalidasi SKS, IPK, prasyarat, dan kelengkapan berkas.
     * Tidak terpenuhi -> pendaftaran ditolak dan alasan ditampilkan ke mahasiswa.
     * Terpenuhi -> disimpan dengan status menunggu persetujuan rekomendasi penguji, lalu sistem
     * merekomendasikan penguji untuk disetujui Kaprodi.
     */
    public function submit(SidangRegistration $registration): SidangRegistration
    {
        if (! in_array($registration->status, self::SUBMITTABLE_STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Pendaftaran dengan status ini tidak dapat diajukan ulang.']);
        }

        $failures = $this->requirements->failures($registration);
        $old = $registration->toArray();

        if ($failures !== []) {
            $registration->update([
                'status' => 'rejected',
                'rejection_reason' => implode("\n", $failures),
            ]);

            $this->audit->record('SIDANG_REGISTRATION_REJECTED', 'M1', $registration, $old, $registration->fresh()->toArray());
            $this->notifyStudent($registration, 'SIDANG_REGISTRATION_REJECTED', 'Pendaftaran Sidang Ditolak', 'Syarat belum terpenuhi: ' . implode('; ', $failures));

            throw ValidationException::withMessages(['requirements' => array_merge(['Pendaftaran ditolak karena syarat belum terpenuhi:'], $failures)]);
        }

        $registration->update([
            'status' => SidangVerificationService::AWAITING_APPROVAL,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]);

        $this->audit->record('SIDANG_REGISTRATION_SUBMITTED', 'M1', $registration, $old, $registration->fresh()->toArray());
        $this->notifyStudent($registration, 'SIDANG_REGISTRATION_SUBMITTED', 'Pendaftaran Sidang Diterima', 'Pendaftaran memenuhi syarat dan menunggu persetujuan rekomendasi penguji oleh Kaprodi.');

        $this->examiners->proposeExaminers($registration->fresh());

        return $registration->fresh();
    }

    private function notifyStudent(SidangRegistration $registration, string $type, string $title, string $message): void
    {
        if ($userId = $registration->mahasiswa?->user_id) {
            $this->notifications->create($userId, $type, $title, $message, reference: $registration);
        }
    }

    private function number(SidangType $type): string
    {
        return $type->code . '-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
    }
}
