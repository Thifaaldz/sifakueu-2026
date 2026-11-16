<?php

namespace App\Filament\Admin\Resources\JadwalKuliahResource\Pages;

use App\Filament\Admin\Resources\JadwalKuliahResource;
use App\Models\Semester;
use App\Services\Sifak\ScheduleGeneratorService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class ListJadwalKuliahs extends ListRecords
{
    protected static string $resource = JadwalKuliahResource::class;

    protected function getHeaderActions(): array
    {
        $semesterField = fn () => Forms\Components\Select::make('semester_id')
            ->label('Semester')
            ->options(Semester::query()->orderByDesc('starts_on')->pluck('name', 'id'))
            ->default(Semester::query()->where('status', 'active')->latest('starts_on')->value('id'))
            ->required();

        return [
            // Fitur pendukung di luar alur proposal Revisi 61: sistem menyusun jadwal dan mengalokasikan ruang (aturan kendala).
            Actions\Action::make('generateSchedule')
                ->label('Susun Jadwal Otomatis')
                ->icon('heroicon-o-sparkles')
                ->visible(fn () => auth()->user()?->can('create_jadwal_kuliah') || auth()->user()?->can('manage_jadwal_kuliah') || auth()->user()?->hasAnyRole(['admin_universitas', 'admin_fakultas', 'admin_prodi', 'kaprodi', 'dekan', 'wd']))
                ->form([$semesterField()])
                ->action(function (array $data) {
                    $summary = app(ScheduleGeneratorService::class)->generate(Semester::query()->findOrFail($data['semester_id']));

                    Notification::make()
                        ->title('Draf jadwal disusun')
                        ->body("{$summary['created']} kelas dijadwalkan: {$summary['clear']} bebas bentrok, {$summary['conflict']} masih bentrok (sesuaikan manual)."
                            . ($summary['skipped'] !== [] ? "\nDilewati: " . implode(', ', array_slice($summary['skipped'], 0, 10)) : ''))
                        ->color($summary['conflict'] > 0 ? 'warning' : 'success')
                        ->persistent()
                        ->send();
                }),
            Actions\Action::make('finalizeSemester')
                ->label('Tetapkan Jadwal')
                ->icon('heroicon-o-lock-closed')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn () => auth()->user()?->can('finalize_jadwal_kuliah') || auth()->user()?->can('manage_jadwal_kuliah') || auth()->user()?->hasAnyRole(['admin_universitas', 'admin_fakultas', 'admin_prodi', 'kaprodi', 'dekan', 'wd']))
                ->form([$semesterField()])
                ->action(function (array $data) {
                    try {
                        $count = app(ScheduleGeneratorService::class)->finalizeSemester(Semester::query()->findOrFail($data['semester_id']));
                        Notification::make()->title("{$count} jadwal ditetapkan")->body('Notifikasi dikirim ke dosen dan mahasiswa.')->success()->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Jadwal belum dapat ditetapkan')->body(implode("\n", Arr::flatten($exception->errors())))->danger()->persistent()->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
