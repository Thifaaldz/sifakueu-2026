<?php

namespace App\Filament\Admin\Resources\KrsResource\Pages;

use App\Filament\Admin\Resources\KrsResource;
use App\Models\Mahasiswa;
use App\Models\Semester;
use App\Services\Sifak\KrsKhsUploadService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class ListKrs extends ListRecords
{
    protected static string $resource = KrsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Gambar 4.13: mahasiswa mengunggah KRS dan KHS hasil unduhan SIAKAD.
            Actions\Action::make('uploadSiakad')
                ->label('Unggah KRS & KHS (SIAKAD)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->form([
                    Forms\Components\Select::make('mahasiswa_id')
                        ->label('Mahasiswa')
                        ->options(fn () => Mahasiswa::query()
                            ->when(auth()->user()?->hasRole('mahasiswa'), fn ($query) => $query->where('user_id', auth()->id()))
                            ->orderBy('nim')
                            ->get()
                            ->mapWithKeys(fn (Mahasiswa $mahasiswa) => [$mahasiswa->id => $mahasiswa->nim . ' — ' . $mahasiswa->name]))
                        ->default(fn () => auth()->user()?->mahasiswa?->id)
                        ->disabled(fn () => auth()->user()?->hasRole('mahasiswa'))
                        ->dehydrated()
                        ->searchable()
                        ->required(),
                    Forms\Components\Select::make('semester_id')
                        ->label('Semester')
                        ->options(fn () => Semester::query()->orderByDesc('starts_on')->pluck('name', 'id'))
                        ->default(fn () => Semester::query()->where('status', 'active')->latest('starts_on')->value('id'))
                        ->required(),
                    Forms\Components\FileUpload::make('krs_file')
                        ->label('Berkas KRS (PDF/CSV/XLSX dari SIAKAD)')
                        ->storeFiles(false)
                        ->maxSize((int) config('sifak_flow.m4.upload_max_kb', 5120))
                        ->required(),
                    Forms\Components\FileUpload::make('khs_file')
                        ->label('Berkas KHS (PDF/CSV/XLSX dari SIAKAD)')
                        ->storeFiles(false)
                        ->maxSize((int) config('sifak_flow.m4.upload_max_kb', 5120)),
                    Forms\Components\Placeholder::make('format')
                        ->label('Format CSV/XLSX')
                        ->content('Kolom: nim, semester, kode_mk, nama_mk, sks, nilai. PDF harus PDF teks asli SIAKAD (bukan hasil pindai).'),
                ])
                ->action(function (array $data) {
                    $mahasiswa = Mahasiswa::query()->findOrFail(auth()->user()?->hasRole('mahasiswa') ? auth()->user()->mahasiswa?->id : $data['mahasiswa_id']);
                    $semester = Semester::query()->findOrFail($data['semester_id']);
                    $krsFile = is_array($data['krs_file']) ? Arr::first($data['krs_file']) : $data['krs_file'];
                    $khsFile = is_array($data['khs_file'] ?? null) ? Arr::first($data['khs_file']) : ($data['khs_file'] ?? null);

                    try {
                        $krs = app(KrsKhsUploadService::class)->upload($mahasiswa, $semester, $krsFile, $khsFile);

                        Notification::make()
                            ->title('KRS dan KHS tersimpan')
                            ->body($krs->details->count() . ' mata kuliah, ' . $krs->total_sks . ' SKS. Monitoring (M3), peminat (M4), dan profiling (M6) diperbarui.')
                            ->success()
                            ->send();
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title('Berkas/data ditolak — perbaiki dan unggah ulang')
                            ->body(implode("\n", Arr::flatten($exception->errors())))
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
