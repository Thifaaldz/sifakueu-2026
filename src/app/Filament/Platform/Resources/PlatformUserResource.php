<?php

namespace App\Filament\Platform\Resources;

use App\Filament\Platform\Resources\PlatformUserResource\Pages;
use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Support\Access\RoleFeatureRegistry;
use App\Support\Tenancy\PlatformUserDirectory;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Semua user terdaftar (platform + seluruh fakultas) untuk Super Admin.
 */
class PlatformUserResource extends Resource
{
    protected static ?string $model = PlatformUser::class;

    protected static ?string $slug = 'users';

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = 'Semua Pengguna';

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'Semua Pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) PlatformUser::query()->count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Akun')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('tenant_id')
                        ->label('Fakultas / Tenant')
                        ->options(fn () => PlatformUserDirectory::tenants()->pluck('name', 'id')->all())
                        ->placeholder('Platform (akun pusat)')
                        ->helperText('User disimpan di database fakultas yang dipilih. Kosongkan untuk akun platform.')
                        ->live()
                        ->afterStateUpdated(fn (Forms\Set $set) => $set('roles', []))
                        ->disabledOn('edit')
                        ->dehydrated()
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('name')
                        ->label('Nama')
                        ->required()
                        ->minLength(2)
                        ->maxLength(255),
                    Forms\Components\TextInput::make('email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->prefixIcon('heroicon-m-envelope')
                        ->rule(fn (Get $get, ?PlatformUser $record) => function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
                            $tenant = self::tenantFromState($get('tenant_id'));

                            if (PlatformUserDirectory::emailTaken($tenant, (string) $value, $record?->user_id)) {
                                $fail('Email sudah dipakai di ' . ($tenant?->name ?? 'Platform') . '.');
                            }
                        }),
                    Forms\Components\TextInput::make('phone')
                        ->label('Telepon')
                        ->tel()
                        ->maxLength(255),
                    Forms\Components\Select::make('status')
                        ->options(['active' => 'Aktif', 'inactive' => 'Nonaktif'])
                        ->default('active')
                        ->required(),
                    Forms\Components\TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->confirmed()
                        ->minLength(8)
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrated(fn ($state) => filled($state))
                        ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak diganti.' : null),
                    Forms\Components\TextInput::make('password_confirmation')
                        ->label('Konfirmasi password')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrated(false),
                ]),
            Forms\Components\Section::make('Role')
                ->schema([
                    Forms\Components\CheckboxList::make('roles')
                        ->hiddenLabel()
                        ->options(fn (Get $get) => collect(PlatformUserDirectory::roleOptions(self::tenantFromState($get('tenant_id'))))
                            ->map(fn (string $role) => RoleFeatureRegistry::roleLabels([$role])[0])
                            ->all())
                        ->columns(3)
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->description(fn (PlatformUser $record) => $record->email)
                    ->sortable()
                    ->searchable(['name', 'email']),
                Tables\Columns\TextColumn::make('tenant_name')
                    ->label('Fakultas / Tenant')
                    ->badge()
                    ->color(fn (PlatformUser $record) => $record->tenant_id ? 'info' : 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('roles')
                    ->label('Role')
                    ->badge()
                    ->separator(',')
                    ->formatStateUsing(fn (string $state) => RoleFeatureRegistry::roleLabels([$state])[0])
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state) => $state === 'active' ? 'success' : 'danger')
                    ->formatStateUsing(fn (?string $state) => $state === 'active' ? 'Aktif' : 'Nonaktif')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->date()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('tenant')
                    ->label('Fakultas / Tenant')
                    ->options(fn () => [PlatformUserDirectory::PLATFORM_KEY => 'Platform']
                        + PlatformUserDirectory::tenants()->pluck('name', 'slug')->all())
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        null, '' => $query,
                        PlatformUserDirectory::PLATFORM_KEY => $query->whereNull('tenant_slug'),
                        default => $query->where('tenant_slug', $data['value']),
                    }),
                Tables\Filters\SelectFilter::make('role')
                    ->label('Role')
                    ->options(fn () => collect(\App\Support\Access\AccessControl::ROLES)
                        ->mapWithKeys(fn (string $role) => [$role => RoleFeatureRegistry::roleLabels([$role])[0]])
                        ->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereRaw('find_in_set(?, roles)', [$data['value']])
                        : $query),
                Tables\Filters\SelectFilter::make('status')
                    ->options(['active' => 'Aktif', 'inactive' => 'Nonaktif']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn (PlatformUser $record) => $record->isCurrentUser())
                    ->using(fn (PlatformUser $record) => PlatformUserDirectory::delete($record)),
            ])
            ->bulkActions([]);
    }

    public static function tenantFromState(mixed $tenantId): ?Tenant
    {
        return filled($tenantId) ? PlatformUserDirectory::tenants()->firstWhere('id', (int) $tenantId) : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlatformUsers::route('/'),
            'create' => Pages\CreatePlatformUser::route('/create'),
            'edit' => Pages\EditPlatformUser::route('/{record}/edit'),
        ];
    }
}
