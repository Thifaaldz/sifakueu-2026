<?php

namespace App\Services\Sifak;

use App\Models\JadwalKuliah;
use App\Models\SidangAssignment;
use App\Models\SidangRegistration;
use App\Models\SidangSchedule;
use Illuminate\Support\Collection;

class SidangConflictService
{
    public function check(SidangRegistration $registration, string $date, string $start, string $end, ?int $roomId = null, ?int $ignoreScheduleId = null): array
    {
        $conflicts = collect();
        // Penguji yang tidak bersedia/diganti tidak ikut diperiksa; pembimbing selalu ikut.
        $dosenIds = $registration->assignments()->whereIn('status', SidangAssignment::ACTIVE_STATUSES)->pluck('dosen_id')->all();
        $tugasAkhir = $registration->tugasAkhir;
        $dosenIds = array_values(array_unique(array_filter(array_merge($dosenIds, [$tugasAkhir?->pembimbing_1_id, $tugasAkhir?->pembimbing_2_id]))));

        SidangSchedule::query()
            ->where('tanggal', $date)
            ->whereIn('status', ['validated', 'final'])
            ->when($ignoreScheduleId, fn ($query) => $query->where('id', '!=', $ignoreScheduleId))
            ->where(function ($query) use ($start, $end) {
                $query->where('jam_mulai', '<', $end)->where('jam_selesai', '>', $start);
            })
            ->with('registration.assignments')
            ->get()
            ->each(function (SidangSchedule $schedule) use ($conflicts, $registration, $dosenIds, $roomId) {
                if ($roomId && $schedule->ruangan_id === $roomId) {
                    $conflicts->push(['type' => 'ROOM_CONFLICT', 'schedule_id' => $schedule->id]);
                }

                if ($schedule->registration?->mahasiswa_id === $registration->mahasiswa_id) {
                    $conflicts->push(['type' => 'STUDENT_CONFLICT', 'schedule_id' => $schedule->id]);
                }

                $otherDosen = $schedule->registration?->assignments?->whereIn('status', SidangAssignment::ACTIVE_STATUSES)->pluck('dosen_id')->all() ?? [];
                $overlappedDosen = array_intersect($dosenIds, $otherDosen);

                foreach ($overlappedDosen as $dosenId) {
                    $conflicts->push(['type' => 'EXAMINER_CONFLICT', 'dosen_id' => $dosenId, 'schedule_id' => $schedule->id]);
                }
            });

        $dayOfWeek = (int) date('N', strtotime($date));
        JadwalKuliah::query()
            ->where('day_of_week', $dayOfWeek)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->whereIn('dosen_id', $dosenIds)
            ->get()
            ->each(fn (JadwalKuliah $jadwal) => $conflicts->push(['type' => 'ACADEMIC_SCHEDULE_CONFLICT', 'dosen_id' => $jadwal->dosen_id, 'jadwal_kuliah_id' => $jadwal->id]));

        return $conflicts->values()->all();
    }

    public function hasHardConflict(array|Collection $conflicts): bool
    {
        return collect($conflicts)->isNotEmpty();
    }
}
