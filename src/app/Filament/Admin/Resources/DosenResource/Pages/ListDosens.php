<?php

namespace App\Filament\Admin\Resources\DosenResource\Pages;

use App\Filament\Admin\Resources\DosenResource;
use App\Models\Dosen;
use App\Services\Sifak\DosenProfilingService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListDosens extends ListRecords
{
    protected static string $resource = DosenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('runProfiling')
                ->label('Jalankan profiling semua dosen')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->visible(fn () => ProfilingDosen::canRun())
                ->requiresConfirmation()
                ->modalDescription('Riwayat mengajar disinkronkan dari jadwal final semester sebelumnya, lalu rumpun ilmu, mata kuliah, dan bidang pembimbing/penguji dihitung ulang untuk semua dosen aktif.')
                ->action(function (DosenProfilingService $profiling) {
                    $semester = ProfilingDosen::activeSemester();
                    $synced = $profiling->syncTeachingHistory($semester);
                    $count = 0;

                    Dosen::query()->where('status', 'active')->each(function (Dosen $dosen) use ($profiling, $semester, &$count) {
                        $profiling->profile($dosen, $semester);
                        $count++;
                    });

                    Notification::make()
                        ->title('Profiling selesai')
                        ->body("{$count} dosen diprofiling, {$synced} riwayat mengajar disinkronkan.")
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
