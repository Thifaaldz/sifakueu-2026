<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TenantResource\Pages;
use App\Models\Tenant;
use App\Services\Sifak\TenantProvisioningService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = 'Universitas / Tenant';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas Universitas')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nama universitas')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('code')
                        ->label('Kode')
                        ->required()
                        ->maxLength(32),
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->helperText('Huruf kecil, angka, dan tanda hubung. Contoh: ueu. Fakultas & prodi dikelola di dalam tenant.')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Forms\Set $set) => $set('slug', app(TenantProvisioningService::class)->normalizeSlug($state ?? ''))),
                    Forms\Components\Select::make('status')
                        ->required()
                        ->default('active')
                        ->options([
                            'pending' => 'Menunggu verifikasi',
                            'active' => 'Aktif',
                            'inactive' => 'Tidak aktif',
                            'suspended' => 'Ditangguhkan',
                        ]),
                    Forms\Components\TextInput::make('subdomain')
                        ->disabled()
                        ->dehydrated(false)
                        ->formatStateUsing(fn ($record) => $record?->subdomain),
                    Forms\Components\KeyValue::make('settings')
                        ->columnSpanFull(),
                ]),
            Forms\Components\Section::make('Admin Universitas Awal')
                ->columns(2)
                ->visible(fn (string $operation) => $operation === 'create')
                ->schema([
                    Forms\Components\TextInput::make('admin_name')
                        ->label('Nama admin')
                        ->required(),
                    Forms\Components\TextInput::make('admin_email')
                        ->label('Email admin')
                        ->email()
                        ->required(),
                    Forms\Components\TextInput::make('admin_password')
                        ->label('Password awal')
                        ->password()
                        ->revealable()
                        ->default('password')
                        ->required(),
                ]),
            // Gambar 4.18: konfigurasi awal tenant (fakultas, prodi, kurikulum, ambang).
            Forms\Components\Section::make('Konfigurasi Awal')
                ->description('Fakultas, program studi, dan kurikulum awal. Ambang alert M3 bawaan dibuat otomatis dan dapat diubah admin tenant.')
                ->columns(2)
                ->visible(fn (string $operation) => $operation === 'create')
                ->schema([
                    Forms\Components\TextInput::make('fakultas_code')
                        ->label('Kode fakultas')
                        ->maxLength(32),
                    Forms\Components\TextInput::make('fakultas_name')
                        ->label('Nama fakultas')
                        ->maxLength(255),
                    Forms\Components\TextInput::make('kurikulum_year')
                        ->label('Tahun kurikulum')
                        ->numeric()
                        ->default(now()->year),
                    Forms\Components\TextInput::make('kurikulum_total_sks')
                        ->label('Total SKS kurikulum')
                        ->numeric()
                        ->default(144),
                    Forms\Components\Repeater::make('program_studis')
                        ->label('Program studi')
                        ->columnSpanFull()
                        ->columns(3)
                        ->defaultItems(0)
                        ->schema([
                            Forms\Components\TextInput::make('code')->label('Kode')->required()->maxLength(16),
                            Forms\Components\TextInput::make('name')->label('Nama')->required(),
                            Forms\Components\Select::make('degree')->label('Jenjang')->options(['D3' => 'D3', 'S1' => 'S1', 'S2' => 'S2', 'S3' => 'S3'])->default('S1'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Universitas')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('code')->label('Kode')->badge()->searchable(),
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\TextColumn::make('subdomain')->copyable()->searchable(),
                Tables\Columns\TextColumn::make('database_name')->label('Database')->copyable()->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending' => 'warning',
                        'suspended' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('provisioned_at')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Menunggu verifikasi',
                        'active' => 'Aktif',
                        'inactive' => 'Tidak aktif',
                        'suspended' => 'Ditangguhkan',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('approveRegistration')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Tenant $record) => $record->status === 'pending')
                    ->modalHeading(fn (Tenant $record) => 'Setujui pendaftaran ' . $record->name)
                    ->modalDescription(fn (Tenant $record) => collect($record->settings['registration'] ?? [])
                        ->only(['contact_position', 'contact_phone', 'notes'])
                        ->filter()
                        ->implode(' · '))
                    ->fillForm(fn (Tenant $record) => [
                        'name' => $record->settings['registration']['contact_name'] ?? null,
                        'email' => $record->settings['registration']['contact_email'] ?? null,
                        'password' => \Illuminate\Support\Str::password(12, symbols: false),
                    ])
                    ->form([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama admin')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Email admin')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password')
                            ->label('Password awal')
                            ->helperText('Sampaikan ke penanggung jawab universitas.')
                            ->password()
                            ->revealable()
                            ->required(),
                    ])
                    ->action(function (Tenant $record, array $data) {
                        $service = app(TenantProvisioningService::class);
                        $service->provisionDatabase($record);
                        $service->createTenantAdmin($record, $data);

                        $record->update([
                            'status' => 'active',
                            'created_by' => auth()->id(),
                            'provisioned_at' => now(),
                        ]);

                        \App\Models\TenantAuditLog::create([
                            'tenant_id' => $record->id,
                            'actor_id' => auth()->id(),
                            'action' => 'tenant.registration_approved',
                            'description' => 'Pendaftaran universitas ' . $record->name . ' disetujui dan diprovisioning.',
                            'properties' => ['admin_email' => $data['email'], 'subdomain' => $record->subdomain],
                        ]);

                        Notification::make()
                            ->title('Universitas aktif')
                            ->body($record->subdomain . ' · login: ' . $data['email'])
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('rejectRegistration')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Tenant $record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalDescription('Data pendaftaran dihapus sehingga kode dan subdomain bisa dipakai lagi.')
                    ->action(function (Tenant $record) {
                        \App\Models\TenantAuditLog::create([
                            'actor_id' => auth()->id(),
                            'action' => 'tenant.registration_rejected',
                            'description' => 'Pendaftaran universitas ' . $record->name . ' ditolak.',
                            'properties' => ['code' => $record->code, 'slug' => $record->slug] + ($record->settings['registration'] ?? []),
                        ]);

                        $record->delete();
                    }),
                Tables\Actions\Action::make('openLocal')
                    ->label('Buka lokal')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->visible(fn (Tenant $record) => $record->status !== 'pending')
                    ->url(fn (Tenant $record) => 'https://' . $record->subdomain . '/admin')
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('createAdmin')
                    ->visible(fn (Tenant $record) => $record->status !== 'pending')
                    ->label('Buat admin')
                    ->icon('heroicon-o-user-plus')
                    ->color('info')
                    ->form([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama admin')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Email admin')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password')
                            ->label('Password awal')
                            ->password()
                            ->revealable()
                            ->default('password')
                            ->required(),
                    ])
                    ->action(function (Tenant $record, array $data) {
                        app(TenantProvisioningService::class)->provisionDatabase($record);
                        app(TenantProvisioningService::class)->createTenantAdmin($record, $data);

                        Notification::make()
                            ->title('Admin universitas siap dipakai')
                            ->body('Login: ' . $data['email'])
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('provisionDatabase')
                    ->visible(fn (Tenant $record) => $record->status !== 'pending')
                    ->label('Provision DB')
                    ->icon('heroicon-o-circle-stack')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Tenant $record) {
                        app(TenantProvisioningService::class)->provisionDatabase($record);

                        Notification::make()
                            ->title('Database tenant siap')
                            ->body($record->database_name)
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('activate')
                    ->label('Aktifkan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Tenant $record) => ! in_array($record->status, ['active', 'pending'], true))
                    ->action(fn (Tenant $record) => $record->update(['status' => 'active'])),
                Tables\Actions\Action::make('suspend')
                    ->label('Nonaktifkan')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (Tenant $record) => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(fn (Tenant $record) => $record->update(['status' => 'suspended'])),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
