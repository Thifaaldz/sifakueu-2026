<?php

namespace App\Filament\Platform\Resources\PlatformUserResource\Pages;

use App\Filament\Platform\Resources\PlatformUserResource;
use App\Models\PlatformUser;
use App\Support\Tenancy\PlatformUserDirectory;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @property PlatformUser $record
 */
class EditPlatformUser extends EditRecord
{
    protected static string $resource = PlatformUserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['roles'] = $this->record->roleNames();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var PlatformUser $record */
        PlatformUserDirectory::update($record, $data);

        return PlatformUser::query()->findOrFail($record->getKey());
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->hidden(fn () => $this->record->isCurrentUser())
                ->using(fn (PlatformUser $record) => PlatformUserDirectory::delete($record)),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
