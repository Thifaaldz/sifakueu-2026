<?php

namespace App\Services\Sifak;

use App\Models\Dosen;
use App\Models\DosenProfil;
use App\Models\Keahlian;
use App\Models\MataKuliah;
use App\Models\RumpunIlmu;
use App\Models\TugasAkhir;
use App\Services\Shared\Audit\AuditService;
use App\Support\Profiling\TextSimilarity;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;

/**
 * M5 — penentuan rumpun ilmu dengan TF-IDF dan cosine similarity (Asri dkk., 2025).
 *
 * Gambar 4.14: teks publikasi dosen dicocokkan dengan daftar rumpun ilmu, rumpun ditetapkan
 * dan disimpan pada profil dosen. Gambar 4.16: rumpun ilmu judul TA ditentukan dengan cara
 * yang sama. Rumpun inilah dasar rekomendasi pengampu (M5), penguji (M1), dan pembimbing (M7).
 */
class RumpunIlmuService
{
    /** @var array<int|string, Collection> dokumen rumpun per tenant */
    private array $documents = [];

    /** @var array<int|string, TextSimilarity> model TF-IDF per tenant (instans terpisah dari profiling M5) */
    private array $models = [];

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @return Collection<int, array{rumpun_ilmu_id: int, name: string, score: float}>
     */
    public function classify(?string $text): Collection
    {
        $documents = $this->documents();

        if (blank($text) || $documents->isEmpty()) {
            return collect();
        }

        $model = $this->model();

        return $documents
            ->map(fn (array $rumpun) => [
                'rumpun_ilmu_id' => $rumpun['id'],
                'name' => $rumpun['name'],
                'score' => round($model->similarity($text, $rumpun['doc']) * 100, 2),
            ])
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Tetapkan rumpun ilmu dosen dari teks publikasinya (Google Scholar, SINTA, Scopus).
     */
    public function determineForDosen(Dosen $dosen): ?array
    {
        $text = $this->publicationText($dosen);
        $source = 'publikasi';

        if (blank($text)) {
            // Dosen tanpa publikasi: gunakan keahlian sebagai teks cadangan.
            $text = $dosen->keahlians()->pluck('name')->merge($dosen->skills ?? [])->implode(' ');
            $source = 'keahlian';
        }

        $top = $this->classify($text)->first();

        if (! $top || $top['score'] < (float) config('sifak_flow.m5.rumpun_min_score', 10)) {
            return null;
        }

        $old = $dosen->only(['rumpun_ilmu_id', 'rumpun_score']);
        $dosen->update([
            'rumpun_ilmu_id' => $top['rumpun_ilmu_id'],
            'rumpun_score' => $top['score'],
            'rumpun_determined_at' => now(),
        ]);

        DosenProfil::updateOrCreate(
            ['tenant_id' => $dosen->tenant_id, 'dosen_id' => $dosen->id],
            ['expertise_focus' => $top['name']]
        );

        $this->audit->record('DOSEN_RUMPUN_DETERMINED', 'M5', $dosen, $old, $top + ['source' => $source]);

        return $top;
    }

    /**
     * Tetapkan rumpun ilmu judul TA mahasiswa (Gambar 4.16).
     */
    public function determineForTugasAkhir(TugasAkhir $ta): ?array
    {
        $text = implode(' ', array_filter([$ta->judul, $ta->judul_en, $ta->topik, implode(' ', $ta->keywords ?? [])]));
        $candidates = $this->classify($text)->take(3)->values();
        $top = $candidates->first();

        $ta->update([
            'rumpun_ilmu_id' => $top && $top['score'] > 0 ? $top['rumpun_ilmu_id'] : null,
            'rumpun_score' => $top['score'] ?? null,
            'rumpun_candidates' => $candidates->all(),
        ]);

        $this->audit->record('TA_RUMPUN_DETERMINED', 'M7', $ta, [], ['candidates' => $candidates->all()]);

        return $top;
    }

    /**
     * Kecocokan rumpun dosen terhadap rumpun target (0..1): rumpun sama = 1, selain itu kemiripan teks.
     */
    public function affinity(Dosen $dosen, ?int $rumpunIlmuId, ?string $targetText = null): float
    {
        if ($rumpunIlmuId && $dosen->rumpun_ilmu_id === $rumpunIlmuId) {
            return 1.0;
        }

        if (blank($targetText)) {
            return 0.0;
        }

        $dosenText = trim($this->publicationText($dosen) . ' ' . $dosen->rumpunIlmu?->name . ' ' . $dosen->keahlians()->pluck('name')->implode(' '));

        return min(1.0, $this->model()->similarity($dosenText, $targetText) / 0.45);
    }

    public function flush(): void
    {
        $this->documents = [];
        $this->models = [];
    }

    public function publicationText(Dosen $dosen): string
    {
        return $dosen->publikasis()
            ->get()
            ->map(fn ($publikasi) => implode(' ', array_filter([$publikasi->title, $publikasi->field, implode(' ', $publikasi->keywords ?? [])])))
            ->merge(collect($dosen->publications ?? [])->map(fn ($title) => (string) $title))
            ->implode(' ');
    }

    private function documents(): Collection
    {
        $key = app(TenantContext::class)->id() ?? 'central';

        if (isset($this->documents[$key])) {
            return $this->documents[$key];
        }

        $keahlians = Keahlian::query()->where('status', 'active')->get(['name', 'rumpun_ilmu_id']);
        $courses = MataKuliah::query()->where('status', 'active')->get(['name', 'rumpun_ilmu_id']);

        return $this->documents[$key] = RumpunIlmu::query()
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', 'active'))
            ->get()
            ->map(fn (RumpunIlmu $rumpun) => [
                'id' => $rumpun->id,
                'name' => $rumpun->name,
                'doc' => implode(' ', [
                    $rumpun->name,
                    $rumpun->name,
                    $rumpun->description,
                    $keahlians->where('rumpun_ilmu_id', $rumpun->id)->pluck('name')->implode(' '),
                    $courses->where('rumpun_ilmu_id', $rumpun->id)->pluck('name')->implode(' '),
                ]),
            ])
            ->values();
    }

    private function model(): TextSimilarity
    {
        $key = app(TenantContext::class)->id() ?? 'central';

        return $this->models[$key] ??= (new TextSimilarity())->fit($this->documents()->pluck('doc'));
    }
}
