<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SidangRegistrationResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\SidangFile;
use App\Models\SidangRegistration;
use App\Services\Shared\File\FileService;
use App\Services\Sifak\SidangRequirementService;
use App\Services\Sifak\SidangRegistrationService;
use App\Services\Sifak\SidangDocumentService;
use App\Services\Sifak\SidangRecommendationService;
use App\Services\Sifak\SidangScoringService;
use App\Services\Sifak\SidangVerificationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class SidangRegistrationResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = SidangRegistration::class;
    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = 'M1 Sidang';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('sidang_type_id')->relationship('type', 'name')->searchable()->preload()->required(),
            Forms\Components\Select::make('mahasiswa_id')
                ->relationship('mahasiswa', 'name', modifyQueryUsing: fn ($query) => auth()->user()?->hasRole('mahasiswa') ? $query->where('user_id', auth()->id()) : $query)
                ->default(fn () => auth()->user()?->mahasiswa?->id)
                ->disabled(fn () => auth()->user()?->hasRole('mahasiswa'))
                ->dehydrated()
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('tugas_akhir_id')->relationship('tugasAkhir', 'judul')->searchable()->preload(),
            Forms\Components\Select::make('semester_id')->relationship('semester', 'code')->searchable()->preload(),
            Forms\Components\Select::make('tahun_akademik_id')->relationship('tahunAkademik', 'code')->searchable()->preload(),
            Forms\Components\TextInput::make('registration_number')->disabled()->dehydrated(false),
            Forms\Components\Select::make('status')->required()->default('draft')->visible(fn () => ! auth()->user()?->hasRole('mahasiswa'))->disabled()->dehydrated(false)->options(SidangRegistration::STATUS_LABELS),
            Forms\Components\Textarea::make('rejection_reason')->label('Alasan penolakan sistem')->disabled()->dehydrated(false)->columnSpanFull(),
            Forms\Components\Textarea::make('examiner_note')->label('Catatan penetapan penguji')->disabled()->dehydrated(false)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return \App\Filament\Support\CardTable::apply(self::baseTable($table), 'filament.cards.sidang-registration', ['md' => 2]);
    }

    private static function baseTable(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('registration_number')->searchable(),
            Tables\Columns\TextColumn::make('type.code')->badge(),
            Tables\Columns\TextColumn::make('mahasiswa.nim')->label('NIM')->searchable(),
            Tables\Columns\TextColumn::make('mahasiswa.name')->label('Mahasiswa')->searchable(),
            Tables\Columns\TextColumn::make('status')->badge()
                ->formatStateUsing(fn (string $state) => SidangRegistration::STATUS_LABELS[$state] ?? str($state)->headline()->value())
                ->color(fn (string $state) => match ($state) {
                    'rejected', 'revision_required', 'examiner_declined', 'examiner_change_required' => 'danger',
                    'awaiting_examiner_approval', 'awaiting_examiner_confirmation' => 'warning',
                    'scheduled', 'completed' => 'success',
                    default => 'gray',
                }),
            Tables\Columns\TextColumn::make('examinerAssignments.dosen.name')->label('Penguji')->listWithLineBreaks()->placeholder('-'),
            Tables\Columns\TextColumn::make('rejection_reason')->label('Alasan / catatan')->wrap()->limit(80)->placeholder('-'),
            Tables\Columns\TextColumn::make('activeSchedule.tanggal')->label('Jadwal')->date()->placeholder('-'),
            Tables\Columns\TextColumn::make('submitted_at')->dateTime(),
        ])->actions([
            Tables\Actions\Action::make('uploadFiles')
                ->label('Unggah Berkas')
                ->icon('heroicon-o-paper-clip')
                ->visible(fn (SidangRegistration $record) => in_array($record->status, SidangRegistrationService::SUBMITTABLE_STATUSES, true))
                ->form([
                    Forms\Components\Select::make('file_type')
                        ->label('Jenis berkas')
                        ->options([
                            'administrative' => 'Berkas administrasi',
                            'transkrip' => 'Transkrip / KHS',
                            'bukti_bimbingan' => 'Bukti bimbingan',
                            'naskah' => 'Naskah TA',
                            'lainnya' => 'Lainnya',
                        ])
                        ->default('administrative')
                        ->required(),
                    Forms\Components\FileUpload::make('files')
                        ->label('Berkas (PDF/JPG/PNG/ZIP)')
                        ->multiple()
                        ->storeFiles(false)
                        ->maxSize(10240)
                        ->required(),
                ])
                ->action(function (SidangRegistration $record, array $data) {
                    foreach ((array) $data['files'] as $file) {
                        $stored = app(FileService::class)->upload($file, 'sidang', $record, [
                            'directory' => ($record->mahasiswa?->nim ?? $record->id) . '/berkas',
                            'extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'zip', 'docx'],
                            'max_kb' => 10240,
                            'status' => 'active',
                        ]);

                        SidangFile::create([
                            'tenant_id' => $record->tenant_id,
                            'sidang_registration_id' => $record->id,
                            'sidang_requirement_id' => $record->type?->requirements()->whereIn('code', ['BERKAS_ADMIN', 'BERKAS_LENGKAP'])->value('id'),
                            'stored_file_id' => $stored->id,
                            'file_type' => $data['file_type'],
                            'status' => 'uploaded',
                            'uploaded_by' => auth()->id(),
                        ]);
                    }

                    Notification::make()->title('Berkas diunggah')->success()->send();
                }),
            Tables\Actions\Action::make('submit')
                ->label('Submit')
                ->icon('heroicon-o-paper-airplane')
                ->visible(fn (SidangRegistration $record) => in_array($record->status, SidangRegistrationService::SUBMITTABLE_STATUSES, true))
                ->action(function (SidangRegistration $record) {
                    try {
                        app(SidangRegistrationService::class)->submit($record);
                        Notification::make()->title('Pendaftaran memenuhi syarat')->body('Status: menunggu persetujuan rekomendasi penguji oleh Kaprodi.')->success()->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Pendaftaran ditolak')->body(implode("\n", Arr::flatten($exception->errors())))->danger()->persistent()->send();
                    }
                }),
            // Kaprodi: persetujuan (approval) rekomendasi penguji.
            Tables\Actions\Action::make('approveExaminers')
                ->label('Setujui Rekomendasi Penguji')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (SidangRegistration $record) => $record->status === SidangVerificationService::AWAITING_APPROVAL && auth()->user()?->can('approve_examiner_recommendation'))
                ->fillForm(fn (SidangRegistration $record) => [
                    'penguji_1' => $record->examinerAssignments()->where('role', 'PENGUJI_1')->value('dosen_id'),
                    'penguji_2' => $record->examinerAssignments()->where('role', 'PENGUJI_2')->value('dosen_id'),
                ])
                ->form(fn (SidangRegistration $record) => [
                    Forms\Components\Placeholder::make('pembimbing')
                        ->label('Pembimbing')
                        ->content($record->tugasAkhir?->pembimbing1?->name ?? 'Belum disetujui'),
                    Forms\Components\Select::make('penguji_1')
                        ->label('Penguji 1 (rekomendasi sistem)')
                        ->options(fn () => app(SidangVerificationService::class)->recommendationOptions($record))
                        ->required(),
                    Forms\Components\Select::make('penguji_2')
                        ->label('Penguji 2 (rekomendasi sistem)')
                        ->options(fn () => app(SidangVerificationService::class)->recommendationOptions($record))
                        ->different('penguji_1')
                        ->required(),
                    Forms\Components\Textarea::make('note')->label('Catatan Kaprodi'),
                ])
                ->action(function (SidangRegistration $record, array $data) {
                    self::run(fn () => app(SidangVerificationService::class)->approveRecommendation($record, [(int) $data['penguji_1'], (int) $data['penguji_2']], $data['note'] ?? null),
                        'Rekomendasi penguji disetujui', 'Sistem menghubungi dosen untuk konfirmasi kesediaan.');
                }),
            // Admin Fakultas: menghubungi dosen dan mencatat jawaban kesediaan.
            Tables\Actions\Action::make('contactExaminer')
                ->label('Hubungi / Catat Kesediaan')
                ->icon('heroicon-o-phone-arrow-up-right')
                ->color('warning')
                ->visible(fn (SidangRegistration $record) => in_array($record->status, SidangVerificationService::CHANGEABLE_STATUSES, true)
                    && $record->examinerAssignments()->where('approval_status', 'approved')->where('willingness_status', 'pending')->exists()
                    && auth()->user()?->can('confirm_examiner_availability'))
                ->form(fn (SidangRegistration $record) => [
                    Forms\Components\Select::make('assignment_id')
                        ->label('Penguji')
                        ->options($record->examinerAssignments()->where('approval_status', 'approved')->where('willingness_status', 'pending')->with('dosen')->get()
                            ->mapWithKeys(fn ($assignment) => [$assignment->id => str_replace('_', ' ', $assignment->role) . ' — ' . ($assignment->dosen?->name ?? '-')]))
                        ->required(),
                    Forms\Components\Radio::make('answer')
                        ->label('Hasil menghubungi dosen')
                        ->options(['contact' => 'Kirim ulang permintaan konfirmasi', 'willing' => 'Dosen bersedia', 'unwilling' => 'Dosen tidak bersedia'])
                        ->default('contact')
                        ->required()
                        ->live(),
                    Forms\Components\Textarea::make('note')->label('Catatan / alasan')->required(fn (Forms\Get $get) => $get('answer') === 'unwilling'),
                ])
                ->action(function (SidangRegistration $record, array $data) {
                    $assignment = $record->examinerAssignments()->findOrFail($data['assignment_id']);
                    $service = app(SidangVerificationService::class);

                    self::run(fn () => $data['answer'] === 'contact'
                        ? $service->contact($assignment)
                        : $service->respond($assignment, $data['answer'] === 'willing', $data['note'] ?? null), 'Kesediaan penguji dicatat');
                }),
            Tables\Actions\Action::make('escalateToKaprodi')
                ->label('Tindak Lanjut ke Kaprodi')
                ->icon('heroicon-o-arrow-up-circle')
                ->color('danger')
                ->visible(fn (SidangRegistration $record) => $record->status === SidangVerificationService::DECLINED && auth()->user()?->can('confirm_examiner_availability'))
                ->form([Forms\Components\Textarea::make('note')->label('Catatan tindak lanjut')])
                ->action(fn (SidangRegistration $record, array $data) => self::run(fn () => app(SidangVerificationService::class)->escalateToKaprodi($record, $data['note'] ?? null), 'Diteruskan ke Kaprodi untuk mengubah penguji')),
            // Kaprodi: mengubah penguji berdasarkan rekomendasi.
            Tables\Actions\Action::make('changeExaminer')
                ->label('Ubah Penguji')
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->visible(fn (SidangRegistration $record) => in_array($record->status, SidangVerificationService::CHANGEABLE_STATUSES, true) && auth()->user()?->can('change_sidang_examiner'))
                ->form(fn (SidangRegistration $record) => [
                    Forms\Components\Placeholder::make('examiner_note')->label('Alasan')->content($record->examiner_note ?: '-'),
                    Forms\Components\Select::make('role')
                        ->label('Penguji yang diubah')
                        ->options(collect(range(1, app(SidangVerificationService::class)->requiredExaminers()))
                            ->mapWithKeys(function (int $index) use ($record) {
                                $assignment = $record->assignments()->where('role', 'PENGUJI_' . $index)->with('dosen')->first();

                                return ['PENGUJI_' . $index => 'Penguji ' . $index . ' — ' . ($assignment?->dosen?->name ?? 'kosong') . ($assignment ? ' (' . $assignment->willingness_status . ')' : '')];
                            }))
                        ->default(fn () => $record->assignments()->where('role', 'like', 'PENGUJI%')->where('status', 'declined')->value('role'))
                        ->required()
                        ->live(),
                    Forms\Components\Select::make('dosen_id')
                        ->label('Penguji pengganti (rekomendasi sistem)')
                        ->options(fn (Forms\Get $get) => app(SidangVerificationService::class)->recommendationOptions(
                            $record,
                            $record->examinerAssignments()->where('role', '!=', (string) $get('role'))->pluck('dosen_id')->map(fn ($id) => (int) $id)->all()
                        ))
                        ->required(),
                    Forms\Components\Textarea::make('note')->label('Catatan Kaprodi'),
                ])
                ->action(fn (SidangRegistration $record, array $data) => self::run(fn () => app(SidangVerificationService::class)->changeExaminer($record, $data['role'], (int) $data['dosen_id'], $data['note'] ?? null), 'Penguji diubah', 'Dosen pengganti dihubungi untuk konfirmasi kesediaan.')),
            Tables\Actions\Action::make('finalizeResult')
                ->label('Finalisasi Hasil')
                ->icon('heroicon-o-trophy')
                ->visible(fn (SidangRegistration $record) => $record->status === 'scheduled' && auth()->user()?->can('finalize_sidang_result'))
                ->form([Forms\Components\Textarea::make('note')->label('Catatan Keputusan')])
                ->action(fn (SidangRegistration $record, array $data) => self::run(fn () => app(SidangScoringService::class)->finalizeResult($record, $data['note'] ?? null), 'Hasil sidang difinalisasi')),
            // Aksi pendukung dikumpulkan di menu ⋯ agar baris tabel tetap ringkas.
            Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('validateRequirements')
                    ->label('Cek Syarat')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (SidangRegistration $record) => in_array($record->status, SidangRegistrationService::SUBMITTABLE_STATUSES, true))
                    ->action(function (SidangRegistration $record) {
                        $failures = app(SidangRequirementService::class)->failures($record);

                        Notification::make()
                            ->title($failures === [] ? 'Seluruh syarat terpenuhi' : 'Syarat belum terpenuhi')
                            ->body($failures === [] ? 'Pendaftaran siap diajukan.' : implode("\n", $failures))
                            ->{$failures === [] ? 'success' : 'warning'}()
                            ->send();
                    }),
                Tables\Actions\Action::make('recommendExaminers')
                    ->label('Lihat Rekomendasi Penguji')
                    ->icon('heroicon-o-sparkles')
                    ->visible(fn (SidangRegistration $record) => in_array($record->status, array_merge([SidangVerificationService::AWAITING_APPROVAL], SidangVerificationService::CHANGEABLE_STATUSES), true)
                        && (auth()->user()?->can('approve_examiner_recommendation') || auth()->user()?->can('confirm_examiner_availability')))
                    ->action(function (SidangRegistration $record) {
                        $recommendations = app(SidangRecommendationService::class)->examiners($record)
                            ->map(fn (array $item) => $item['name'] . ' — ' . ($item['rumpun'] ?? '-') . ' (' . round($item['score'], 2) . '): ' . $item['reason'])
                            ->implode("\n");

                        Notification::make()
                            ->title('Rekomendasi penguji (tersedia, rumpun sejalan, belum 10 sidang)')
                            ->body($recommendations ?: 'Belum ada dosen yang memenuhi kriteria rekomendasi.')
                            ->info()
                            ->send();
                    }),
                Tables\Actions\Action::make('generateMinutes')
                    ->label('Berita Acara')
                    ->icon('heroicon-o-document-plus')
                    ->visible(fn (SidangRegistration $record) => $record->status === 'completed' && auth()->user()?->can('generate_sidang_minutes'))
                    ->action(fn (SidangRegistration $record) => app(SidangDocumentService::class)->generateMinutes($record)),
                Tables\Actions\EditAction::make()
                    ->visible(fn (SidangRegistration $record) => in_array($record->status, SidangRegistrationService::SUBMITTABLE_STATUSES, true)),
            ])->label('Lainnya')->icon('heroicon-m-ellipsis-vertical')->color('gray')->tooltip('Aksi lainnya'),
        ])->bulkActions([]);
    }

    /**
     * Jalankan aksi alur dan tampilkan hasil/penolakan sebagai notifikasi Filament.
     */
    private static function run(callable $callback, string $successTitle, ?string $successBody = null): void
    {
        try {
            $callback();
            Notification::make()->title($successTitle)->body($successBody)->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()->title('Ditolak')->body(implode("\n", Arr::flatten($exception->errors())))->danger()->persistent()->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSidangRegistrations::route('/'),
            'create' => Pages\CreateSidangRegistration::route('/create'),
            'edit' => Pages\EditSidangRegistration::route('/{record}/edit'),
        ];
    }
}
