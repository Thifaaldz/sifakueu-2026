<?php

namespace App\Filament\Platform\Resources\PlatformUserResource\Pages;

use App\Filament\Platform\Resources\PlatformUserResource;
use App\Models\PlatformUser;
use App\Support\Tenancy\PlatformUserDirectory;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePlatformUser extends CreateRecord
{
    protected static string $resource = PlatformUserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $uid = PlatformUserDirectory::create(PlatformUserResource::tenantFromState($data['tenant_id'] ?? null), $data);

        return PlatformUser::query()->findOrFail($uid);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
