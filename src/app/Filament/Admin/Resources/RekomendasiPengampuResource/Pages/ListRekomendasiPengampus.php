<?php

namespace App\Filament\Admin\Resources\RekomendasiPengampuResource\Pages;

use App\Filament\Admin\Resources\RekomendasiPengampuResource;
use App\Models\MataKuliah;
use App\Services\Sifak\DosenRecommendationService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListRekomendasiPengampus extends ListRecords
{
    protected static string $resource = RekomendasiPengampuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Sistem menyusun ulang rekomendasi dari rumpun ilmu dan ketersediaan dosen (tanpa penetapan).
            Actions\Action::make('refreshRecommendations')
                ->label('Perbarui Rekomendasi')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn () => auth()->user()?->can('view_dosen_matching') || auth()->user()?->can('review_dosen_recommendation'))
                ->action(function () {
                    $service = app(DosenRecommendationService::class);
                    $count = 0;

                    MataKuliah::query()->get()->each(function (MataKuliah $mataKuliah) use ($service, &$count) {
                        $service->refreshForCourse($mataKuliah);
                        $count++;
                    });

                    Notification::make()->title("Rekomendasi diperbarui untuk {$count} mata kuliah")->success()->send();
                }),
        ];
    }
}
