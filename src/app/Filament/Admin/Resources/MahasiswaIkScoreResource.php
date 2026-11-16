<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MahasiswaIkScoreResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\MahasiswaIkScore;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * skor_ik_mahasiswa (Proposal Revisi 57): capaian IK dihitung sistem dari nilai KHS melalui CPMK.
 */
class MahasiswaIkScoreResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = MahasiswaIkScore::class;
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationGroup = 'M6 Profiling Mahasiswa';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('mahasiswa.nim')->label('NIM')->searchable(),
            Tables\Columns\TextColumn::make('mahasiswa.name')->label('Mahasiswa')->searchable(),
            Tables\Columns\TextColumn::make('indikatorKinerja.cpl.code')->label('CPL')->badge(),
            Tables\Columns\TextColumn::make('indikatorKinerja.code')->label('IK')->searchable(),
            Tables\Columns\TextColumn::make('indikatorKinerja.description')->label('Indikator kinerja')->wrap()->limit(70),
            Tables\Columns\TextColumn::make('score')->label('Capaian')->sortable(),
            Tables\Columns\TextColumn::make('calculated_at')->label('Dihitung')->dateTime()->sortable(),
        ])->actions([])->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMahasiswaIkScores::route('/')];
    }
}
