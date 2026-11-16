@php
    $record = $getRecord();
    $progress = (int) ($record->progress_percent ?? 0);
    $supervision = match ($record->supervision_status) {
        'pending' => ['Menunggu acc ' . ($record->proposedPembimbing?->name ?? 'dosen'), 'warning'],
        'rejected' => ['Pembimbing menolak — pilih ulang', 'danger'],
        'approved' => ['Pembimbing disetujui', 'success'],
        default => ['Belum memilih pembimbing', 'gray'],
    };
@endphp
<div class="w-full space-y-4 p-1">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs text-gray-500 dark:text-gray-400">Judul Tugas Akhir</p>
            <p class="mt-1 text-sm font-semibold leading-snug text-gray-950 dark:text-white">{{ $record->judul ?: 'Judul belum diisi' }}</p>
        </div>
        <x-filament::badge>{{ str($record->status)->headline() }}</x-filament::badge>
    </div>
    <div class="flex flex-wrap gap-2">
        <x-filament::badge color="info" icon="heroicon-o-academic-cap">{{ $record->rumpunIlmu?->name ?? 'Rumpun belum teridentifikasi' }}</x-filament::badge>
        <x-filament::badge :color="$supervision[1]" icon="heroicon-o-user">{{ $supervision[0] }}</x-filament::badge>
    </div>
    <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
        <div class="flex justify-between text-xs text-gray-600 dark:text-gray-300">
            <span>Pembimbing: <b>{{ $record->pembimbing1?->name ?? '-' }}</b></span>
            <span>{{ $progress }}%</span>
        </div>
        <div class="mt-2 h-2 rounded-full bg-gray-200 dark:bg-white/10">
            <div class="h-2 rounded-full bg-primary-500" style="width: {{ max(0, min(100, $progress)) }}%"></div>
        </div>
    </div>
</div>
