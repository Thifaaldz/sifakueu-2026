<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\SidangAssignment;
use App\Models\SidangRegistration;
use Illuminate\Support\Collection;

/**
 * M1 — rekomendasi dosen penguji (Proposal Revisi 57, Gambar 4.10 dan Tabel 4.5):
 * hanya dosen yang tersedia (tidak berbenturan jadwal), belum mencapai 10 sidang, dan rumpun
 * ilmunya sejalan dengan judul TA mahasiswa berdasarkan profiling dosen (M5).
 */
class SidangRecommendationService
{
    public function __construct(private readonly AdvisorRecommendationService $advisors) {}

    public function examiners(SidangRegistration $registration, ?int $limit = null, ?array $slot = null, array $alsoExclude = []): Collection
    {
        $ta = $registration->tugasAkhir;

        if (! $ta) {
            return collect();
        }

        $exclude = array_merge(
            $this->supervisorIds($registration),
            array_map('intval', $registration->declined_dosen_ids ?? []),
            $alsoExclude,
        );

        $max = $this->maxExams();

        return $this->advisors->recommend($ta, 'penguji', $exclude, $slot, 1000)
            ->map(fn (array $row) => $row + ['exam_count' => $this->examCount($row['dosen_id'], $registration)])
            // Dosen yang telah mencapai 10 sidang tidak direkomendasikan.
            ->filter(fn (array $row) => $row['exam_count'] < $max)
            ->map(function (array $row) use ($max) {
                $row['reason'] = rtrim($row['reason'], '.') . ', ' . $row['exam_count'] . '/' . $max . ' sidang.';

                return $row;
            })
            ->values()
            ->take($limit ?? (int) config('sifak_flow.m1.examiner_recommendation_limit', 5));
    }

    /** @return list<int> */
    public function supervisorIds(SidangRegistration $registration): array
    {
        if (config('sifak_m1.policy.allow_supervisor_as_examiner')) {
            return [];
        }

        $ta = $registration->tugasAkhir;

        return array_values(array_map('intval', array_filter([$ta?->pembimbing_1_id, $ta?->pembimbing_2_id])));
    }

    public function maxExams(): int
    {
        return (int) config('sifak_flow.m1.max_exams_per_dosen', 10);
    }

    /**
     * Jumlah sidang yang diuji dosen, dihitung dari relasi penguji_sidang yang telah disetujui
     * Kaprodi (ERD M1). Pendaftaran yang sedang diproses tidak ikut dihitung.
     */
    public function examCount(Dosen|int $dosen, ?SidangRegistration $except = null): int
    {
        $dosenId = $dosen instanceof Dosen ? $dosen->id : $dosen;
        $scope = config('sifak_flow.m1.max_exams_scope', 'semester');

        return SidangAssignment::query()
            ->where('dosen_id', $dosenId)
            ->where('role', 'like', 'PENGUJI%')
            ->whereIn('status', ['approved', 'willing', 'assigned', 'confirmed'])
            ->where('approval_status', 'approved')
            ->when($except, fn ($query) => $query->where('sidang_registration_id', '!=', $except->id))
            ->whereHas('registration', function ($query) use ($except, $scope) {
                $query->whereNotIn('status', ['cancelled', 'rejected', 'draft']);

                if ($scope === 'semester' && $except?->semester_id) {
                    $query->where('semester_id', $except->semester_id);
                }
            })
            ->count();
    }
}
