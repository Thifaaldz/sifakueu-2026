<?php

namespace App\Filament\Admin\Resources\DosenPublikasiResource\Pages;

use App\Filament\Admin\Resources\DosenPublikasiResource;
use App\Services\Sifak\DosenPublicationImportService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class ListDosenPublikasis extends ListRecords
{
    protected static string $resource = DosenPublikasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Gambar 4.14: data publikasi dosen diimpor (Google Scholar, SINTA, Scopus) ke profil dosen.
            Actions\Action::make('importPublications')
                ->label('Impor CSV Publikasi')
                ->icon('heroicon-o-arrow-up-tray')
                // Tabel 4.1 (Revisi 57): Admin Fakultas M5 = K (impor CSV data bibliometrik dosen).
                ->visible(fn () => auth()->user()?->can('import_dosen_publication'))
                ->form([
                    Forms\Components\Select::make('source')
                        ->label('Sumber')
                        ->options(['google_scholar' => 'Google Scholar', 'sinta' => 'SINTA', 'scopus' => 'Scopus', 'manual' => 'Manual'])
                        ->required(),
                    Forms\Components\FileUpload::make('file')
                        ->label('Berkas CSV (kolom: nidn/email, judul, tahun, jenis, penerbit, doi, bidang, kata_kunci)')
                        ->storeFiles(false)
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->required(),
                ])
                ->action(function (array $data) {
                    $file = is_array($data['file']) ? Arr::first($data['file']) : $data['file'];

                    try {
                        $result = app(DosenPublicationImportService::class)->importCsv((string) file_get_contents($file->getRealPath()), $data['source']);

                        Notification::make()
                            ->title("{$result['imported']} publikasi diimpor untuk {$result['dosen']} dosen")
                            ->body('Rumpun ilmu dosen ditetapkan ulang (TF-IDF + cosine).' . ($result['errors'] !== [] ? "\n" . implode("\n", $result['errors']) : ''))
                            ->success()
                            ->persistent()
                            ->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Impor gagal')->body(implode("\n", Arr::flatten($exception->errors())))->danger()->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
