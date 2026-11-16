<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\DosenProfilingResult;
use App\Models\JadwalKuliah;
use App\Models\Keahlian;
use App\Models\MataKuliah;
use App\Models\RiwayatMengajar;
use App\Models\RumpunIlmu;
use App\Models\Semester;
use App\Models\SidangAssignment;
use App\Models\TugasAkhir;
use App\Services\Shared\Audit\AuditService;
use App\Support\Profiling\TextSimilarity;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Profiling dosen M5: dari bukti (riwayat mengajar semester sebelumnya, sertifikasi, publikasi,
 * keahlian, pendidikan, pengalaman industri, riwayat membimbing/menguji) menghasilkan:
 * - rumpun ilmu yang cocok diajar,
 * - mata kuliah yang cocok diajar,
 * - bidang (keahlian) yang cocok untuk membimbing TA,
 * - bidang (keahlian) yang cocok untuk menguji sidang.
 *
 * Setiap komponen bernilai 0-100 dan digabung dengan bobot config sifak_m5.profiling.weights.
 * Banyak bukti relevan digabung secara "noisy-or" (1 - Π(1 - kontribusi)) sehingga skor naik
 * dengan jumlah bukti tetapi tidak pernah melewati 100.
 */
class DosenProfilingService
{
    /** @var array<int|string, array> target per tenant */
    private array $targets = [];

    /** @var array<string, array> bukti per dosen + semester */
    private array $evidence = [];

    public function __construct(
        private readonly TextSimilarity $text,
        private readonly AuditService $audit,
    ) {}

    /**
     * Salin jadwal kuliah final dari semester sebelumnya ke riwayat mengajar,
     * agar profiling selalu memakai history semester lalu tanpa input manual.
     */
    public function syncTeachingHistory(?Semester $reference = null): int
    {
        $synced = 0;

        JadwalKuliah::query()
            ->with(['mataKuliah', 'kelasKuliah', 'semester'])
            ->where('status', 'final')
            ->whereNotNull('dosen_id')
            ->whereNotNull('mata_kuliah_id')
            ->whereHas('semester', fn ($query) => $reference
                ? $query->where('starts_on', '<', $reference->starts_on)
                : $query->where('ends_on', '<', today()))
            ->get()
            ->unique(fn (JadwalKuliah $jadwal) => implode('-', [$jadwal->dosen_id, $jadwal->mata_kuliah_id, $jadwal->semester_id, $jadwal->kelas_kuliah_id]))
            ->each(function (JadwalKuliah $jadwal) use (&$synced) {
                RiwayatMengajar::updateOrCreate(
                    [
                        'tenant_id' => $jadwal->tenant_id,
                        'dosen_id' => $jadwal->dosen_id,
                        'mata_kuliah_id' => $jadwal->mata_kuliah_id,
                        'semester_id' => $jadwal->semester_id,
                        'class_name' => $jadwal->kelasKuliah?->kode_kelas,
                    ],
                    [
                        'tahun_akademik_id' => $jadwal->semester?->tahun_akademik_id,
                        'sks' => $jadwal->mataKuliah?->sks ?? 0,
                        'student_count' => $jadwal->kelasKuliah?->jumlah_peserta ?? 0,
                        'status' => 'completed',
                    ]
                );
                $synced++;
            });

        return $synced;
    }

    /**
     * Jalankan profiling satu dosen dan simpan hasil per kategori.
     *
     * @return Collection<int, DosenProfilingResult>
     */
    public function profile(Dosen $dosen, ?Semester $semester = null): Collection
    {
        $targets = $this->targets();
        $evidence = $this->evidenceFor($dosen, $semester);
        $weights = config('sifak_m5.profiling.weights');
        $keep = config('sifak_m5.profiling.keep_top');

        $results = [
            'rumpun' => $targets['rumpun']->map(fn (array $target) => $this->scoreTarget('rumpun', $target, $evidence, $weights['rumpun'])),
            'mata_kuliah' => $targets['mata_kuliah']->map(fn (array $target) => $this->scoreTarget('mata_kuliah', $target, $evidence, $weights['mata_kuliah'])),
            'pembimbing' => $targets['bidang']->map(fn (array $target) => $this->scoreTarget('pembimbing', $target, $evidence, $weights['pembimbing'])),
            'penguji' => $targets['bidang']->map(fn (array $target) => $this->scoreTarget('penguji', $target, $evidence, $weights['penguji'])),
        ];

        DosenProfilingResult::query()
            ->where('dosen_id', $dosen->id)
            ->when($semester, fn ($query) => $query->where('semester_id', $semester->id), fn ($query) => $query->whereNull('semester_id'))
            ->delete();

        $now = now();
        $saved = collect();

        foreach ($results as $category => $rows) {
            $rows->filter(fn (array $row) => $row['score'] > 0)
                ->sortByDesc('score')
                ->take($keep[$category] ?? 10)
                ->values()
                ->each(function (array $row, int $index) use ($dosen, $semester, $category, $now, $saved) {
                    $saved->push(DosenProfilingResult::create([
                        'tenant_id' => $dosen->tenant_id,
                        'dosen_id' => $dosen->id,
                        'semester_id' => $semester?->id,
                        'category' => $category,
                        'target_type' => $row['target']['type'],
                        'target_id' => $row['target']['id'],
                        'target_name' => $row['target']['name'],
                        'ranking' => $index + 1,
                        'score' => $row['score'],
                        'components' => $row['components'],
                        'evidence' => $row['evidence'],
                        'generated_at' => $now,
                    ]));
                });
        }

        $this->audit->record('DOSEN_PROFILING_GENERATED', 'M5', $dosen, [], [
            'dosen_id' => $dosen->id,
            'semester_id' => $semester?->id,
            'top' => collect($results)->map(fn (Collection $rows) => $rows->sortByDesc('score')->first()['target']['name'] ?? null)->all(),
        ]);

        return $saved;
    }

    /**
     * Komponen skor dosen untuk satu MK, dipakai DosenMatchingService (matriks kesesuaian).
     *
     * @return array{rumpun: float, history: float, publication: float, certification: float, keahlian: float, evidence: array}
     */
    public function scoreCourse(Dosen $dosen, MataKuliah $mataKuliah, ?Semester $semester = null): array
    {
        $targets = $this->targets();
        $evidence = $this->evidenceFor($dosen, $semester);
        $course = $targets['mata_kuliah']->get($mataKuliah->id) ?? $this->courseTarget($mataKuliah);
        $courseResult = $this->scoreTarget('mata_kuliah', $course, $evidence, config('sifak_m5.profiling.weights.mata_kuliah'));

        $rumpunScore = 0.0;
        if ($mataKuliah->rumpun_ilmu_id && ($rumpun = $targets['rumpun']->get($mataKuliah->rumpun_ilmu_id))) {
            $rumpunScore = $this->scoreTarget('rumpun', $rumpun, $evidence, config('sifak_m5.profiling.weights.rumpun'))['score'];
        }

        return [
            'rumpun' => $rumpunScore,
            'history' => $courseResult['components']['teaching'] ?? 0,
            'publication' => $courseResult['components']['publication'] ?? 0,
            'certification' => $courseResult['components']['certification'] ?? 0,
            'keahlian' => $courseResult['components']['keahlian'] ?? 0,
            'evidence' => $courseResult['evidence'],
        ];
    }

    /**
     * Kosongkan cache (dipanggil antar tenant atau setelah data dosen berubah).
     */
    public function flush(): void
    {
        $this->targets = [];
        $this->evidence = [];
    }

    private function scoreTarget(string $category, array $target, array $evidence, array $weights): array
    {
        $components = [];
        $reasons = [];

        foreach ($weights as $component => $weight) {
            [$score, $componentReasons] = $this->component($component, $target, $evidence);
            $components[$component] = round($score, 1);
            array_push($reasons, ...$componentReasons);
        }

        $final = 0.0;
        foreach ($weights as $component => $weight) {
            $final += $weight * $components[$component];
        }

        usort($reasons, fn ($a, $b) => $b['weight'] <=> $a['weight']);

        return [
            'target' => $target,
            'score' => round(min(100, $final), 2),
            'components' => $components,
            'evidence' => array_values(array_unique(array_column(array_slice($reasons, 0, 5), 'label'))),
        ];
    }

    /**
     * @return array{0: float, 1: list<array{label: string, weight: float}>}
     */
    private function component(string $component, array $target, array $evidence): array
    {
        $contributions = [];

        foreach ($evidence[$component] ?? [] as $item) {
            $relevance = match ($component) {
                'teaching' => $this->teachingRelevance($item, $target),
                'keahlian' => $this->keahlianRelevance($item, $target),
                default => $this->text->strength($item['text'], $target['doc']),
            };

            $contribution = $this->factor($component) * $item['weight'] * $relevance;

            if ($contribution > 0) {
                $contributions[] = ['label' => $item['label'], 'weight' => $contribution];
            }
        }

        $miss = 1.0;
        foreach ($contributions as $contribution) {
            $miss *= 1 - min(1, $contribution['weight']);
        }

        $reasons = array_values(array_filter($contributions, fn ($contribution) => $contribution['weight'] >= 0.15));

        return [100 * (1 - $miss), $reasons];
    }

    /**
     * Kontribusi maksimum satu bukti per komponen (1 bukti sempurna = factor x 100).
     */
    private function factor(string $component): float
    {
        return match ($component) {
            'teaching' => 0.6,
            'keahlian' => 0.9,
            'certification' => 0.8,
            'education' => 0.8,
            'publication' => 0.6,
            'industry' => 0.6,
            'supervision', 'examination' => 0.4,
            default => 0.5,
        };
    }

    private function teachingRelevance(array $item, array $target): float
    {
        $textual = $this->text->strength($item['text'], $target['doc']);

        return match ($target['type']) {
            // MK yang sama jauh lebih kuat daripada MK lain di rumpun yang sama.
            'mata_kuliah' => $item['mata_kuliah_id'] === $target['id'] ? 1.0 : max(
                $item['rumpun_ilmu_id'] && $item['rumpun_ilmu_id'] === $target['rumpun_ilmu_id'] ? 0.2 : 0.0,
                0.5 * $textual
            ),
            'rumpun_ilmu' => $item['rumpun_ilmu_id'] === $target['id'] ? 1.0 : 0.6 * $textual,
            default => max(
                $item['rumpun_ilmu_id'] && $item['rumpun_ilmu_id'] === $target['rumpun_ilmu_id'] ? 0.5 : 0.0,
                $textual
            ),
        };
    }

    private function keahlianRelevance(array $item, array $target): float
    {
        $textual = $this->text->strength($item['text'], $target['doc']);

        return match ($target['type']) {
            'keahlian' => $item['keahlian_id'] === $target['id'] ? 1.0 : $textual,
            'rumpun_ilmu' => $item['rumpun_ilmu_id'] && $item['rumpun_ilmu_id'] === $target['id'] ? 1.0 : $textual,
            default => max(
                $item['rumpun_ilmu_id'] && $item['rumpun_ilmu_id'] === $target['rumpun_ilmu_id'] ? 0.35 : 0.0,
                $textual
            ),
        };
    }

    /**
     * Dokumen target (rumpun, MK, bidang) per tenant; IDF dihitung dari seluruh dokumen ini.
     */
    private function targets(): array
    {
        $tenantKey = app(TenantContext::class)->id() ?? 'central';

        if (isset($this->targets[$tenantKey])) {
            return $this->targets[$tenantKey];
        }

        $keahlians = Keahlian::query()->with('rumpunIlmu')->where('status', 'active')->get();
        $courses = MataKuliah::query()->with('rumpunIlmu')->where('status', 'active')->get();

        $rumpuns = RumpunIlmu::query()->get()->mapWithKeys(fn (RumpunIlmu $rumpun) => [$rumpun->id => [
            'type' => 'rumpun_ilmu',
            'id' => $rumpun->id,
            'name' => $rumpun->name,
            'rumpun_ilmu_id' => $rumpun->id,
            'doc' => implode(' ', [
                $rumpun->name,
                $rumpun->name,
                $rumpun->description,
                $keahlians->where('rumpun_ilmu_id', $rumpun->id)->pluck('name')->implode(' '),
                $courses->where('rumpun_ilmu_id', $rumpun->id)->pluck('name')->implode(' '),
            ]),
        ]]);

        $mataKuliahs = $courses->mapWithKeys(fn (MataKuliah $mataKuliah) => [$mataKuliah->id => $this->courseTarget($mataKuliah)]);

        $bidang = $keahlians->mapWithKeys(fn (Keahlian $keahlian) => [$keahlian->id => [
            'type' => 'keahlian',
            'id' => $keahlian->id,
            'name' => $keahlian->name,
            'rumpun_ilmu_id' => $keahlian->rumpun_ilmu_id,
            'doc' => implode(' ', [$keahlian->name, $keahlian->name, $keahlian->description]),
        ]]);

        // Tenant tanpa master keahlian: bidang pembimbing/penguji memakai rumpun ilmu.
        if ($bidang->isEmpty()) {
            $bidang = $rumpuns;
        }

        $this->text->fit($rumpuns->pluck('doc')->merge($mataKuliahs->pluck('doc'))->merge($bidang->pluck('doc')));

        return $this->targets[$tenantKey] = [
            'rumpun' => $rumpuns,
            'mata_kuliah' => $mataKuliahs,
            'bidang' => $bidang,
        ];
    }

    private function courseTarget(MataKuliah $mataKuliah): array
    {
        return [
            'type' => 'mata_kuliah',
            'id' => $mataKuliah->id,
            'name' => $mataKuliah->name,
            'rumpun_ilmu_id' => $mataKuliah->rumpun_ilmu_id,
            // Hanya nama MK; kecocokan rumpun sudah dihitung lewat relasi rumpun_ilmu_id.
            'doc' => implode(' ', [$mataKuliah->name, $mataKuliah->name]),
        ];
    }

    /**
     * Kumpulkan bukti dosen. Tiap item: label (untuk alasan), text (untuk kemiripan), weight 0..1.
     */
    private function evidenceFor(Dosen $dosen, ?Semester $semester): array
    {
        $key = (app(TenantContext::class)->id() ?? 'central') . ':' . $dosen->id . ':' . ($semester?->id ?? '-');

        if (isset($this->evidence[$key])) {
            return $this->evidence[$key];
        }

        $config = config('sifak_m5.profiling');
        $today = today();

        return $this->evidence[$key] = [
            'teaching' => $this->teachingEvidence($dosen, $semester),

            'certification' => $dosen->sertifikasis()
                ->where('validation_status', 'validated')
                ->where(fn ($query) => $query->whereNull('expires_on')->orWhere('expires_on', '>=', $today))
                ->get()
                ->map(fn ($sertifikasi) => [
                    'label' => 'Sertifikasi: ' . $sertifikasi->name,
                    'text' => implode(' ', [$sertifikasi->name, $sertifikasi->field, $sertifikasi->issuer]),
                    'weight' => 1.0,
                ])
                // Isian bebas di master dosen dihitung setengah karena belum tervalidasi.
                ->merge(collect($dosen->certifications ?? [])->map(fn ($name) => [
                    'label' => 'Sertifikasi (belum divalidasi): ' . $name,
                    'text' => (string) $name,
                    'weight' => 0.5,
                ]))
                ->all(),

            'publication' => $dosen->publikasis()
                ->get()
                ->map(fn ($publikasi) => [
                    'label' => 'Publikasi: ' . Str::limit($publikasi->title, 80) . ($publikasi->year ? ' (' . $publikasi->year . ')' : ''),
                    'text' => implode(' ', [$publikasi->title, $publikasi->field, implode(' ', $publikasi->keywords ?? [])]),
                    'weight' => $publikasi->year && $publikasi->year < $today->year - $config['publication_recent_years']
                        ? (float) $config['publication_old_factor']
                        : 1.0,
                ])
                ->merge(collect($dosen->publications ?? [])->map(fn ($title) => [
                    'label' => 'Publikasi (belum divalidasi): ' . Str::limit((string) $title, 80),
                    'text' => (string) $title,
                    'weight' => 0.5,
                ]))
                ->all(),

            'keahlian' => $dosen->keahlians()
                ->get()
                ->map(fn (Keahlian $keahlian) => [
                    'label' => 'Keahlian: ' . $keahlian->name . ' (' . $keahlian->pivot->level . ($keahlian->pivot->validation_status === 'validated' ? ', tervalidasi' : '') . ')',
                    'text' => implode(' ', [$keahlian->name, $keahlian->description]),
                    'keahlian_id' => $keahlian->id,
                    'rumpun_ilmu_id' => $keahlian->rumpun_ilmu_id,
                    'weight' => ($config['keahlian_level_weights'][$keahlian->pivot->level] ?? 0.65)
                        * ($keahlian->pivot->validation_status === 'validated' ? 1.0 : (float) $config['keahlian_pending_factor']),
                ])
                ->merge(collect($dosen->skills ?? [])->map(fn ($skill) => [
                    'label' => 'Keahlian (belum divalidasi): ' . $skill,
                    'text' => (string) $skill,
                    'keahlian_id' => null,
                    'rumpun_ilmu_id' => null,
                    'weight' => 0.4,
                ]))
                ->all(),

            'education' => $dosen->pendidikans()
                ->get()
                ->map(fn ($pendidikan) => [
                    'label' => 'Pendidikan ' . $pendidikan->degree . ' ' . ($pendidikan->study_program ?: $pendidikan->field),
                    'text' => implode(' ', [$pendidikan->field, $pendidikan->study_program]),
                    'weight' => $config['degree_weights'][$pendidikan->degree] ?? 0.5,
                ])
                ->all(),

            'industry' => $dosen->pengalamanIndustris()
                ->get()
                ->map(fn ($pengalaman) => [
                    'label' => 'Industri: ' . trim($pengalaman->position . ' di ' . $pengalaman->institution),
                    'text' => implode(' ', [$pengalaman->field, $pengalaman->position, $pengalaman->description]),
                    'weight' => 1.0,
                ])
                ->all(),

            'supervision' => TugasAkhir::query()
                ->where(fn ($query) => $query->where('pembimbing_1_id', $dosen->id)->orWhere('pembimbing_2_id', $dosen->id))
                ->get()
                ->map(fn (TugasAkhir $ta) => [
                    'label' => 'Membimbing TA: ' . Str::limit($ta->judul, 70),
                    'text' => $this->taText($ta),
                    'weight' => $ta->pembimbing_1_id === $dosen->id ? 1.0 : 0.7,
                ])
                ->all(),

            'examination' => SidangAssignment::query()
                ->with('registration.tugasAkhir')
                ->where('dosen_id', $dosen->id)
                ->where('role', 'like', 'PENGUJI%')
                ->get()
                ->filter(fn (SidangAssignment $assignment) => $assignment->registration?->tugasAkhir)
                ->map(fn (SidangAssignment $assignment) => [
                    'label' => 'Menguji TA: ' . Str::limit($assignment->registration->tugasAkhir->judul, 70),
                    'text' => $this->taText($assignment->registration->tugasAkhir),
                    'weight' => 1.0,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Riwayat mengajar semester SEBELUM semester acuan; bobot meluruh tiap semester mundur
     * dan disesuaikan dengan rata-rata evaluasi mahasiswa (skala 1-5).
     */
    private function teachingEvidence(Dosen $dosen, ?Semester $semester): array
    {
        $lookback = (int) config('sifak_m5.profiling.teaching_lookback_semesters', 6);
        $unknownDistance = (int) config('sifak_m5.profiling.teaching_unknown_semester_distance', 3);
        $decay = (float) config('sifak_m5.profiling.teaching_recency_decay', 0.85);

        $histories = $dosen->riwayatMengajars()
            ->with(['mataKuliah.rumpunIlmu', 'semester'])
            ->get()
            ->filter(fn (RiwayatMengajar $riwayat) => $riwayat->mataKuliah
                && (! $semester || ! $riwayat->semester || $riwayat->semester->starts_on->lt($semester->starts_on)));

        // Urutan semester mundur: semester terakhir = 1. Riwayat tanpa semester memakai jarak $unknownDistance.
        $order = $histories->pluck('semester')->filter()->unique('id')
            ->sortByDesc(fn (Semester $item) => $item->starts_on)
            ->values()
            ->mapWithKeys(fn (Semester $item, int $index) => [$item->id => $index + 1]);

        return $histories
            ->map(function (RiwayatMengajar $riwayat) use ($order, $lookback, $decay, $unknownDistance) {
                $distance = $riwayat->semester_id ? ($order[$riwayat->semester_id] ?? $lookback) : $unknownDistance;

                if ($distance > $lookback) {
                    return null;
                }

                $evaluation = (float) $riwayat->average_evaluation;
                $evaluationFactor = $evaluation > 0 ? max(0.75, min(1.15, $evaluation / 4)) : 1.0;
                $mataKuliah = $riwayat->mataKuliah;

                return [
                    'label' => 'Mengajar ' . $mataKuliah->name
                        . ' (' . ($riwayat->semester?->code ?? 'riwayat lama')
                        . ($evaluation > 0 ? ', evaluasi ' . number_format($evaluation, 2) : '') . ')',
                    'text' => implode(' ', [$mataKuliah->name, $mataKuliah->rumpunIlmu?->name]),
                    'mata_kuliah_id' => $mataKuliah->id,
                    'rumpun_ilmu_id' => $mataKuliah->rumpun_ilmu_id,
                    'weight' => min(1.0, ($decay ** ($distance - 1)) * $evaluationFactor),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function taText(TugasAkhir $ta): string
    {
        return implode(' ', [$ta->judul, $ta->judul_en, $ta->topik, implode(' ', $ta->keywords ?? [])]);
    }
}
