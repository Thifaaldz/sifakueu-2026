<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\StudentRecommendationResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\StudentRecommendation;
use App\Services\Sifak\StudentProfileService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StudentRecommendationResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = StudentRecommendation::class;
    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';
    protected static ?string $navigationGroup = 'M6 Profiling Mahasiswa';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('mahasiswa_id')->relationship('mahasiswa', 'name')->searchable()->preload()->required(),
            Forms\Components\Select::make('recommendation_type')->required()->options(['COURSE' => 'Mata Kuliah', 'GRADUATE_PROFILE' => 'Profil Lulusan', 'CAREER' => 'Karier', 'THESIS_TOPIC' => 'Topik TA', 'SUPERVISOR' => 'Pembimbing']),
            Forms\Components\TextInput::make('score')->numeric()->default(0),
            Forms\Components\TextInput::make('rank_order')->numeric(),
            Forms\Components\Select::make('status')->default('generated')->options(['generated' => 'Generated', 'viewed' => 'Viewed', 'accepted_as_reference' => 'Accepted as Reference', 'dismissed' => 'Dismissed', 'superseded' => 'Superseded']),
            Forms\Components\Textarea::make('reason_summary')->label('Alasan')->columnSpanFull(),
            Forms\Components\Textarea::make('payload')
                ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state)
                ->dehydrateStateUsing(fn ($state) => filled($state) ? json_decode($state, true) : null)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return \App\Filament\Support\CardTable::apply(self::baseTable($table), 'filament.cards.student-recommendation', ['md' => 2, 'xl' => 3]);
    }

    private static function baseTable(Table $table): Table
    {
        // Hanya rekomendasi profil lulusan/arah karier yang aktif (tiga teratas per jenis).
        return $table->modifyQueryUsing(fn ($query) => $query
            ->whereIn('recommendation_type', ['GRADUATE_PROFILE', 'CAREER'])
            ->whereIn('status', ['generated', 'chosen']))
            ->defaultSort('rank_order')
            ->columns([
            Tables\Columns\TextColumn::make('mahasiswa.nim')->label('NIM')->searchable(),
            Tables\Columns\TextColumn::make('mahasiswa.name')->label('Mahasiswa')->searchable(),
            Tables\Columns\TextColumn::make('recommendation_type')->label('Jenis')->badge()
                ->formatStateUsing(fn (string $state) => $state === 'CAREER' ? 'Arah Karier' : 'Profil Lulusan'),
            Tables\Columns\TextColumn::make('rank_order')->label('Peringkat')->sortable(),
            Tables\Columns\TextColumn::make('payload.profile_name')->label('Profil')->default(fn ($record) => $record->payload['career_area'] ?? '-'),
            Tables\Columns\TextColumn::make('score')->label('Skor')->sortable(),
            Tables\Columns\TextColumn::make('payload.cpl_gaps')->label('Gap CPL')
                ->formatStateUsing(fn ($state, $record) => collect($record->payload['cpl_gaps'] ?? [])->take(3)->map(fn ($gap) => $gap['cpl'] . ' (-' . $gap['gap'] . ')')->implode(', ') ?: 'Tidak ada'),
            Tables\Columns\TextColumn::make('status')->badge()
                ->formatStateUsing(fn (string $state) => $state === 'chosen' ? 'Dipilih' : 'Rekomendasi'),
        ])->actions([
            // Mahasiswa memutuskan sendiri pilihannya (human-in-the-loop).
            Tables\Actions\Action::make('choose')
                ->label('Pilih')
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (StudentRecommendation $record) => in_array($record->recommendation_type, ['GRADUATE_PROFILE', 'CAREER'], true)
                    && $record->status === 'generated'
                    && $record->mahasiswa?->user_id === auth()->id())
                ->requiresConfirmation()
                ->action(fn (StudentRecommendation $record) => app(StudentProfileService::class)->choose($record)),
            Tables\Actions\EditAction::make(),
        ])->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListStudentRecommendations::route('/'), 'create' => Pages\CreateStudentRecommendation::route('/create'), 'edit' => Pages\EditStudentRecommendation::route('/{record}/edit')];
    }
}
