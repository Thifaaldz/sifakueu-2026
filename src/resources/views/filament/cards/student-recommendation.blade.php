@php
    $record = $getRecord();
    $payload = $record->payload ?? [];
    $isCareer = $record->recommendation_type === 'CAREER';
    $name = $payload['profile_name'] ?? $payload['career_area'] ?? '-';
    $score = min(100, max(0, (float) $record->score));
    $gaps = collect($payload['cpl_gaps'] ?? [])->take(4);
@endphp
<div class="w-full space-y-3 p-1">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-bold text-primary-700 dark:bg-primary-500/10 dark:text-primary-400">#{{ $record->rank_order }}</span>
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $isCareer ? 'Arah Karier' : 'Profil Lulusan' }}</p>
                <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $name }}</p>
            </div>
        </div>
        <x-filament::badge :color="$record->status === 'chosen' ? 'success' : 'gray'">
            {{ $record->status === 'chosen' ? 'Dipilih' : 'Rekomendasi' }}
        </x-filament::badge>
    </div>

    <div>
        <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
            <span>Kecocokan</span><span class="font-semibold text-gray-700 dark:text-gray-200">{{ number_format($score, 1) }}</span>
        </div>
        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
            <div class="h-full rounded-full bg-primary-500" style="width: {{ $score }}%"></div>
        </div>
    </div>

    <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Gap CPL yang perlu ditingkatkan</p>
        <div class="mt-1 flex flex-wrap gap-1.5">
            @forelse ($gaps as $gap)
                <x-filament::badge color="warning">{{ $gap['cpl'] }} −{{ $gap['gap'] }}</x-filament::badge>
            @empty
                <span class="text-xs text-success-600 dark:text-success-400">Semua CPL sudah memenuhi target</span>
            @endforelse
        </div>
    </div>

    @if ($record->reason_summary)
        <p class="text-xs text-gray-600 dark:text-gray-300">{{ $record->reason_summary }}</p>
    @endif
</div>
