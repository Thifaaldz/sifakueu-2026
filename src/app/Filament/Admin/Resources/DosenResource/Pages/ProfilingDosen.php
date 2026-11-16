<?php

namespace App\Filament\Admin\Resources\DosenResource\Pages;

use App\Filament\Admin\Resources\DosenResource;
use App\Models\DosenProfilingResult;
use App\Models\Semester;
use App\Services\Sifak\DosenProfilingService;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;

class ProfilingDosen extends Page
{
    use InteractsWithRecord;

    protected static string $resource = DosenResource::class;

    protected static string $view = 'filament.resources.dosen.profiling';

    protected static ?string $title = 'Profiling Dosen';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(static::canAccessFor($this->getRecord()), 403);
    }

    /**
     * Hasil profiling tidak ditampilkan di panel mahasiswa.
     */
    public static function canAccessFor(\App\Models\Dosen $dosen): bool
    {
        return Filament::getCurrentPanel()?->getId() !== 'mahasiswa'
            && static::getResource()::canView($dosen);
    }

    public function getSubheading(): ?string
    {
        return $this->getRecord()->name;
    }

    /**
     * Penjalan profiling: pengelola data dosen (admin prodi) atau pengelola matriks M5 (KBK).
     */
    public static function canRun(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can('update_dosen') || $user?->can('create_matriks::kesesuaian'));
    }

    public static function activeSemester(): ?Semester
    {
        return Semester::query()->where('status', 'active')->latest('starts_on')->first();
    }

    /**
     * @return Collection<string, Collection<int, DosenProfilingResult>>
     */
    public function getResults(): Collection
    {
        $semester = static::activeSemester();
        $results = $this->getRecord()->profilingResults()
            ->when($semester, fn ($query) => $query->where('semester_id', $semester->id), fn ($query) => $query->whereNull('semester_id'))
            ->orderBy('ranking')
            ->get()
            ->groupBy('category');

        return collect(DosenProfilingResult::CATEGORIES)->map(fn ($label, $category) => $results->get($category, collect()));
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('runProfiling')
                ->label('Jalankan ulang profiling')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn () => static::canRun())
                ->action(function (DosenProfilingService $profiling) {
                    $semester = static::activeSemester();
                    $profiling->syncTeachingHistory($semester);
                    $profiling->profile($this->getRecord(), $semester);

                    Notification::make()->title('Profiling diperbarui')->success()->send();
                }),
            Actions\Action::make('edit')
                ->label('Ubah data dosen')
                ->color('gray')
                ->url(fn () => DosenResource::getUrl('edit', ['record' => $this->getRecord()]))
                ->visible(fn () => DosenResource::canEdit($this->getRecord())),
        ];
    }
}
