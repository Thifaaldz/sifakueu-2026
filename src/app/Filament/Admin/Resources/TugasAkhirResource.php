<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TugasAkhirResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\Dosen;
use App\Models\TugasAkhir;
use App\Services\Sifak\TaFinalizationService;
use App\Services\Sifak\TaProgressService;
use App\Services\Sifak\TaRepositoryService;
use App\Services\Sifak\TaService;
use App\Services\Sifak\TaSupervisionService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class TugasAkhirResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = TugasAkhir::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'M7 Dokumen TA';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('mahasiswa_id')
                ->relationship(
                    'mahasiswa',
                    'name',
                    modifyQueryUsing: fn ($query) => auth()->user()?->hasRole('mahasiswa')
                        ? $query->where('user_id', auth()->id())
                        : $query
                )
                ->default(fn () => auth()->user()?->mahasiswa?->id)
                ->disabled(fn () => auth()->user()?->hasRole('mahasiswa'))
                ->dehydrated()
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('program_studi_id')
                ->relationship(
                    'programStudi',
                    'name',
                    modifyQueryUsing: fn ($query) => auth()->user()?->hasRole('mahasiswa') && auth()->user()?->mahasiswa?->program_studi_id
                        ? $query->whereKey(auth()->user()->mahasiswa->program_studi_id)
                        : $query
                )
                ->default(fn () => auth()->user()?->mahasiswa?->program_studi_id)
                ->disabled(fn () => auth()->user()?->hasRole('mahasiswa'))
                ->dehydrated()
                ->searchable()
                ->preload()
                ->required(),
            // Mahasiswa tidak menetapkan pembimbing langsung: pilih dari rekomendasi lalu menunggu acc dosen.
            Forms\Components\Select::make('pembimbing_1_id')->relationship('pembimbing1', 'name')->label('Pembimbing 1')->searchable()->preload()
                ->disabled(fn () => auth()->user()?->hasRole('mahasiswa'))
                ->helperText('Mahasiswa memilih pembimbing melalui aksi "Pilih Pembimbing" (rekomendasi rumpun ilmu).'),
            Forms\Components\Select::make('pembimbing_2_id')->relationship('pembimbing2', 'name')->label('Pembimbing 2')->searchable()->preload(),
            Forms\Components\TextInput::make('judul')->required()->columnSpanFull(),
            Forms\Components\TextInput::make('judul_en')->label('Judul EN')->columnSpanFull(),
            Forms\Components\Textarea::make('topik')->columnSpanFull(),
            Forms\Components\TagsInput::make('keywords')->columnSpanFull(),
            Forms\Components\Select::make('tahun_akademik_id')->relationship('tahunAkademik', 'code')->searchable()->preload(),
            Forms\Components\Select::make('semester_id')->relationship('semester', 'code')->searchable()->preload(),
            Forms\Components\Select::make('status')->required()->default('draft')->options([
                'draft' => 'Draft',
                'active' => 'Active',
                'in_review' => 'In Review',
                'revision' => 'Revision',
                'ready_for_finalization' => 'Siap dikompilasi',
                'compiling' => 'Sedang dikompilasi',
                'ready_for_sidang' => 'Siap didaftarkan sidang',
                'final' => 'Final (lulus sidang)',
                'finalized' => 'Finalized',
                'archived' => 'Archived',
            ]),
            Forms\Components\TextInput::make('progress_percent')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return \App\Filament\Support\CardTable::apply(self::baseTable($table), 'filament.cards.tugas-akhir', ['md' => 2]);
    }

    private static function baseTable(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('mahasiswa.nim')->label('NIM')->searchable(),
            Tables\Columns\TextColumn::make('mahasiswa.name')->label('Mahasiswa')->searchable(),
            Tables\Columns\TextColumn::make('judul')->limit(60)->searchable(),
            Tables\Columns\TextColumn::make('rumpunIlmu.name')->label('Rumpun ilmu judul')->placeholder('-')->toggleable(),
            Tables\Columns\TextColumn::make('pembimbing1.name')->label('Pembimbing')->searchable()
                ->description(fn (TugasAkhir $record) => match ($record->supervision_status) {
                    'pending' => 'Menunggu acc: ' . ($record->proposedPembimbing?->name ?? '-'),
                    'rejected' => 'Ditolak — pilih ulang',
                    default => null,
                }),
            Tables\Columns\TextColumn::make('progress_percent')->label('Progress')->suffix('%')->sortable(),
            Tables\Columns\TextColumn::make('status')->badge(),
        ])->actions([
            Tables\Actions\Action::make('setTitle')
                ->label('Judul & Rumpun')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn (TugasAkhir $record) => $record->supervision_status !== 'approved' || blank($record->pembimbing_1_id))
                ->fillForm(fn (TugasAkhir $record) => $record->only(['judul', 'judul_en', 'topik', 'keywords']))
                ->form([
                    Forms\Components\TextInput::make('judul')->required(),
                    Forms\Components\TextInput::make('judul_en')->label('Judul EN'),
                    Forms\Components\Textarea::make('topik'),
                    Forms\Components\TagsInput::make('keywords'),
                ])
                ->action(function (TugasAkhir $record, array $data) {
                    try {
                        $ta = app(TaSupervisionService::class)->setTitle($record, $data);
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Judul tidak dapat diubah')->body(implode("\n", Arr::flatten($exception->errors())))->danger()->send();

                        return;
                    }

                    Notification::make()
                        ->title('Rumpun ilmu judul: ' . ($ta->rumpunIlmu?->name ?? 'belum teridentifikasi'))
                        ->body(collect($ta->rumpun_candidates ?? [])->map(fn ($row) => ($row['name'] ?? '-') . ' (' . ($row['score'] ?? 0) . ')')->implode(', '))
                        ->success()
                        ->send();
                }),
            Tables\Actions\Action::make('chooseSupervisor')
                ->label('Pilih Pembimbing')
                ->icon('heroicon-o-user-plus')
                ->visible(fn (TugasAkhir $record) => in_array($record->supervision_status, [null, 'rejected'], true) && blank($record->pembimbing_1_id))
                ->form(fn (TugasAkhir $record) => [
                    Forms\Components\Select::make('dosen_id')
                        ->label('Dosen pembimbing (rumpun sejalan & tersedia)')
                        ->options(fn () => app(TaSupervisionService::class)->recommendSupervisors($record)
                            ->mapWithKeys(fn (array $row) => [$row['dosen_id'] => $row['name'] . ' — ' . ($row['rumpun'] ?? '-') . ' (' . round($row['score']) . '): ' . $row['reason']]))
                        ->searchable()
                        ->required(),
                ])
                ->action(function (TugasAkhir $record, array $data) {
                    try {
                        app(TaSupervisionService::class)->chooseSupervisor($record, Dosen::query()->findOrFail($data['dosen_id']));
                        Notification::make()->title('Permohonan pembimbingan dikirim')->body('Menunggu persetujuan (acc) dosen.')->success()->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Pembimbing tidak dapat dipilih')->body(implode("\n", Arr::flatten($exception->errors())))->danger()->send();
                    }
                }),
            Tables\Actions\Action::make('respondSupervision')
                ->label('Acc Pembimbingan')
                ->icon('heroicon-o-hand-thumb-up')
                ->color('success')
                ->visible(fn (TugasAkhir $record) => $record->supervision_status === 'pending'
                    && ($record->proposedPembimbing?->user_id === auth()->id() || auth()->user()?->can('manage_ta_supervision')))
                ->form([
                    Forms\Components\Radio::make('decision')->label('Keputusan')->options(['approve' => 'Setujui (acc)', 'reject' => 'Tolak'])->required(),
                    Forms\Components\Textarea::make('note')->label('Catatan'),
                ])
                ->action(function (TugasAkhir $record, array $data) {
                    $dosen = $record->proposedPembimbing;
                    app(TaSupervisionService::class)->respond($record, $dosen, $data['decision'] === 'approve', $data['note'] ?? null);
                    Notification::make()->title($data['decision'] === 'approve' ? 'Pembimbingan disetujui; konsultasi dibuka' : 'Pembimbingan ditolak')->success()->send();
                }),
            Tables\Actions\Action::make('finalize')
                ->label('Validasi & Kompilasi')
                ->icon('heroicon-o-document-check')
                ->visible(fn (TugasAkhir $record) => ! in_array($record->status, ['compiling', 'final', 'archived'], true)
                    && (auth()->user()?->can('finalize_ta_document') || auth()->user()?->can('compile_ta_document') || $record->mahasiswa?->user_id === auth()->id()))
                ->action(function (TugasAkhir $record) {
                    try {
                        app(TaFinalizationService::class)->finalize($record);
                        Notification::make()->title('Dokumen valid')->body('Kompilasi PDF/DOCX berjalan di latar belakang; dokumen akan siap didaftarkan sidang (M1).')->success()->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Mahasiswa perlu melengkapi dokumen')->body(implode("\n", Arr::flatten($exception->errors())))->warning()->persistent()->send();
                    }
                }),
            // Aksi pendukung dikumpulkan di menu ⋯ agar baris tabel tetap ringkas.
            Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('ensureSections')
                    ->label('Buat Struktur')
                    ->icon('heroicon-o-square-3-stack-3d')
                    ->action(function (TugasAkhir $record) {
                        app(TaService::class)->ensureDefaultSections();
                        app(TaService::class)->ensureDocuments($record);
                    }),
                Tables\Actions\Action::make('progress')
                    ->label('Hitung Progress')
                    ->icon('heroicon-o-chart-bar')
                    ->action(fn (TugasAkhir $record) => app(TaProgressService::class)->recalculate($record)),
                Tables\Actions\Action::make('checklist')
                    ->label('Checklist')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->action(function (TugasAkhir $record) {
                        $checklist = app(TaFinalizationService::class)->checklist($record);
                        Notification::make()
                            ->title(in_array(false, $checklist, true) ? 'Belum siap finalisasi' : 'Siap finalisasi')
                            ->body(collect($checklist)->map(fn ($ok, $key) => $key . ': ' . ($ok ? 'OK' : 'Belum'))->implode("\n"))
                            ->color(in_array(false, $checklist, true) ? 'warning' : 'success')
                            ->send();
                    }),
                Tables\Actions\Action::make('repository')
                    ->label('Buat Repository')
                    ->icon('heroicon-o-archive-box-arrow-down')
                    ->visible(fn (TugasAkhir $record) => in_array($record->status, ['final', 'finalized'], true) && auth()->user()?->can('manage_ta_repository'))
                    ->action(fn (TugasAkhir $record) => app(TaRepositoryService::class)->createOrUpdate($record)),
                Tables\Actions\EditAction::make(),
            ])->label('Lainnya')->icon('heroicon-m-ellipsis-vertical')->color('gray')->tooltip('Aksi lainnya'),
        ])->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTugasAkhirs::route('/'),
            'create' => Pages\CreateTugasAkhir::route('/create'),
            'edit' => Pages\EditTugasAkhir::route('/{record}/edit'),
        ];
    }
}
