<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\SidangAssignment;
use App\Models\SidangRegistration;
use App\Models\SidangSchedule;
use App\Models\User;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur penetapan penguji M1 sesuai Proposal Revisi 57 (BPMN Gambar 4.3, flowchart Gambar 4.10,
 * aturan bisnis Tabel 4.5):
 *
 *  1. Pendaftaran yang memenuhi syarat → sistem merekomendasikan penguji (tersedia, rumpun ilmu
 *     sejalan, belum 10 sidang) → status "menunggu persetujuan rekomendasi penguji".
 *  2. Kaprodi menyetujui (approval) rekomendasi.
 *  3. Admin Fakultas atau sistem menghubungi dosen untuk konfirmasi kesediaan.
 *  4. Dosen tidak bersedia → Admin Fakultas menindaklanjuti ke Kaprodi → Kaprodi mengubah penguji
 *     berdasarkan rekomendasi → dosen pengganti dihubungi kembali.
 *  5. Seluruh dosen bersedia → sistem memeriksa: bukan pembimbing, tidak bentrok jadwal, belum
 *     10 sidang. Tidak sesuai → dikembalikan ke Kaprodi untuk diubah.
 *  6. Sesuai → sistem mengalokasikan jadwal sidang bebas bentrok dan mengirim notifikasi.
 */
class SidangVerificationService
{
    public const AWAITING_APPROVAL = 'awaiting_examiner_approval';
    public const AWAITING_CONFIRMATION = 'awaiting_examiner_confirmation';
    public const DECLINED = 'examiner_declined';
    public const CHANGE_REQUIRED = 'examiner_change_required';

    /** Status pendaftaran yang penugasan pengujinya dapat diubah Kaprodi (setelah approval awal). */
    public const CHANGEABLE_STATUSES = [self::AWAITING_CONFIRMATION, self::DECLINED, self::CHANGE_REQUIRED];

    public function __construct(
        private readonly SidangRecommendationService $recommendations,
        private readonly SidangAssignmentService $assignments,
        private readonly SidangScheduleService $schedules,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function requiredExaminers(): int
    {
        return (int) config('sifak_flow.m1.required_examiners', 2);
    }

    /**
     * Langkah 1: sistem menyusun rekomendasi penguji untuk disetujui Kaprodi.
     */
    public function proposeExaminers(SidangRegistration $registration): Collection
    {
        $recommended = $this->recommendations->examiners($registration, $this->requiredExaminers());

        DB::transaction(function () use ($registration, $recommended) {
            foreach ($recommended->values() as $index => $row) {
                SidangAssignment::updateOrCreate(
                    ['tenant_id' => $registration->tenant_id, 'sidang_registration_id' => $registration->id, 'role' => 'PENGUJI_' . ($index + 1)],
                    [
                        'dosen_id' => $row['dosen_id'],
                        'recommendation_score' => $row['score'],
                        'recommendation_reason' => $row['reason'],
                        'status' => 'recommended',
                        'approval_status' => 'pending',
                        'willingness_status' => 'pending',
                        'approved_by' => null,
                        'approved_at' => null,
                        'contacted_at' => null,
                        'contacted_by' => null,
                        'responded_at' => null,
                        'response_note' => null,
                    ]
                );
            }

            $registration->update(['status' => self::AWAITING_APPROVAL]);
        });

        $this->audit->record('SIDANG_EXAMINER_RECOMMENDED', 'M1', $registration, [], ['recommended' => $recommended->pluck('dosen_id')->all()]);
        $this->notifications->notifyMany(
            $this->kaprodiUsers($registration),
            'SIDANG_EXAMINER_APPROVAL_REQUIRED',
            'Persetujuan Rekomendasi Penguji',
            'Pendaftaran sidang ' . $registration->registration_number . ' (' . ($registration->mahasiswa?->name ?? '-') . ') memenuhi syarat. Mohon setujui rekomendasi penguji.',
            $registration,
            email: false,
        );

        return $recommended;
    }

    /**
     * Langkah 2: Kaprodi menyetujui rekomendasi penguji (boleh memilih dari daftar rekomendasi),
     * lalu sistem menghubungi dosen untuk konfirmasi kesediaan (langkah 3).
     *
     * @param  list<int>  $examinerIds  urutan = PENGUJI_1, PENGUJI_2
     */
    public function approveRecommendation(SidangRegistration $registration, array $examinerIds, ?string $note = null): SidangRegistration
    {
        if ($registration->status !== self::AWAITING_APPROVAL) {
            throw ValidationException::withMessages(['status' => 'Hanya pendaftaran yang menunggu persetujuan rekomendasi penguji yang dapat disetujui.']);
        }

        $examinerIds = $this->normalizeExaminers($examinerIds);
        $this->ensureRecommended($registration, $examinerIds);

        DB::transaction(function () use ($registration, $examinerIds, $note) {
            foreach ($examinerIds as $index => $dosenId) {
                $this->setApprovedExaminer($registration, 'PENGUJI_' . ($index + 1), $dosenId, $note);
            }

            $registration->update(['status' => self::AWAITING_CONFIRMATION, 'examiner_note' => null]);
        });

        $this->audit->record('SIDANG_EXAMINER_APPROVED', 'M1', $registration, [], ['examiners' => $examinerIds, 'note' => $note]);

        // Langkah 3: sistem menghubungi dosen yang disetujui.
        $registration->fresh()->examinerAssignments()->get()->each(fn (SidangAssignment $assignment) => $this->contact($assignment, bySystem: true));

        return $registration->fresh();
    }

    /**
     * Langkah 3: Admin Fakultas (atau sistem) menghubungi dosen untuk konfirmasi kesediaan.
     */
    public function contact(SidangAssignment $assignment, bool $bySystem = false): SidangAssignment
    {
        if ($assignment->approval_status !== 'approved' || $assignment->willingness_status !== 'pending') {
            throw ValidationException::withMessages(['assignment' => 'Hanya penguji yang telah disetujui Kaprodi dan belum memberi jawaban yang dapat dihubungi.']);
        }

        $assignment->update(['contacted_at' => now(), 'contacted_by' => $bySystem ? null : Auth::id()]);
        $registration = $assignment->registration;

        if ($userId = $assignment->dosen?->user_id) {
            $this->notifications->notifyMany(
                [$userId],
                'SIDANG_EXAMINER_CONFIRMATION',
                'Konfirmasi Kesediaan Menguji',
                'Anda direkomendasikan dan disetujui Kaprodi sebagai ' . str_replace('_', ' ', $assignment->role) . ' sidang ' . ($registration?->type?->name ?? '')
                    . ' mahasiswa ' . ($registration?->mahasiswa?->name ?? '-') . '. Mohon konfirmasi kesediaan Anda.',
                $assignment,
            );
        }

        $this->audit->record('SIDANG_EXAMINER_CONTACTED', 'M1', $assignment, [], ['by_system' => $bySystem]);

        return $assignment->fresh();
    }

    /**
     * Langkah 4/5: jawaban kesediaan dosen (diinput dosen atau dicatat Admin Fakultas).
     */
    public function respond(SidangAssignment $assignment, bool $willing, ?string $note = null): SidangRegistration
    {
        $registration = $assignment->registration;

        if (! in_array($registration->status, self::CHANGEABLE_STATUSES, true) || $assignment->approval_status !== 'approved' || $assignment->willingness_status !== 'pending') {
            throw ValidationException::withMessages(['assignment' => 'Tidak ada permintaan konfirmasi kesediaan yang menunggu jawaban.']);
        }

        if (! $willing && blank($note)) {
            throw ValidationException::withMessages(['note' => 'Sertakan alasan ketidaksediaan.']);
        }

        $assignment->update([
            'willingness_status' => $willing ? 'willing' : 'unwilling',
            'status' => $willing ? 'willing' : 'declined',
            'responded_at' => now(),
            'response_note' => $note,
        ]);

        $this->audit->record($willing ? 'SIDANG_EXAMINER_WILLING' : 'SIDANG_EXAMINER_UNWILLING', 'M1', $assignment, [], ['note' => $note]);

        if (! $willing) {
            $declined = array_values(array_unique(array_merge($registration->declined_dosen_ids ?? [], [(int) $assignment->dosen_id])));
            $registration->update([
                'status' => self::DECLINED,
                'declined_dosen_ids' => $declined,
                'examiner_note' => ($assignment->dosen?->name ?? 'Dosen') . ' tidak bersedia menguji: ' . $note,
            ]);

            // Admin Fakultas menindaklanjuti ke Kaprodi.
            $this->notifications->notifyMany(
                $this->adminUsers(),
                'SIDANG_EXAMINER_UNWILLING',
                'Penguji Tidak Bersedia',
                ($assignment->dosen?->name ?? 'Dosen') . ' tidak bersedia menguji sidang ' . $registration->registration_number . '. Tindak lanjuti ke Kaprodi untuk mengubah penguji.',
                $registration,
                email: false,
            );

            return $registration->fresh();
        }

        $registration->refresh();
        $examiners = $registration->examinerAssignments()->get();

        if ($registration->status === self::AWAITING_CONFIRMATION
            && $examiners->count() >= $this->requiredExaminers()
            && $examiners->every(fn (SidangAssignment $item) => $item->willingness_status === 'willing')) {
            $this->finalizeAssignment($registration);
        }

        return $registration->fresh();
    }

    /**
     * Langkah 4: Admin Fakultas menindaklanjuti ketidaksediaan dosen ke Kaprodi.
     */
    public function escalateToKaprodi(SidangRegistration $registration, ?string $note = null): SidangRegistration
    {
        if ($registration->status !== self::DECLINED) {
            throw ValidationException::withMessages(['status' => 'Tindak lanjut ke Kaprodi hanya untuk pendaftaran dengan penguji yang tidak bersedia.']);
        }

        $registration->update([
            'status' => self::CHANGE_REQUIRED,
            'examiner_note' => trim(($registration->examiner_note ?? '') . ($note ? "\nTindak lanjut Admin Fakultas: " . $note : '')),
        ]);

        $this->notifyKaprodiChange($registration);
        $this->audit->record('SIDANG_EXAMINER_ESCALATED', 'M1', $registration, [], ['note' => $note]);

        return $registration->fresh();
    }

    /**
     * Langkah 4: Kaprodi mengubah penguji berdasarkan daftar rekomendasi; dosen pengganti dihubungi.
     */
    public function changeExaminer(SidangRegistration $registration, string $role, int $dosenId, ?string $note = null): SidangRegistration
    {
        if (! in_array($registration->status, self::CHANGEABLE_STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Penguji pendaftaran ini tidak dapat diubah.']);
        }

        if (! preg_match('/^PENGUJI_\d+$/', $role) || (int) substr($role, 8) > $this->requiredExaminers()) {
            throw ValidationException::withMessages(['role' => 'Peran penguji tidak valid.']);
        }

        $others = $registration->examinerAssignments()->where('role', '!=', $role)->pluck('dosen_id')->map(fn ($id) => (int) $id)->all();

        if (in_array($dosenId, $others, true)) {
            throw ValidationException::withMessages(['dosen_id' => 'Dosen tersebut sudah menjadi penguji lain pada sidang ini.']);
        }

        $this->ensureRecommended($registration, [$dosenId], $others);

        DB::transaction(function () use ($registration, $role, $dosenId, $note) {
            $this->setApprovedExaminer($registration, $role, $dosenId, $note);
            $registration->update(['status' => self::AWAITING_CONFIRMATION, 'examiner_note' => null]);
        });

        $this->audit->record('SIDANG_EXAMINER_CHANGED', 'M1', $registration, [], ['role' => $role, 'dosen_id' => $dosenId, 'note' => $note]);

        $registration->refresh();
        $assignment = $registration->examinerAssignments()->where('role', $role)->first();

        if ($assignment) {
            $this->contact($assignment, bySystem: true);
        }

        return $registration->fresh();
    }

    /**
     * Langkah 5–6: pemeriksaan penetapan lalu alokasi jadwal bebas bentrok.
     */
    public function finalizeAssignment(SidangRegistration $registration): ?SidangSchedule
    {
        $problems = $this->assignmentProblems($registration);

        if ($problems !== []) {
            $registration->update(['status' => self::CHANGE_REQUIRED, 'examiner_note' => implode("\n", $problems)]);
            $this->notifyKaprodiChange($registration);
            $this->audit->record('SIDANG_EXAMINER_CHECK_FAILED', 'M1', $registration, [], ['problems' => $problems]);

            return null;
        }

        try {
            return DB::transaction(function () use ($registration) {
                $ta = $registration->tugasAkhir;
                $this->assignments->assign($registration, Dosen::query()->findOrFail($ta->pembimbing_1_id), 'PEMBIMBING');

                $registration->examinerAssignments()->update(['status' => 'assigned', 'assigned_by' => Auth::id(), 'assigned_at' => now()]);
                $registration->update(['status' => 'verified', 'verified_at' => now(), 'verified_by' => Auth::id(), 'examiner_note' => null]);
                $this->audit->record('SIDANG_EXAMINER_ASSIGNED', 'M1', $registration, [], []);

                return $this->schedules->autoSchedule($registration->fresh());
            });
        } catch (ValidationException $exception) {
            // Tidak ada slot bersama → jadwal berbenturan → dikembalikan ke Kaprodi.
            $registration->update(['status' => self::CHANGE_REQUIRED, 'examiner_note' => 'Jadwal penguji berbenturan: tidak ditemukan slot sidang bebas bentrok. Ubah penguji.']);
            $this->notifyKaprodiChange($registration);

            return null;
        }
    }

    /**
     * Pemeriksaan sistem: penguji bukan pembimbing, tidak bentrok jadwal, dan belum 10 sidang.
     *
     * @return list<string>
     */
    public function assignmentProblems(SidangRegistration $registration): array
    {
        $problems = [];
        $ta = $registration->tugasAkhir;

        if (! $ta?->pembimbing_1_id) {
            return ['Pembimbing TA belum disetujui (M7).'];
        }

        $examiners = $registration->examinerAssignments()->with('dosen')->get();

        if ($examiners->count() !== $this->requiredExaminers()) {
            $problems[] = 'Jumlah penguji harus ' . $this->requiredExaminers() . ' orang.';
        }

        $supervisors = $this->recommendations->supervisorIds($registration);
        $max = $this->recommendations->maxExams();

        foreach ($examiners as $assignment) {
            $name = $assignment->dosen?->name ?? ('Dosen #' . $assignment->dosen_id);

            if (in_array((int) $assignment->dosen_id, $supervisors, true)) {
                $problems[] = "{$name} adalah pembimbing sehingga tidak boleh menjadi penguji.";
            }

            if ($this->recommendations->examCount((int) $assignment->dosen_id, $registration) >= $max) {
                $problems[] = "{$name} telah mencapai batas {$max} sidang.";
            }
        }

        if ($problems === [] && ! $this->schedules->findSlot($registration)) {
            $problems[] = 'Jadwal penguji berbenturan: tidak ditemukan slot sidang bebas bentrok.';
        }

        return $problems;
    }

    /** @return array<int, string> */
    public function recommendationOptions(SidangRegistration $registration, array $exclude = []): array
    {
        return $this->recommendations->examiners($registration, 20, alsoExclude: $exclude)
            ->mapWithKeys(fn (array $item) => [$item['dosen_id'] => $item['name'] . ' — ' . ($item['rumpun'] ?? 'rumpun -') . ' (' . round($item['score']) . '; ' . $item['exam_count'] . '/' . $this->recommendations->maxExams() . ' sidang)'])
            ->all();
    }

    private function setApprovedExaminer(SidangRegistration $registration, string $role, int $dosenId, ?string $note): void
    {
        $row = $this->recommendations->examiners($registration, 1000)->firstWhere('dosen_id', $dosenId);

        SidangAssignment::updateOrCreate(
            ['tenant_id' => $registration->tenant_id, 'sidang_registration_id' => $registration->id, 'role' => $role],
            [
                'dosen_id' => $dosenId,
                'recommendation_score' => $row['score'] ?? null,
                'recommendation_reason' => $row['reason'] ?? null,
                'status' => 'approved',
                'approval_status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'willingness_status' => 'pending',
                'contacted_at' => null,
                'contacted_by' => null,
                'responded_at' => null,
                'response_note' => null,
                'justification' => $note,
            ]
        );
    }

    /** @return list<int> */
    private function normalizeExaminers(array $examinerIds): array
    {
        $examinerIds = array_values(array_unique(array_map('intval', array_filter($examinerIds))));
        $required = $this->requiredExaminers();

        if (count($examinerIds) !== $required) {
            throw ValidationException::withMessages(['examiners' => "Pilih tepat {$required} penguji yang berbeda."]);
        }

        return $examinerIds;
    }

    /**
     * Penguji harus berasal dari daftar rekomendasi (tersedia, rumpun sejalan, belum 10 sidang).
     */
    private function ensureRecommended(SidangRegistration $registration, array $dosenIds, array $exclude = []): void
    {
        $recommended = $this->recommendations->examiners($registration, 1000, alsoExclude: $exclude)->pluck('dosen_id')->map(fn ($id) => (int) $id)->all();
        $outside = array_diff($dosenIds, $recommended);

        if ($outside !== []) {
            $names = Dosen::query()->whereIn('id', $outside)->pluck('name')->implode(', ');

            throw ValidationException::withMessages(['examiners' => "Penguji harus dipilih dari daftar rekomendasi (tersedia, rumpun ilmu sejalan, belum mencapai {$this->recommendations->maxExams()} sidang, bukan pembimbing): {$names}."]);
        }
    }

    private function notifyKaprodiChange(SidangRegistration $registration): void
    {
        $this->notifications->notifyMany(
            $this->kaprodiUsers($registration),
            'SIDANG_EXAMINER_CHANGE_REQUIRED',
            'Penguji Sidang Perlu Diubah',
            'Pendaftaran ' . $registration->registration_number . ': ' . ($registration->examiner_note ?? 'penguji perlu diubah berdasarkan rekomendasi.'),
            $registration,
            email: false,
        );
    }

    /** @return Collection<int, int> */
    private function kaprodiUsers(SidangRegistration $registration): Collection
    {
        $prodiKaprodi = $registration->mahasiswa?->programStudi?->kaprodi?->user_id;

        return collect([$prodiKaprodi])
            ->merge(User::query()->whereHas('roles', fn ($query) => $query->where('name', 'kaprodi'))->pluck('id'))
            ->filter()
            ->unique()
            ->values();
    }

    /** @return Collection<int, int> */
    private function adminUsers(): Collection
    {
        return User::query()->whereHas('roles', fn ($query) => $query->whereIn('name', ['admin_fakultas', 'admin_prodi']))->pluck('id');
    }
}
