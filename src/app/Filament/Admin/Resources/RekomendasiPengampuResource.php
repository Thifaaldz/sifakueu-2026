<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\RekomendasiPengampuResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\RekomendasiPengampu;
use App\Support\Access\SifakResourceScope;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RekomendasiPengampuResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = RekomendasiPengampu::class;

    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationGroup = 'M5 Analytics';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('mata_kuliah_id')->relationship('mataKuliah', 'name')->searchable()->preload()->required(),
                Forms\Components\Select::make('semester_id')->relationship('semester', 'code')->searchable()->preload(),
                Forms\Components\Select::make('dosen_id')->relationship('dosen', 'name')->searchable()->preload()->required(),
                Forms\Components\TextInput::make('ranking')->numeric()->required()->minValue(1),
                Forms\Components\TextInput::make('score')->numeric()->required()->minValue(0)->maxValue(100),
                Forms\Components\Select::make('status')->required()->default('generated')->options([
                    'generated' => 'Generated',
                    'reviewed' => 'Reviewed',
                    'accepted' => 'Accepted',
                    'rejected' => 'Rejected',
                    'superseded' => 'Superseded',
                ]),
                Forms\Components\Textarea::make('summary_reason')->label('Alasan Ringkas')->columnSpanFull(),
                Forms\Components\Textarea::make('justification')->label('Justifikasi')->columnSpanFull(),
                Forms\Components\KeyValue::make('score_breakdown')->label('Breakdown')->columnSpanFull(),
            ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('mataKuliah.name')->label('Mata kuliah')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('mataKuliah.rumpunIlmu.name')->label('Rumpun MK')->placeholder('-'),
                Tables\Columns\TextColumn::make('ranking')->label('Peringkat')->sortable(),
                Tables\Columns\TextColumn::make('dosen.name')->label('Dosen')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('dosen.rumpunIlmu.name')->label('Rumpun dosen')->placeholder('-'),
                Tables\Columns\TextColumn::make('score')->label('Skor')->badge()->sortable(),
                Tables\Columns\TextColumn::make('summary_reason')->label('Alasan')->limit(60),
            ])
            ->defaultSort('mata_kuliah_id')
            ->filters([
                Tables\Filters\SelectFilter::make('mata_kuliah_id')->label('Mata kuliah')->relationship('mataKuliah', 'name')->searchable()->preload(),
            ])
            // Proposal Revisi 57 (Gambar 4.7, 4.14): rekomendasi hanya dilihat Kaprodi sebagai
            // informasi, tanpa memilih atau menetapkan dosen pengampu di dalam SIFAK.
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getEloquentQuery(): Builder
    {
        return SifakResourceScope::apply(parent::getEloquentQuery(), static::$model)->where('status', 'generated');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRekomendasiPengampus::route('/'),
            'view' => Pages\ViewRekomendasiPengampu::route('/{record}'),
        ];
    }
}
