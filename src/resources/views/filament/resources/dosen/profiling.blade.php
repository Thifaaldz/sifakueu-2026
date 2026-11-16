<x-filament-panels::page>
    @php
        $results = $this->getResults();
        $descriptions = [
            'rumpun' => 'Rumpun ilmu yang paling sesuai untuk diajar.',
            'mata_kuliah' => 'Mata kuliah yang paling sesuai untuk diampu.',
            'pembimbing' => 'Bidang yang sesuai untuk membimbing tugas akhir (bobot terbesar: publikasi & keahlian).',
            'penguji' => 'Bidang yang sesuai untuk menguji sidang (bobot terbesar: riwayat mengajar & publikasi).',
        ];
        $componentLabels = [
            'teaching' => 'Mengajar',
            'publication' => 'Publikasi',
            'certification' => 'Sertifikasi',
            'keahlian' => 'Keahlian',
            'education' => 'Pendidikan',
            'industry' => 'Industri',
            'supervision' => 'Bimbingan',
            'examination' => 'Menguji',
        ];
        $generatedAt = $results->flatten()->max('generated_at');
    @endphp

    @if ($results->flatten()->isEmpty())
        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Belum ada hasil profiling untuk dosen ini. Klik <strong>Jalankan ulang profiling</strong>, atau tunggu proses terjadwal harian (04:00).
            </p>
        </x-filament::section>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Dihitung dari riwayat mengajar semester sebelumnya, sertifikasi tervalidasi, publikasi, keahlian, pendidikan, pengalaman industri, serta riwayat membimbing/menguji.
            Terakhir diperbarui {{ $generatedAt?->diffForHumans() }}.
        </p>

        <div class="grid gap-6 xl:grid-cols-2">
            @foreach (\App\Models\DosenProfilingResult::CATEGORIES as $category => $label)
                <x-filament::section>
                    <x-slot name="heading">{{ $label }}</x-slot>
                    <x-slot name="description">{{ $descriptions[$category] }}</x-slot>

                    @forelse ($results[$category]->take(5) as $row)
                        <div @class(['py-3', 'border-t border-gray-100 dark:border-white/5' => ! $loop->first])>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $row->ranking }}. {{ $row->target_name }}</span>
                                <x-filament::badge :color="$row->score >= 70 ? 'success' : ($row->score >= 40 ? 'warning' : 'gray')">
                                    {{ number_format($row->score, 1) }}
                                </x-filament::badge>
                            </div>
                            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div class="h-full rounded-full bg-primary-500" style="width: {{ min(100, (float) $row->score) }}%"></div>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                @foreach ($row->components ?? [] as $component => $score)
                                    @if ($score > 0)
                                        <span>{{ $componentLabels[$component] ?? $component }} {{ number_format($score, 0) }}</span>
                                    @endif
                                @endforeach
                            </div>
                            @if ($loop->first && ! empty($row->evidence))
                                <ul class="mt-2 space-y-0.5 text-xs text-gray-600 dark:text-gray-300">
                                    @foreach ($row->evidence as $reason)
                                        <li>• {{ $reason }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada bukti yang cocok.</p>
                    @endforelse
                </x-filament::section>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
