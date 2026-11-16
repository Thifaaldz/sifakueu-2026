@php
    $record = $getRecord();
    $steps = ['Diajukan', 'Verifikasi', 'Persetujuan', 'Terbit'];
    $current = match ($record->status) {
        'DRAFT', 'REVISION_REQUIRED' => 0,
        'SUBMITTED', 'UNDER_VERIFICATION' => 1,
        'VERIFIED', 'WAITING_APPROVAL' => 2,
        'APPROVED', 'NUMBERED', 'GENERATING', 'GENERATED', 'DISTRIBUTED', 'ARCHIVED' => 3,
        default => 0,
    };
    $failed = in_array($record->status, ['REJECTED', 'CANCELLED'], true);
    $revision = $record->status === 'REVISION_REQUIRED';
@endphp
<div class="w-full space-y-4 p-1">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $record->jenisSurat?->name ?? 'Surat' }}</p>
            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $record->subject ?: '-' }}</p>
        </div>
        <x-filament::badge :color="$failed ? 'danger' : ($revision ? 'warning' : ($current === 3 ? 'success' : 'info'))">
            {{ str($record->status)->replace('_', ' ')->title() }}
        </x-filament::badge>
    </div>
    <ol class="flex items-start gap-2">
        @foreach ($steps as $label)
            <li class="flex flex-1 flex-col gap-1">
                <span @class([
                    'h-1.5 rounded-full',
                    'bg-danger-500' => $failed,
                    'bg-primary-500' => ! $failed && $loop->index <= $current,
                    'bg-gray-200 dark:bg-white/10' => ! $failed && $loop->index > $current,
                ])></span>
                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
    @if (($failed || $revision) && $record->rejection_reason)
        <div class="rounded-lg border border-warning-200 bg-warning-50 p-3 text-xs text-warning-700 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-400">
            <p class="font-semibold">Catatan perbaikan</p>
            <p class="mt-1 whitespace-pre-line">{{ $record->rejection_reason }}</p>
        </div>
    @endif
    <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
        <span>No. pengajuan: {{ $record->request_number ?? '-' }}</span>
        <span>No. surat: <b class="text-gray-700 dark:text-gray-200">{{ $record->number ?? '-' }}</b></span>
    </div>
</div>
