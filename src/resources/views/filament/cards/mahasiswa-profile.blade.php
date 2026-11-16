@php
    $record = $getRecord();
    $scores = ['Skor akademik' => (float) $record->academic_score, 'Skor kompetensi (CPL)' => (float) $record->competency_score];
@endphp
<div class="w-full space-y-4 p-1">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $record->mahasiswa?->name }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $record->mahasiswa?->nim }} · dihitung {{ $record->last_recalculated_at?->translatedFormat('d M Y H:i') ?? '-' }}</p>
        </div>
        <x-filament::badge>{{ str($record->profile_status)->headline() }}</x-filament::badge>
    </div>
    <div class="grid grid-cols-2 gap-3">
        @foreach ($scores as $label => $value)
            <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="text-2xl font-bold text-gray-950 dark:text-white">{{ number_format($value, 1) }}</p>
                <div class="mt-2 h-1.5 rounded-full bg-gray-200 dark:bg-white/10">
                    <div class="h-1.5 rounded-full bg-primary-500" style="width: {{ max(0, min(100, $value)) }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>
