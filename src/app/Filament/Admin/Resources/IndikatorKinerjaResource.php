<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\IndikatorKinerjaResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\Cpmk;
use App\Models\IndikatorKinerja;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * M6 (Proposal Revisi 57): CPL terdiri atas beberapa indikator kinerja (IK); CPMK dipetakan
 * ke IK beserta bobotnya (pemetaan_cpmk_ik).
 */
class IndikatorKinerjaResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = IndikatorKinerja::class;
    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';
    protected static ?string $navigationGroup = 'M6 Profiling Mahasiswa';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('cpl_id')->label('CPL')->relationship('cpl', 'code')->searchable()->preload()->required(),
            Forms\Components\TextInput::make('code')->label('Kode IK')->required()->maxLength(40),
            Forms\Components\TextInput::make('bobot')->label('Bobot IK pada CPL')->numeric()->minValue(0)->default(1)->required(),
            Forms\Components\TextInput::make('sequence')->label('Urutan')->numeric()->default(1),
            Forms\Components\Textarea::make('description')->label('Indikator kinerja')->required()->columnSpanFull(),
            Forms\Components\Repeater::make('cpmkMappings')
                ->label('Pemetaan CPMK → IK')
                ->relationship()
                ->schema([
                    Forms\Components\Select::make('cpmk_id')
                        ->label('CPMK')
                        ->options(fn () => Cpmk::query()->with('mataKuliah')->get()->mapWithKeys(fn (Cpmk $cpmk) => [$cpmk->id => ($cpmk->mataKuliah?->code ?? '-') . ' · ' . $cpmk->code . ' — ' . str($cpmk->description)->limit(60)]))
                        ->searchable()
                        ->required(),
                    Forms\Components\TextInput::make('bobot')->numeric()->minValue(0)->default(1)->required(),
                ])
                ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => $data + ['tenant_id' => app(\App\Support\Tenancy\TenantContext::class)->id()])
                ->columns(2)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('cpl.code')->label('CPL')->badge()->sortable()->searchable(),
            Tables\Columns\TextColumn::make('code')->label('IK')->searchable(),
            Tables\Columns\TextColumn::make('description')->label('Indikator kinerja')->wrap()->limit(80),
            Tables\Columns\TextColumn::make('bobot')->label('Bobot'),
            Tables\Columns\TextColumn::make('cpmk_mappings_count')->label('CPMK terpetakan')->counts('cpmkMappings'),
        ])
            ->defaultSort('cpl_id')
            ->filters([Tables\Filters\SelectFilter::make('cpl_id')->label('CPL')->relationship('cpl', 'code')])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIndikatorKinerjas::route('/'),
            'create' => Pages\CreateIndikatorKinerja::route('/create'),
            'edit' => Pages\EditIndikatorKinerja::route('/{record}/edit'),
        ];
    }
}
