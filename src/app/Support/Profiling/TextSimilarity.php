<?php

namespace App\Support\Profiling;

use Illuminate\Support\Str;

/**
 * TF-IDF + cosine similarity untuk teks pendek (judul publikasi, nama MK, sertifikasi, bidang).
 *
 * Perbaikan dari prototipe Streamlit profiling-dosen-2025:
 * - istilah Indonesia/Inggris dinormalisasi ke konsep yang sama (config sifak_m5.profiling.concepts);
 * - stopword ID/EN dibuang sehingga "dan", "sistem", "is" tidak mengangkat skor;
 * - IDF dihitung sekali dari seluruh dokumen target, bukan per pasangan dua dokumen.
 */
class TextSimilarity
{
    /** @var array<string, float> */
    private array $idf = [];

    private float $defaultIdf = 1.0;

    /** @var array<string, string> frasa => token konsep, urut dari frasa terpanjang */
    private array $phrases;

    /** @var array<string, string> */
    private array $parents;

    /** @var array<string, true> */
    private array $stopwords;

    /** @var array<string, array<string, float>> */
    private array $vectorCache = [];

    public function __construct()
    {
        $this->phrases = [];
        foreach (config('sifak_m5.profiling.concepts', []) as $concept => $terms) {
            foreach ($terms as $term) {
                $this->phrases[Str::lower($term)] = 'c_' . $concept;
            }
        }
        uksort($this->phrases, fn ($a, $b) => strlen($b) <=> strlen($a));

        $this->parents = collect(config('sifak_m5.profiling.concept_parents', []))
            ->mapWithKeys(fn ($parent, $child) => ['c_' . $child => 'c_' . $parent])
            ->all();
        $this->stopwords = array_fill_keys(config('sifak_m5.profiling.stopwords', []), true);
    }

    /**
     * @return list<string>
     */
    public function tokenize(?string $text): array
    {
        $text = ' ' . preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii((string) $text))) . ' ';
        $tokens = [];

        foreach ($this->phrases as $phrase => $concept) {
            // Lookaround agar frasa yang berurutan ("basis data basis data") terhitung semua.
            $pattern = '/(?<= )' . preg_quote(preg_replace('/[^a-z0-9]+/', ' ', $phrase), '/') . '(?= )/';
            $text = preg_replace($pattern, ' ', $text, -1, $count);

            if ($count > 0) {
                array_push($tokens, ...array_fill(0, $count, $concept));

                if (isset($this->parents[$concept])) {
                    array_push($tokens, ...array_fill(0, $count, $this->parents[$concept]));
                }
            }
        }

        foreach (preg_split('/\s+/', trim($text)) as $word) {
            if (strlen($word) >= 3 && ! isset($this->stopwords[$word]) && ! ctype_digit($word)) {
                $tokens[] = $word;
            }
        }

        return $tokens;
    }

    /**
     * Hitung IDF dari kumpulan dokumen target (rumpun, MK, bidang).
     *
     * @param  iterable<string>  $documents
     */
    public function fit(iterable $documents): static
    {
        $df = [];
        $count = 0;

        foreach ($documents as $document) {
            $count++;
            foreach (array_unique($this->tokenize($document)) as $token) {
                $df[$token] = ($df[$token] ?? 0) + 1;
            }
        }

        // Smooth IDF seperti scikit-learn: ln((1 + n) / (1 + df)) + 1.
        $this->idf = array_map(fn ($freq) => log((1 + $count) / (1 + $freq)) + 1, $df);
        $this->defaultIdf = log(1 + $count) + 1;
        $this->vectorCache = [];

        return $this;
    }

    /**
     * @return array<string, float> vektor TF-IDF ternormalisasi L2
     */
    public function vector(?string $text): array
    {
        $key = (string) $text;

        if (isset($this->vectorCache[$key])) {
            return $this->vectorCache[$key];
        }

        $vector = [];
        foreach (array_count_values($this->tokenize($text)) as $token => $tf) {
            $vector[$token] = $tf * ($this->idf[$token] ?? $this->defaultIdf);
        }

        $norm = sqrt(array_sum(array_map(fn ($value) => $value * $value, $vector)));

        if ($norm > 0) {
            foreach ($vector as $token => $value) {
                $vector[$token] = $value / $norm;
            }
        }

        return $this->vectorCache[$key] = $vector;
    }

    public function similarity(?string $a, ?string $b): float
    {
        $va = $this->vector($a);
        $vb = $this->vector($b);

        if (count($va) > count($vb)) {
            [$va, $vb] = [$vb, $va];
        }

        $dot = 0.0;
        foreach ($va as $token => $value) {
            $dot += $value * ($vb[$token] ?? 0);
        }

        return $dot;
    }

    /**
     * Kemiripan yang dipetakan ke 0..1: di bawah floor = 0, di atas full_match = 1.
     */
    public function strength(?string $a, ?string $b): float
    {
        $similarity = $this->similarity($a, $b);
        $floor = (float) config('sifak_m5.profiling.similarity_floor', 0.08);
        $full = (float) config('sifak_m5.profiling.similarity_full_match', 0.45);

        if ($similarity < $floor) {
            return 0.0;
        }

        return min(1.0, $similarity / $full);
    }
}
