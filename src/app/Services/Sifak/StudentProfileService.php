<?php

namespace App\Services\Sifak;

use App\Models\CompetencyGap;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\IndikatorKinerja;
use App\Models\MahasiswaIkScore;
use App\Models\Keahlian;
use App\Models\Kurikulum;
use App\Models\MahasiswaInterest;
use App\Models\GraduateProfile;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\MahasiswaCplScore;
use App\Models\MahasiswaGraduateProfileScore;
use App\Models\MahasiswaPloScore;
use App\Models\MahasiswaProfile;
use App\Models\PemetaanCplPlo;
use App\Models\PemetaanMkCpl;
use App\Models\RecommendationHistory;
use App\Models\StudentRecommendation;
use App\Services\Shared\Audit\AuditService;
use Illuminate\Support\Collection;
use App\Support\Profiling\TextSimilarity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentProfileService
{
    private const MODEL_VERSION = 'M6-RPS-IK-V3';

    public const TARGET_SKILL_SOURCE = 'target_skill';

    public function __construct(private readonly AuditService $audit) {}

    public function recalculate(Mahasiswa $mahasiswa): MahasiswaProfile
    {
        return DB::transaction(function () use ($mahasiswa) {
            $this->calculateCplScores($mahasiswa);
            $this->calculatePloScores($mahasiswa);
            $this->calculateGraduateProfileScores($mahasiswa);
            $this->calculateCompetencyGaps($mahasiswa);
            $this->generateRecommendations($mahasiswa);

            $cplAverage = (float) MahasiswaCplScore::query()->where('mahasiswa_id', $mahasiswa->id)->avg('score');
            $ploAverage = (float) MahasiswaPloScore::query()->where('mahasiswa_id', $mahasiswa->id)->avg('score');
            $academicScore = max((float) $mahasiswa->ipk / 4 * 100, $this->courseAverage($mahasiswa));
            $topCpl = MahasiswaCplScore::query()->where('mahasiswa_id', $mahasiswa->id)->with('cpl')->orderByDesc('score')->limit(3)->get();
            $lowGaps = CompetencyGap::query()->where('mahasiswa_id', $mahasiswa->id)->orderByDesc('gap_score')->limit(3)->get();

            $profile = MahasiswaProfile::updateOrCreate(
                ['tenant_id' => $mahasiswa->tenant_id, 'mahasiswa_id' => $mahasiswa->id],
                [
                    'academic_score' => round(min($academicScore, 100), 2),
                    'competency_score' => round($ploAverage ?: $cplAverage ?: 0, 2),
                    'profile_status' => 'calculated',
                    'strengths' => $topCpl->map(fn (MahasiswaCplScore $score) => [
                        'code' => $score->cpl?->code,
                        'name' => $score->cpl?->name ?? $score->cpl?->description,
                        'score' => (float) $score->score,
                    ])->values()->all(),
                    'gaps' => $lowGaps->map(fn (CompetencyGap $gap) => [
                        'type' => $gap->competency_type,
                        'reference_id' => $gap->competency_reference_id,
                        'gap' => (float) $gap->gap_score,
                        'severity' => $gap->severity,
                    ])->values()->all(),
                    'summary_payload' => [
                        'ipk' => $mahasiswa->ipk,
                        'sks_lulus' => $mahasiswa->sks_lulus,
                        'eligibility' => $this->eligibility($mahasiswa),
                        'keahlian' => $this->skillAchievements($mahasiswa),
                        'target_skills' => $this->targetSkills($mahasiswa),
                        'ik_average' => round((float) MahasiswaIkScore::query()->where('mahasiswa_id', $mahasiswa->id)->avg('score'), 2),
                        'cpl_average' => round($cplAverage, 2),
                        'plo_average' => round($ploAverage, 2),
                        'recommendation_count' => StudentRecommendation::query()->where('mahasiswa_id', $mahasiswa->id)->where('status', 'generated')->count(),
                    ],
                    'last_recalculated_at' => now(),
                ]
            );

            $this->audit->record('STUDENT_PROFILE_RECALCULATED', 'M6', $profile, [], $profile->toArray());

            return $profile->fresh();
        });
    }

    /**
     * Gerbang rekomendasi profil lulusan (Tabel 4.5): SKS ditempuh minimal 50% kurikulum.
     *
     * @return array{eligible: bool, sks_ditempuh: int, total_sks: int, ratio: float, min_ratio: float, reason: string}
     */
    public function eligibility(Mahasiswa $mahasiswa): array
    {
        $taken = (int) KrsDetail::query()
            ->whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id)->whereIn('status', ['approved', 'final']))
            ->get(['mata_kuliah_id', 'sks'])
            ->unique('mata_kuliah_id')
            ->sum('sks');
        $taken = max($taken, (int) $mahasiswa->sks_lulus);
        $total = (int) (Kurikulum::query()
            ->where('program_studi_id', $mahasiswa->program_studi_id)
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('status', 'active'))
            ->latest('year')
            ->value('total_sks') ?: config('sifak_flow.m4.default_total_sks', 144));
        $minRatio = (float) config('sifak_flow.m6.min_curriculum_ratio', 0.5);
        $ratio = round($taken / max(1, $total), 4);
        $eligible = $ratio >= $minRatio;

        return [
            'eligible' => $eligible,
            'sks_ditempuh' => $taken,
            'total_sks' => $total,
            'ratio' => $ratio,
            'min_ratio' => $minRatio,
            'reason' => $eligible
                ? 'SKS ditempuh telah mencapai ' . round($ratio * 100) . '% kurikulum.'
                : 'Rekomendasi profil lulusan belum ditampilkan: SKS ditempuh ' . $taken . ' dari ' . $total . ' (minimal ' . round($minRatio * 100) . '%).',
        ];
    }

    /**
     * Mahasiswa menginput keahlian yang ingin dicapai (hanya setelah memenuhi syarat 50% kurikulum).
     *
     * @param  list<string>  $skills
     */
    public function setTargetSkills(Mahasiswa $mahasiswa, array $skills): MahasiswaProfile
    {
        if (! $this->eligibility($mahasiswa)['eligible']) {
            throw ValidationException::withMessages(['skills' => $this->eligibility($mahasiswa)['reason']]);
        }

        $skills = collect($skills)->map(fn ($skill) => trim((string) $skill))->filter()->unique()->values();

        MahasiswaInterest::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('source', self::TARGET_SKILL_SOURCE)
            ->delete();

        $skills->each(fn (string $skill) => MahasiswaInterest::create([
            'tenant_id' => $mahasiswa->tenant_id,
            'mahasiswa_id' => $mahasiswa->id,
            'interest_area' => $skill,
            'level' => 'high',
            'source' => self::TARGET_SKILL_SOURCE,
            'verified' => false,
        ]));

        $this->audit->record('STUDENT_TARGET_SKILLS_SET', 'M6', $mahasiswa, [], ['skills' => $skills->all()]);

        return $this->recalculate($mahasiswa->fresh());
    }

    /**
     * Mahasiswa memutuskan sendiri pilihan profil lulusan/arah kariernya (human-in-the-loop).
     */
    public function choose(StudentRecommendation $recommendation): StudentRecommendation
    {
        StudentRecommendation::query()
            ->where('mahasiswa_id', $recommendation->mahasiswa_id)
            ->where('recommendation_type', $recommendation->recommendation_type)
            ->where('status', 'chosen')
            ->update(['status' => 'generated']);

        $recommendation->update(['status' => 'chosen']);
        $this->audit->record('STUDENT_RECOMMENDATION_CHOSEN', 'M6', $recommendation, [], $recommendation->toArray());

        return $recommendation->fresh();
    }

    /**
     * @return list<string>
     */
    public function targetSkills(Mahasiswa $mahasiswa): array
    {
        return MahasiswaInterest::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('source', self::TARGET_SKILL_SOURCE)
            ->pluck('interest_area')
            ->all();
    }

    /**
     * Proposal Revisi 57 (Gambar 4.15, ERD M6 Gambar 4.22): capaian IK dihitung dari nilai KHS yang dipetakan
     * melalui CPMK (pemetaan_cpmk_ik berbobot), lalu capaian CPL dihitung dari IK yang menyusunnya.
     * Mata kuliah tanpa RPS memakai pemetaan MK–CPL kurikulum sebagai cadangan.
     */
    private function calculateCplScores(Mahasiswa $mahasiswa): void
    {
        $details = KrsDetail::query()
            ->with('mataKuliah')
            ->whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id)->whereIn('status', ['approved', 'final']))
            ->whereNotNull('final_score')
            ->get();

        $rps = Cpmk::query()
            ->with(['ikMappings.indikatorKinerja', 'subCpmks'])
            ->whereIn('mata_kuliah_id', $details->pluck('mata_kuliah_id')->unique())
            ->get()
            ->groupBy('mata_kuliah_id');

        $ikItems = collect();
        $fallbackCpl = collect();

        foreach ($details as $detail) {
            $cpmks = $rps->get($detail->mata_kuliah_id, collect())->filter(fn (Cpmk $cpmk) => $cpmk->ikMappings->isNotEmpty());

            if ($cpmks->isNotEmpty()) {
                foreach ($cpmks as $cpmk) {
                    // Bobot CPMK pada RPS; bila kosong dijumlahkan dari bobot Sub-CPMK.
                    $cpmkWeight = (float) $cpmk->bobot ?: (float) $cpmk->subCpmks->sum('bobot') ?: 1.0;
                    $mappingTotal = max((float) $cpmk->ikMappings->sum('bobot'), 0.01);

                    foreach ($cpmk->ikMappings as $mapping) {
                        $items = $ikItems->get($mapping->indikator_kinerja_id, collect());
                        $items->push([
                            'score' => (float) $detail->final_score,
                            'weight' => max($cpmkWeight * (float) $mapping->bobot / $mappingTotal, 0.01),
                            'mata_kuliah' => $detail->mataKuliah?->code,
                            'cpmk' => $cpmk->code,
                            'sub_cpmk' => $cpmk->subCpmks->pluck('code')->all(),
                            'source' => 'RPS',
                        ]);
                        $ikItems->put($mapping->indikator_kinerja_id, $items);
                    }
                }

                continue;
            }

            PemetaanMkCpl::query()
                ->where('mata_kuliah_id', $detail->mata_kuliah_id)
                ->get()
                ->each(function (PemetaanMkCpl $mapping) use ($fallbackCpl, $detail) {
                    $items = $fallbackCpl->get($mapping->cpl_id, collect());
                    $items->push([
                        'score' => (float) $detail->final_score,
                        'weight' => max((float) $mapping->weight, 0.01),
                        'mata_kuliah' => $detail->mataKuliah?->code,
                        'source' => 'PEMETAAN_MK_CPL',
                    ]);
                    $fallbackCpl->put($mapping->cpl_id, $items);
                });
        }

        // 1) skor_ik_mahasiswa
        $indicators = IndikatorKinerja::query()->whereIn('id', $ikItems->keys())->get()->keyBy('id');
        MahasiswaIkScore::query()->where('mahasiswa_id', $mahasiswa->id)->whereNotIn('indikator_kinerja_id', $ikItems->keys())->delete();

        $ikScores = $ikItems->map(function (Collection $items, int $ikId) use ($mahasiswa) {
            $score = round($this->weightedAverage($items), 2);

            MahasiswaIkScore::updateOrCreate(
                ['tenant_id' => $mahasiswa->tenant_id, 'mahasiswa_id' => $mahasiswa->id, 'indikator_kinerja_id' => $ikId],
                ['score' => $score, 'calculated_at' => now(), 'payload' => ['items' => $items->values()->all()]]
            );

            return $score;
        });

        // 2) skor_cpl_mahasiswa dari skor IK pada CPL yang sama (berbobot IK).
        $cplItems = collect();

        foreach ($ikScores as $ikId => $score) {
            $indicator = $indicators->get($ikId);

            if (! $indicator) {
                continue;
            }

            $items = $cplItems->get($indicator->cpl_id, collect());
            $items->push([
                'score' => $score,
                'weight' => max((float) $indicator->bobot, 0.01),
                'ik' => $indicator->code,
                'source' => 'IK',
            ]);
            $cplItems->put($indicator->cpl_id, $items);
        }

        foreach ($fallbackCpl as $cplId => $items) {
            $cplItems->put($cplId, $cplItems->get($cplId, collect())->merge($items));
        }

        $cplItems->each(function (Collection $items, int $cplId) use ($mahasiswa) {
            MahasiswaCplScore::updateOrCreate(
                [
                    'tenant_id' => $mahasiswa->tenant_id,
                    'mahasiswa_id' => $mahasiswa->id,
                    'cpl_id' => $cplId,
                    'semester' => (string) $mahasiswa->semester,
                ],
                [
                    'score' => round($this->weightedAverage($items), 2),
                    'source' => 'M6',
                    'calculated_at' => now(),
                    'payload' => ['items' => $items->values()->all()],
                ]
            );
        });
    }

    private function weightedAverage(Collection $items): float
    {
        $totalWeight = $items->sum('weight');

        return $totalWeight > 0 ? $items->sum(fn (array $item) => $item['score'] * $item['weight']) / $totalWeight : 0.0;
    }

    private function calculatePloScores(Mahasiswa $mahasiswa): void
    {
        $cplScores = MahasiswaCplScore::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->get()
            ->keyBy('cpl_id');

        $scores = collect();

        PemetaanCplPlo::query()
            ->with('plo')
            ->get()
            ->groupBy('plo_id')
            ->each(function (Collection $mappings, int $ploId) use ($mahasiswa, $cplScores, $scores) {
                $weighted = 0;
                $totalWeight = 0;
                $breakdown = [];

                foreach ($mappings as $mapping) {
                    $cplScore = $cplScores->get($mapping->cpl_id);

                    if (! $cplScore) {
                        continue;
                    }

                    $weight = max((float) $mapping->weight, 0.01);
                    $weighted += (float) $cplScore->score * $weight;
                    $totalWeight += $weight;
                    $breakdown[] = ['cpl_id' => $mapping->cpl_id, 'score' => (float) $cplScore->score, 'weight' => $weight];
                }

                if ($totalWeight <= 0) {
                    return;
                }

                $scores->push([
                    'plo_id' => $ploId,
                    'score' => round($weighted / $totalWeight, 2),
                    'payload' => ['breakdown' => $breakdown],
                ]);
            });

        $scores->sortByDesc('score')->values()->each(function (array $score, int $index) use ($mahasiswa) {
            MahasiswaPloScore::updateOrCreate(
                ['tenant_id' => $mahasiswa->tenant_id, 'mahasiswa_id' => $mahasiswa->id, 'plo_id' => $score['plo_id']],
                ['score' => $score['score'], 'rank_order' => $index + 1, 'calculated_at' => now(), 'payload' => $score['payload']]
            );
        });
    }

    private function calculateGraduateProfileScores(Mahasiswa $mahasiswa): void
    {
        $ploScores = MahasiswaPloScore::query()->where('mahasiswa_id', $mahasiswa->id)->get()->keyBy('plo_id');
        $items = collect();

        GraduateProfile::query()
            ->where(function ($query) use ($mahasiswa) {
                $query->whereNull('program_studi_id')->orWhere('program_studi_id', $mahasiswa->program_studi_id);
            })
            ->where('active', true)
            ->with('plos')
            ->get()
            ->each(function (GraduateProfile $profile) use ($items, $ploScores) {
                $weighted = 0;
                $totalWeight = 0;
                $breakdown = [];

                foreach ($profile->plos as $plo) {
                    $score = $ploScores->get($plo->id);

                    if (! $score) {
                        continue;
                    }

                    $weight = max((float) $plo->pivot->weight, 0.01);
                    $weighted += (float) $score->score * $weight;
                    $totalWeight += $weight;
                    $breakdown[] = ['plo_id' => $plo->id, 'score' => (float) $score->score, 'weight' => $weight];
                }

                if ($totalWeight > 0) {
                    $items->push(['profile' => $profile, 'score' => round($weighted / $totalWeight, 2), 'breakdown' => $breakdown]);
                }
            });

        // Keahlian yang ingin dicapai mahasiswa ikut menentukan profil lulusan (arah karier).
        $targets = implode(' ', $this->targetSkills($mahasiswa));
        $skillWeight = (float) config('sifak_flow.m6.target_skill_weight', 0.25);

        if ($targets !== '' && $items->isNotEmpty()) {
            $similarity = (new TextSimilarity())->fit($items->map(fn (array $item) => $this->profileText($item['profile'])));

            $items = $items->map(function (array $item) use ($similarity, $targets, $skillWeight) {
                $match = round(min(1.0, $similarity->similarity($targets, $this->profileText($item['profile'])) / 0.45) * 100, 2);
                $item['breakdown'][] = ['target_skill_match' => $match, 'weight' => $skillWeight];
                $item['score'] = round((1 - $skillWeight) * $item['score'] + $skillWeight * $match, 2);

                return $item;
            });
        }

        $items->sortByDesc('score')->values()->each(function (array $item, int $index) use ($mahasiswa) {
            MahasiswaGraduateProfileScore::updateOrCreate(
                ['tenant_id' => $mahasiswa->tenant_id, 'mahasiswa_id' => $mahasiswa->id, 'graduate_profile_id' => $item['profile']->id],
                [
                    'score' => $item['score'],
                    'rank_order' => $index + 1,
                    'generated_at' => now(),
                    'payload' => ['breakdown' => $item['breakdown']],
                ]
            );
        });
    }

    private function calculateCompetencyGaps(Mahasiswa $mahasiswa): void
    {
        $target = 80;

        MahasiswaCplScore::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->get()
            ->each(fn (MahasiswaCplScore $score) => $this->upsertGap($mahasiswa, 'CPL', $score->cpl_id, (float) $score->score, $target));

        MahasiswaPloScore::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->get()
            ->each(fn (MahasiswaPloScore $score) => $this->upsertGap($mahasiswa, 'PLO', $score->plo_id, (float) $score->score, $target));
    }

    private function generateRecommendations(Mahasiswa $mahasiswa): void
    {
        StudentRecommendation::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'generated')
            ->update(['status' => 'superseded']);

        $recommendations = collect()
            // Gambar 4.15: M6 hanya merekomendasikan profil lulusan sebagai arah karier beserta gap CPL.
            // Rekomendasi pembimbing ditangani M7 (TaSupervisionService).
            ->merge($this->graduateProfileRecommendations($mahasiswa))
            ->merge($this->careerRecommendations($mahasiswa));

        $recommendations
            ->groupBy('recommendation_type')
            ->each(function (Collection $items, string $type) use ($mahasiswa) {
                $payload = [];

                $limit = in_array($type, ['GRADUATE_PROFILE', 'CAREER'], true) ? (int) config('sifak_flow.m6.top_profiles', 3) : 5;

                $items->sortByDesc('score')->values()->take($limit)->each(function (array $item, int $index) use ($mahasiswa, &$payload) {
                    $recommendation = StudentRecommendation::create($item + [
                        'tenant_id' => $mahasiswa->tenant_id,
                        'mahasiswa_id' => $mahasiswa->id,
                        'rank_order' => $index + 1,
                        'status' => 'generated',
                        'generated_at' => now(),
                    ]);

                    $payload[] = $recommendation->toArray();
                });

                RecommendationHistory::create([
                    'tenant_id' => $mahasiswa->tenant_id,
                    'mahasiswa_id' => $mahasiswa->id,
                    'recommendation_type' => $type,
                    'payload_json' => $payload,
                    'model_version' => self::MODEL_VERSION,
                    'generated_at' => now(),
                ]);
            });
    }

    private function graduateProfileRecommendations(Mahasiswa $mahasiswa): Collection
    {
        if (! $this->eligibility($mahasiswa)['eligible']) {
            return collect();
        }

        return $this->topProfiles($mahasiswa)
            ->map(fn (MahasiswaGraduateProfileScore $score) => [
                'recommendation_type' => 'GRADUATE_PROFILE',
                'reference_type' => GraduateProfile::class,
                'reference_id' => $score->graduate_profile_id,
                'score' => (float) $score->score,
                'reason_summary' => 'Profil lulusan cocok berdasarkan capaian CPL dan keahlian yang ingin dicapai.',
                'payload' => [
                    'profile_name' => $score->graduateProfile?->name,
                    'breakdown' => $score->payload['breakdown'] ?? [],
                    'cpl_gaps' => $this->profileCplGaps($mahasiswa, $score->graduateProfile),
                ],
            ]);
    }

    private function careerRecommendations(Mahasiswa $mahasiswa): Collection
    {
        if (! $this->eligibility($mahasiswa)['eligible']) {
            return collect();
        }

        return $this->topProfiles($mahasiswa)
            ->map(fn (MahasiswaGraduateProfileScore $score) => [
                'recommendation_type' => 'CAREER',
                'reference_type' => GraduateProfile::class,
                'reference_id' => $score->graduate_profile_id,
                'score' => (float) $score->score,
                'reason_summary' => 'Arah karier ' . ($score->graduateProfile?->name ?? 'profil lulusan') . ' sesuai capaian CPL saat ini.',
                'payload' => [
                    'career_area' => $score->graduateProfile?->name,
                    'cpl_gaps' => $this->profileCplGaps($mahasiswa, $score->graduateProfile),
                ],
            ]);
    }

    private function topProfiles(Mahasiswa $mahasiswa): Collection
    {
        return MahasiswaGraduateProfileScore::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->with('graduateProfile.plos')
            ->orderBy('rank_order')
            ->limit((int) config('sifak_flow.m6.top_profiles', 3))
            ->get();
    }

    /**
     * Gap CPL untuk satu profil lulusan: CPL yang terpetakan ke PLO profil dengan skor di bawah target.
     *
     * @return list<array{cpl: string|null, score: float, target: float, gap: float}>
     */
    private function profileCplGaps(Mahasiswa $mahasiswa, ?GraduateProfile $profile): array
    {
        if (! $profile) {
            return [];
        }

        $target = (float) config('sifak_flow.m6.cpl_target', 80);
        $cplIds = PemetaanCplPlo::query()->whereIn('plo_id', $profile->plos->pluck('id'))->pluck('cpl_id')->unique();
        $scores = MahasiswaCplScore::query()->where('mahasiswa_id', $mahasiswa->id)->whereIn('cpl_id', $cplIds)->get()->keyBy('cpl_id');

        return Cpl::query()
            ->whereIn('id', $cplIds)
            ->get()
            ->map(fn (Cpl $cpl) => [
                'cpl' => $cpl->code ?? $cpl->name,
                'score' => (float) ($scores->get($cpl->id)?->score ?? 0),
                'target' => $target,
                'gap' => round(max(0, $target - (float) ($scores->get($cpl->id)?->score ?? 0)), 2),
            ])
            ->filter(fn (array $row) => $row['gap'] > 0)
            ->sortByDesc('gap')
            ->values()
            ->all();
    }

    private function profileText(GraduateProfile $profile): string
    {
        return implode(' ', array_filter([$profile->name, $profile->name, $profile->description, implode(' ', (array) ($profile->metadata['skills'] ?? []))]));
    }

    /**
     * Capaian keahlian mahasiswa: rata-rata nilai MK per rumpun ilmu, dipetakan ke master keahlian.
     *
     * @return list<array{keahlian: string, score: float}>
     */
    private function skillAchievements(Mahasiswa $mahasiswa): array
    {
        $byRumpun = KrsDetail::query()
            ->with('mataKuliah')
            ->whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id)->whereIn('status', ['approved', 'final']))
            ->whereNotNull('final_score')
            ->get()
            ->filter(fn (KrsDetail $detail) => $detail->mataKuliah?->rumpun_ilmu_id)
            ->groupBy(fn (KrsDetail $detail) => $detail->mataKuliah->rumpun_ilmu_id)
            ->map(fn (Collection $items) => round((float) $items->avg('final_score'), 2));

        if ($byRumpun->isEmpty()) {
            return [];
        }

        return Keahlian::query()
            ->whereIn('rumpun_ilmu_id', $byRumpun->keys())
            ->get()
            ->map(fn (Keahlian $keahlian) => ['keahlian' => $keahlian->name, 'score' => $byRumpun->get($keahlian->rumpun_ilmu_id)])
            ->sortByDesc('score')
            ->values()
            ->take(10)
            ->all();
    }

    private function upsertGap(Mahasiswa $mahasiswa, string $type, int $referenceId, float $currentScore, float $target): void
    {
        $gap = max(0, $target - $currentScore);

        CompetencyGap::updateOrCreate(
            [
                'tenant_id' => $mahasiswa->tenant_id,
                'mahasiswa_id' => $mahasiswa->id,
                'competency_type' => $type,
                'competency_reference_id' => $referenceId,
            ],
            [
                'current_score' => $currentScore,
                'target_score' => $target,
                'gap_score' => $gap,
                'severity' => match (true) {
                    $gap >= 20 => 'high',
                    $gap >= 10 => 'medium',
                    default => 'low',
                },
            ]
        );
    }

    private function courseAverage(Mahasiswa $mahasiswa): float
    {
        return (float) KrsDetail::query()
            ->whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id))
            ->whereNotNull('final_score')
            ->avg('final_score');
    }
}
