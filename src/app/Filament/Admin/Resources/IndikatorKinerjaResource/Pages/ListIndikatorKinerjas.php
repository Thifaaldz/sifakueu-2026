<?php

namespace App\Filament\Admin\Resources\IndikatorKinerjaResource\Pages;

use App\Filament\Admin\Resources\IndikatorKinerjaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListIndikatorKinerjas extends ListRecords
{
    protected static string $resource = IndikatorKinerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
