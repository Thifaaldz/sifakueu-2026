@php
    $record = $getRecord();
    $tone = match ($record->risk_status) { 'red' => 'danger', 'yellow' => 'warning', 'green' => 'success', default => 'gray' };
@endphp
<div @class([
    'w-full space-y-3 border-l-4 p-1 pl-4',
    'border-danger-500' => $tone === 'danger',
    'border-warning-500' => $tone === 'warning',
    'border-success-500' => $tone === 'success',
    'border-gray-300' => $tone === 'gray',
])>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $record->title }}</p>
        <x-filament::badge :color="$tone">{{ ['red' => 'Risiko tinggi', 'yellow' => 'Perlu perhatian', 'green' => 'Aman'][$record->risk_status] ?? '-' }}</x-filament::badge>
    </div>
    @if ($record->description)
        <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">{{ str($record->description)->limit(220) }}</p>
    @endif
    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
        <x-filament::badge color="gray">{{ $record->rule?->domain ?? $record->type }}</x-filament::badge>
        <x-filament::badge color="gray">{{ str($record->status)->headline() }}</x-filament::badge>
        <span>{{ $record->created_at?->diffForHumans() }}</span>
    </div>
</div>
