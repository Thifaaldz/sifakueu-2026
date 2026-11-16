<?php

namespace App\Services\Sifak;

use App\Models\Ruangan;
use App\Models\SidangRegistration;
use App\Models\SidangSchedule;
use App\Models\SidangScheduleHistory;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SidangScheduleService
{
    public function __construct(
        private readonly SidangConflictService $conflicts,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Gambar 4.10: cari slot sidang (tanggal, ruang, waktu) yang bebas bentrok untuk mahasiswa,
     * pembimbing, penguji, dan ruangan. Mengembalikan null bila tidak ada slot dalam rentang konfigurasi.
     *
     * @return array{tanggal: string, jam_mulai: string, jam_selesai: string, ruangan_id: int|null}|null
     */
    public function findSlot(SidangRegistration $registration, ?Carbon $from = null): ?array
    {
        $config = config('sifak_flow.m1');
        $duration = (int) config('sifak_m1.duration_minutes.' . ($registration->type?->code ?? 'SIDANG_TA'), 120);
        $start = ($from ?? now())->copy()->startOfDay()->addDays((int) $config['min_days_from_today']);
        $rooms = Ruangan::query()
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', 'active'))
            ->orderBy('capacity')
            ->get();

        for ($offset = 0; $offset <= (int) $config['slot_days_ahead']; $offset++) {
            $date = $start->copy()->addDays($offset);

            if (! in_array((int) $date->format('N'), $config['working_days'], true)) {
                continue;
            }

            foreach ($config['slot_start_times'] as $time) {
                $begin = Carbon::parse($date->toDateString() . ' ' . $time);
                $slot = [
                    'tanggal' => $date->toDateString(),
                    'jam_mulai' => $begin->format('H:i:s'),
                    'jam_selesai' => $begin->copy()->addMinutes($duration)->format('H:i:s'),
                ];

                // Bentrok peserta (mahasiswa, pembimbing, penguji) diperiksa tanpa ruangan dulu.
                if ($this->conflicts->hasHardConflict($this->conflicts->check($registration, $slot['tanggal'], $slot['jam_mulai'], $slot['jam_selesai']))) {
                    continue;
                }

                if ($rooms->isEmpty()) {
                    return $slot + ['ruangan_id' => null];
                }

                foreach ($rooms as $room) {
                    $roomConflicts = $this->conflicts->check($registration, $slot['tanggal'], $slot['jam_mulai'], $slot['jam_selesai'], $room->id);

                    if (! $this->conflicts->hasHardConflict($roomConflicts)) {
                        return $slot + ['ruangan_id' => $room->id];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Alokasikan jadwal sidang bebas bentrok lalu tetapkan (event "jadwal ditetapkan" + notifikasi).
     */
    public function autoSchedule(SidangRegistration $registration, ?Carbon $from = null): SidangSchedule
    {
        $slot = $this->findSlot($registration, $from);

        if (! $slot) {
            throw ValidationException::withMessages(['schedule' => 'Tidak ditemukan slot sidang bebas bentrok untuk pembimbing dan penguji terpilih. Pilih ulang penguji.']);
        }

        return $this->finalize($this->createDraft($registration, $slot + ['mode' => 'onsite']));
    }

    public function createDraft(SidangRegistration $registration, array $data): SidangSchedule
    {
        if (! in_array($registration->status, ['verified', 'scheduled'], true)) {
            throw ValidationException::withMessages(['registration' => 'Sidang hanya dapat dijadwalkan setelah seluruh penguji disetujui Kaprodi dan bersedia.']);
        }

        $conflicts = $this->conflicts->check($registration, $data['tanggal'], $data['jam_mulai'], $data['jam_selesai'], $data['ruangan_id'] ?? null);

        $schedule = SidangSchedule::create([
            'tenant_id' => $registration->tenant_id,
            'sidang_registration_id' => $registration->id,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'ruangan_id' => $data['ruangan_id'] ?? null,
            'meeting_url' => $data['meeting_url'] ?? null,
            'mode' => $data['mode'] ?? 'onsite',
            'status' => $this->conflicts->hasHardConflict($conflicts) ? 'conflict' : 'validated',
            'created_by' => Auth::id(),
            'conflict_payload' => $conflicts,
        ]);

        $this->audit->record('SIDANG_SCHEDULE_DRAFTED', 'M1', $schedule, [], $schedule->toArray());

        return $schedule;
    }

    public function finalize(SidangSchedule $schedule): SidangSchedule
    {
        $registration = $schedule->registration;
        $conflicts = $this->conflicts->check($registration, $schedule->tanggal->toDateString(), $schedule->jam_mulai, $schedule->jam_selesai, $schedule->ruangan_id, $schedule->id);

        if ($this->conflicts->hasHardConflict($conflicts)) {
            $schedule->update(['status' => 'conflict', 'conflict_payload' => $conflicts]);
            throw ValidationException::withMessages(['schedule' => 'Jadwal belum dapat difinalkan karena masih ada konflik.']);
        }

        $old = $schedule->toArray();
        $schedule->update([
            'status' => 'final',
            'finalized_by' => Auth::id(),
            'conflict_payload' => [],
        ]);
        $registration->update(['status' => 'scheduled']);
        $this->notifyParticipants($schedule);
        $this->audit->record('SIDANG_SCHEDULE_FINALIZED', 'M1', $schedule, $old, $schedule->fresh()->toArray());

        return $schedule->fresh();
    }

    public function reschedule(SidangSchedule $schedule, array $data, string $reason): SidangSchedule
    {
        $old = $schedule->toArray();

        SidangScheduleHistory::create([
            'tenant_id' => $schedule->tenant_id,
            'sidang_schedule_id' => $schedule->id,
            'old_date' => $schedule->tanggal,
            'old_start' => $schedule->jam_mulai,
            'old_end' => $schedule->jam_selesai,
            'old_room_id' => $schedule->ruangan_id,
            'new_date' => $data['tanggal'],
            'new_start' => $data['jam_mulai'],
            'new_end' => $data['jam_selesai'],
            'new_room_id' => $data['ruangan_id'] ?? null,
            'reason' => $reason,
            'changed_by' => Auth::id(),
            'created_at' => now(),
        ]);

        $conflicts = $this->conflicts->check($schedule->registration, $data['tanggal'], $data['jam_mulai'], $data['jam_selesai'], $data['ruangan_id'] ?? null, $schedule->id);
        $schedule->update([
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'ruangan_id' => $data['ruangan_id'] ?? null,
            'meeting_url' => $data['meeting_url'] ?? $schedule->meeting_url,
            'mode' => $data['mode'] ?? $schedule->mode,
            'status' => $this->conflicts->hasHardConflict($conflicts) ? 'conflict' : 'validated',
            'conflict_payload' => $conflicts,
        ]);

        $this->audit->record('SIDANG_SCHEDULE_RESCHEDULED', 'M1', $schedule, $old, $schedule->fresh()->toArray());

        return $schedule->fresh();
    }

    public function start(SidangSchedule $schedule): SidangSchedule
    {
        $schedule->update(['status' => 'in_progress', 'started_at' => now(), 'started_by' => Auth::id()]);

        return $schedule->fresh();
    }

    public function complete(SidangSchedule $schedule): SidangSchedule
    {
        $schedule->update(['status' => 'completed', 'completed_at' => now(), 'completed_by' => Auth::id()]);

        return $schedule->fresh();
    }

    private function notifyParticipants(SidangSchedule $schedule): void
    {
        $registration = $schedule->registration;
        $recipients = collect([$registration->mahasiswa?->user_id])
            ->merge($registration->assignments()->with('dosen')->get()->pluck('dosen.user_id'));

        $this->notifications->notifyMany(
            $recipients,
            'SIDANG_SCHEDULED',
            'Jadwal Sidang Telah Ditetapkan',
            'Sidang ' . ($registration->type?->name ?? '') . ' dijadwalkan pada ' . $schedule->tanggal?->format('Y-m-d') . ' pukul ' . substr((string) $schedule->jam_mulai, 0, 5)
                . ($schedule->ruangan?->name ? ' di ' . $schedule->ruangan->name : '') . '.',
            $schedule
        );
    }
}
