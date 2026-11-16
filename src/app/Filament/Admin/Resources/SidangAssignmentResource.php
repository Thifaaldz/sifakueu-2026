<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SidangAssignmentResource\Pages;
use App\Filament\Concerns\AppliesSifakResourceScope;
use App\Models\SidangAssignment;
use App\Services\Sifak\SidangVerificationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SidangAssignmentResource extends Resource
{
    use AppliesSifakResourceScope;

    protected static ?string $model = SidangAssignment::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'M1 Sidang';
    protected static ?int $navigationSort = 4;

    /** Penugasan penguji dibuat oleh alur M1 (rekomendasi → approval Kaprodi), bukan input manual. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('registration')->label('Pendaftaran')->content(fn (?SidangAssignment $record) => $record?->registration?->registration_number ?? '-'),
            Forms\Components\Placeholder::make('dosen')->label('Dosen')->content(fn (?SidangAssignment $record) => $record?->dosen?->name ?? '-'),
            Forms\Components\Placeholder::make('role')->label('Peran')->content(fn (?SidangAssignment $record) => $record?->role ?? '-'),
            Forms\Components\Placeholder::make('recommendation_reason')->label('Alasan rekomendasi')->content(fn (?SidangAssignment $record) => $record?->recommendation_reason ?? '-'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('registration.registration_number')->label('Pendaftaran')->searchable(),
            Tables\Columns\TextColumn::make('registration.mahasiswa.name')->label('Mahasiswa')->searchable(),
            Tables\Columns\TextColumn::make('registration.tugasAkhir.judul')->label('Judul TA')->wrap()->limit(60),
            Tables\Columns\TextColumn::make('dosen.name')->searchable(),
            Tables\Columns\TextColumn::make('role')->badge(),
            Tables\Columns\TextColumn::make('approval_status')->label('Persetujuan Kaprodi')->badge()
                ->formatStateUsing(fn (?string $state) => ['pending' => 'Menunggu', 'approved' => 'Disetujui'][$state] ?? $state),
            Tables\Columns\TextColumn::make('willingness_status')->label('Kesediaan')->badge()
                ->formatStateUsing(fn (?string $state) => ['pending' => 'Menunggu jawaban', 'willing' => 'Bersedia', 'unwilling' => 'Tidak bersedia'][$state] ?? $state)
                ->color(fn (?string $state) => match ($state) {
                    'willing' => 'success',
                    'unwilling' => 'danger',
                    default => 'warning',
                }),
            Tables\Columns\TextColumn::make('response_note')->label('Catatan')->limit(50)->placeholder('-'),
        ])->actions([
            Tables\Actions\Action::make('willing')
                ->label('Bersedia')
                ->icon('heroicon-o-hand-thumb-up')
                ->color('success')
                ->visible(fn (SidangAssignment $record) => self::awaitsMyAnswer($record))
                ->requiresConfirmation()
                ->action(fn (SidangAssignment $record) => self::respond($record, true)),
            Tables\Actions\Action::make('unwilling')
                ->label('Tidak Bersedia')
                ->icon('heroicon-o-hand-thumb-down')
                ->color('danger')
                ->visible(fn (SidangAssignment $record) => self::awaitsMyAnswer($record))
                ->form([Forms\Components\Textarea::make('note')->label('Alasan')->required()])
                ->action(fn (SidangAssignment $record, array $data) => self::respond($record, false, $data['note'])),
        ])->bulkActions([]);
    }

    private static function awaitsMyAnswer(SidangAssignment $record): bool
    {
        $dosenId = auth()->user()?->dosen?->id;

        return $dosenId !== null
            && (int) $record->dosen_id === (int) $dosenId
            && $record->isExaminer()
            && $record->approval_status === 'approved'
            && $record->willingness_status === 'pending';
    }

    private static function respond(SidangAssignment $record, bool $willing, ?string $note = null): void
    {
        try {
            app(SidangVerificationService::class)->respond($record, $willing, $note);
            Notification::make()->title($willing ? 'Terima kasih, kesediaan tercatat' : 'Ketidaksediaan tercatat')->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()->title('Ditolak')->body(implode("\n", Arr::flatten($exception->errors())))->danger()->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSidangAssignments::route('/'),
            'edit' => Pages\EditSidangAssignment::route('/{record}/edit'),
        ];
    }
}
