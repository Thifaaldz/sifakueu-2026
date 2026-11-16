<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MahasiswaProfileResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\MahasiswaProfile;
use App\Services\Sifak\StudentProfileService;
use App\Filament\Support\MahasiswaOwnership;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class MahasiswaProfileResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = MahasiswaProfile::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-circle';
    protected static ?string $navigationGroup = 'M6 Profiling Mahasiswa';

    public static function form(Form $form): Form
    {
        return $form->schema([
            MahasiswaOwnership::field(),
            Forms\Components\TextInput::make('academic_score')->numeric()->default(0),
            Forms\Components\TextInput::make('competency_score')->numeric()->default(0),
            Forms\Components\Select::make('profile_status')->options(['draft' => 'Draft', 'calculated' => 'Calculated', 'stale' => 'Stale'])->default('draft'),
            Forms\Components\DateTimePicker::make('last_recalculated_at')->label('Recalculated'),
            Forms\Components\KeyValue::make('summary_payload')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return \App\Filament\Support\CardTable::apply(self::baseTable($table), 'filament.cards.mahasiswa-profile', ['md' => 2]);
    }

    private static function baseTable(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('mahasiswa.nim')->label('NIM')->searchable(),
            Tables\Columns\TextColumn::make('mahasiswa.name')->label('Mahasiswa')->searchable(),
            Tables\Columns\TextColumn::make('academic_score')->label('Academic')->sortable(),
            Tables\Columns\TextColumn::make('competency_score')->label('Competency')->sortable(),
            Tables\Columns\TextColumn::make('profile_status')->badge(),
            Tables\Columns\TextColumn::make('last_recalculated_at')->dateTime()->sortable(),
        ])->actions([
            Tables\Actions\Action::make('recalculate')
                ->label('Recalculate')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn () => auth()->user()?->can('recalculate_student_profile') || auth()->user()?->can('update_mahasiswa::profile'))
                ->action(fn (MahasiswaProfile $record) => app(StudentProfileService::class)->recalculate($record->mahasiswa)),
            // Gambar 4.15: bila SKS ditempuh >= 50% kurikulum, mahasiswa menginput keahlian yang ingin dicapai.
            Tables\Actions\Action::make('targetSkills')
                ->label('Keahlian Target')
                ->icon('heroicon-o-light-bulb')
                ->visible(fn (MahasiswaProfile $record) => $record->mahasiswa?->user_id === auth()->id() || auth()->user()?->can('recalculate_student_profile'))
                ->fillForm(fn (MahasiswaProfile $record) => ['skills' => app(StudentProfileService::class)->targetSkills($record->mahasiswa)])
                ->form(fn (MahasiswaProfile $record) => [
                    Forms\Components\Placeholder::make('eligibility')
                        ->label('Syarat rekomendasi')
                        ->content(app(StudentProfileService::class)->eligibility($record->mahasiswa)['reason']),
                    Forms\Components\TagsInput::make('skills')
                        ->label('Keahlian yang ingin dicapai')
                        ->placeholder('mis. Data Science, UI/UX, Cyber Security')
                        ->disabled(! app(StudentProfileService::class)->eligibility($record->mahasiswa)['eligible'])
                        ->required(),
                ])
                ->action(function (MahasiswaProfile $record, array $data) {
                    try {
                        app(StudentProfileService::class)->setTargetSkills($record->mahasiswa, $data['skills'] ?? []);
                        Notification::make()->title('Rekomendasi profil lulusan diperbarui')->body('Tiga profil teratas beserta gap CPL tersedia di menu Rekomendasi Mahasiswa.')->success()->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Rekomendasi profil lulusan belum ditampilkan')->body(implode("\n", Arr::flatten($exception->errors())))->warning()->send();
                    }
                }),
            Tables\Actions\EditAction::make(),
        ])->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMahasiswaProfiles::route('/'), 'create' => Pages\CreateMahasiswaProfile::route('/create'), 'edit' => Pages\EditMahasiswaProfile::route('/{record}/edit')];
    }
}
