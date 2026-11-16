@php
    $record = $getRecord();
    // Proposal Revisi 57 (Gambar 4.10).
    $steps = ['draft' => 'Draft', 'approval' => 'Approval penguji', 'kesediaan' => 'Kesediaan penguji', 'scheduled' => 'Terjadwal', 'completed' => 'Selesai'];
    $order = array_keys($steps);
    $current = match ($record->status) {
        'rejected', 'revision_required', 'draft' => 0,
        'awaiting_examiner_approval' => 1,
        'awaiting_examiner_confirmation', 'examiner_declined', 'examiner_change_required', 'verified' => 2,
        'scheduled', 'revision' => 3,
        'completed' => 4,
        default => 0,
    };
    $rejected = in_array($record->status, ['rejected', 'revision_required'], true);
    $schedule = $record->activeSchedule;
@endphp
<div class="w-full space-y-4 p-1">
    <div class="flex items-start justify-between gap-3">
        <div>
            <x-filament::badge color="primary">{{ $record->type?->code ?? '-' }}</x-filament::badge>
            <p class="mt-1 text-sm font-semibold text-gray-950 dark:text-white">{{ $record->registration_number ?? 'Belum bernomor' }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Diajukan {{ $record->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</p>
        </div>
        <x-filament::badge :color="$rejected ? 'danger' : ($current >= 3 ? 'success' : 'warning')">
            {{ $rejected ? 'Ditolak' : (\App\Models\SidangRegistration::STATUS_LABELS[$record->status] ?? $steps[$order[$current]]) }}
        </x-filament::badge>
    </div>

    <ol class="flex items-start gap-2">
        @foreach ($steps as $label)
            <li class="flex flex-1 flex-col gap-1">
                <span @class([
                    'h-1.5 rounded-full',
                    'bg-danger-500' => $rejected && $loop->index === 0,
                    'bg-primary-500' => ! $rejected && $loop->index <= $current,
                    'bg-gray-200 dark:bg-white/10' => ($rejected && $loop->index > 0) || (! $rejected && $loop->index > $current),
                ])></span>
                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    @if ($rejected && $record->rejection_reason)
        <div class="rounded-lg border border-danger-200 bg-danger-50 p-3 text-xs text-danger-700 dark:border-danger-500/30 dark:bg-danger-500/10 dark:text-danger-400">
            <p class="font-semibold">Alasan penolakan</p>
            <p class="mt-1 whitespace-pre-line">{{ $record->rejection_reason }}</p>
        </div>
    @endif

    @if ($record->examiner_note && in_array($record->status, ['examiner_declined', 'examiner_change_required'], true))
        <div class="rounded-lg border border-warning-200 bg-warning-50 p-3 text-xs text-warning-700 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-400">
            <p class="font-semibold">Catatan penetapan penguji</p>
            <p class="mt-1 whitespace-pre-line">{{ $record->examiner_note }}</p>
        </div>
    @endif

    @if ($schedule)
        <div class="flex items-center gap-2 rounded-lg bg-gray-50 p-3 text-xs text-gray-700 dark:bg-white/5 dark:text-gray-300">
            <x-filament::icon icon="heroicon-o-calendar-days" class="h-4 w-4" />
            <span>{{ $schedule->tanggal?->translatedFormat('l, d M Y') }} · {{ substr((string) $schedule->jam_mulai, 0, 5) }}–{{ substr((string) $schedule->jam_selesai, 0, 5) }} · {{ $schedule->ruangan?->name ?? ($schedule->meeting_url ? 'Daring' : '-') }}</span>
        </div>
    @endif
</div>
