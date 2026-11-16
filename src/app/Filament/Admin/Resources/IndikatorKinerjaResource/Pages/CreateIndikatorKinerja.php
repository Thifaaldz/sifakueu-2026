<?php

namespace App\Filament\Admin\Resources\IndikatorKinerjaResource\Pages;

use App\Filament\Admin\Resources\IndikatorKinerjaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateIndikatorKinerja extends CreateRecord
{
    protected static string $resource = IndikatorKinerjaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['tenant_id' => app(\App\Support\Tenancy\TenantContext::class)->id()];
    }
}
