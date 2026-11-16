@php
    $record = $getRecord();
    [$label, $color, $icon] = match ($record->status) {
        'approved' => ['Disetujui', 'success', 'heroicon-o-check-badge'],
        'submitted', 'under_review' => ['Menunggu review dosen', 'warning', 'heroicon-o-clock'],
        'revision_required' => ['Perlu revisi', 'danger', 'heroicon-o-arrow-path'],
        default => ['Draft', 'gray', 'heroicon-o-pencil'],
    };
@endphp
<div class="flex w-full items-center gap-4 p-1">
    <div @class([
        'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl',
        'bg-success-50 text-success-600 dark:bg-success-500/10' => $color === 'success',
        'bg-warning-50 text-warning-600 dark:bg-warning-500/10' => $color === 'warning',
        'bg-danger-50 text-danger-600 dark:bg-danger-500/10' => $color === 'danger',
        'bg-gray-100 text-gray-500 dark:bg-white/5' => $color === 'gray',
    ])>
        <x-filament::icon :icon="$icon" class="h-6 w-6" />
    </div>
    <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $record->section?->name ?? 'Bagian TA' }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Versi {{ $record->currentVersion?->version_number ?? '—' }}
            @if ($record->approved_at) · disetujui {{ $record->approved_at->translatedFormat('d M Y') }} @endif
        </p>
    </div>
    <x-filament::badge :color="$color">{{ $label }}</x-filament::badge>
</div>
