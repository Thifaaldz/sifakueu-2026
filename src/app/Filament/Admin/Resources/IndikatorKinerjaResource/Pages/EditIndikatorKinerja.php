<?php

namespace App\Filament\Admin\Resources\IndikatorKinerjaResource\Pages;

use App\Filament\Admin\Resources\IndikatorKinerjaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditIndikatorKinerja extends EditRecord
{
    protected static string $resource = IndikatorKinerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
