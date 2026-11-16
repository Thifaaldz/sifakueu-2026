<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\SidangAssignment;
use App\Models\SidangSchedule;
use App\Models\TugasAkhir;
use Illuminate\Support\Collection;

/**
 * M5 sebagai dasar rekomendasi dosen penguji (M1) dan pembimbing (M7).
 *
 * Aturan bisnis Tabel 4.5:
 * - rekomendasi penguji hanya memuat dosen yang tersedia (tidak berbenturan jadwal) dan rumpun
 *   ilmunya sejalan dengan judul TA mahasiswa berdasarkan profiling dosen;
 * - rekomendasi pembimbing didasarkan pada rumpun ilmu judul TA dan ketersediaan dosen.
 */
class AdvisorRecommendationService
{
    /** Ambang kecocokan rumpun (0..1) agar dosen dianggap "sejalan". */
    private const ALIGNED_THRESHOLD = 0.35;

    public function __construct(
        private readonly RumpunIlmuService $rumpun,
        private readonly DosenWorkloadService $workload,
    ) {}

    /**
     * @param  'penguji'|'pembimbing'  $role
     * @param  array<int>  $excludeDosenIds
     * @param  array{tanggal: string, jam_mulai: string, jam_selesai: string}|null  $slot  slot sidang untuk cek bentrok
     * @return Collection<int, array<string, mixed>>
     */
    public function recommend(TugasAkhir $ta, string $role, array $excludeDosenIds = [], ?array $slot = null, ?int $limit = null): Collection
    {
        if (! $ta->rumpun_ilmu_id && blank($ta->rumpun_candidates)) {
            $this->rumpun->determineForTugasAkhir($ta);
            $ta->refresh();
        }

        $targetText = implode(' ', array_filter([$ta->judul, $ta->judul_en, $ta->topik, implode(' ', $ta->keywords ?? [])]));
        $unavailableStatuses = config('sifak_flow.m5.unavailable_workload_statuses', ['overload']);
        $limit ??= (int) config($role === 'penguji' ? 'sifak_flow.m1.examiner_recommendation_limit' : 'sifak_flow.m7.supervisor_recommendation_limit', 5);

        return Dosen::query()
            ->with('rumpunIlmu')
            ->where('status', 'active')
            ->whereNotIn('id', array_filter($excludeDosenIds))
            ->get()
            ->map(function (Dosen $dosen) use ($ta, $targetText, $slot, $unavailableStatuses) {
                $affinity = $this->rumpun->affinity($dosen, $ta->rumpun_ilmu_id, $targetText);
                $workload = $this->workload->current($dosen);
                $conflicts = $slot ? $this->slotConflicts($dosen, $slot) : [];
                $available = ! in_array($workload->workload_status, $unavailableStatuses, true) && $conflicts === [];
                $loadFactor = match ($workload->workload_status) {
                    'low' => 0.0,
                    'normal' => 0.2,
                    'high' => 0.6,
                    default => 1.0,
                };

                return [
                    'dosen_id' => $dosen->id,
                    'name' => $dosen->name,
                    'rumpun' => $dosen->rumpunIlmu?->name,
                    'rumpun_match' => $ta->rumpun_ilmu_id !== null && $dosen->rumpun_ilmu_id === $ta->rumpun_ilmu_id,
                    'affinity' => round($affinity, 3),
                    'aligned' => $affinity >= self::ALIGNED_THRESHOLD,
                    'available' => $available,
                    'workload_status' => $workload->workload_status,
                    'conflicts' => $conflicts,
                    'score' => round(70 * $affinity + 30 * (1 - $loadFactor), 2),
                    'reason' => $this->reason($dosen, $ta, $affinity, $workload->workload_status, $conflicts),
                ];
            })
            // Hanya dosen yang tersedia dan rumpun ilmunya sejalan.
            ->filter(fn (array $row) => $row['available'] && $row['aligned'])
            ->sortByDesc('score')
            ->values()
            ->take($limit);
    }

    /**
     * Daftar bentrok jadwal dosen pada slot sidang (sidang lain atau jadwal kuliah).
     *
     * @param  array{tanggal: string, jam_mulai: string, jam_selesai: string}  $slot
     * @return list<array<string, mixed>>
     */
    public function slotConflicts(Dosen $dosen, array $slot, ?int $ignoreRegistrationId = null): array
    {
        $conflicts = [];

        SidangSchedule::query()
            ->whereDate('tanggal', $slot['tanggal'])
            ->whereIn('status', ['validated', 'final', 'in_progress'])
            ->where('jam_mulai', '<', $slot['jam_selesai'])
            ->where('jam_selesai', '>', $slot['jam_mulai'])
            ->when($ignoreRegistrationId, fn ($query) => $query->where('sidang_registration_id', '!=', $ignoreRegistrationId))
            ->whereIn('sidang_registration_id', SidangAssignment::query()->where('dosen_id', $dosen->id)->whereIn('status', SidangAssignment::ACTIVE_STATUSES)->select('sidang_registration_id'))
            ->get(['id'])
            ->each(function (SidangSchedule $schedule) use (&$conflicts) {
                $conflicts[] = ['type' => 'SIDANG_CONFLICT', 'schedule_id' => $schedule->id];
            });

        JadwalKuliah::query()
            ->where('dosen_id', $dosen->id)
            ->where('day_of_week', (int) date('N', strtotime($slot['tanggal'])))
            ->where('starts_at', '<', $slot['jam_selesai'])
            ->where('ends_at', '>', $slot['jam_mulai'])
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->get(['id'])
            ->each(function (JadwalKuliah $jadwal) use (&$conflicts) {
                $conflicts[] = ['type' => 'ACADEMIC_SCHEDULE_CONFLICT', 'jadwal_kuliah_id' => $jadwal->id];
            });

        return $conflicts;
    }

    private function reason(Dosen $dosen, TugasAkhir $ta, float $affinity, string $workloadStatus, array $conflicts): string
    {
        $parts = [];

        if ($ta->rumpun_ilmu_id && $dosen->rumpun_ilmu_id === $ta->rumpun_ilmu_id) {
            $parts[] = 'rumpun ilmu sama (' . ($dosen->rumpunIlmu?->name ?? '-') . ')';
        } elseif ($affinity >= self::ALIGNED_THRESHOLD) {
            $parts[] = 'publikasi/keahlian sejalan dengan judul TA';
        } else {
            $parts[] = 'rumpun ilmu kurang sejalan';
        }

        $parts[] = 'beban ' . $workloadStatus;

        if ($conflicts !== []) {
            $parts[] = 'bentrok jadwal';
        }

        return ucfirst(implode(', ', $parts)) . '.';
    }
}
