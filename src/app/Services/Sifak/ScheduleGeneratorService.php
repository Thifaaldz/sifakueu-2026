<?php

namespace App\Services\Sifak;

use App\Models\JadwalKuliah;
use App\Models\KelasKuliah;
use App\Models\PlottingDosen;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * M4 — penyusunan jadwal kuliah (fitur pendukung, di luar alur proposal Revisi 61):
 * peminat dihitung -> rekomendasi Top-N dosen (M5) -> Admin Fakultas memplot dosen pengampu ->
 * sistem menyusun jadwal dan mengalokasikan ruang berdasarkan aturan kendala -> bila masih ada
 * bentrok (dosen, ruang, mahasiswa) Admin Fakultas menyesuaikan manual -> jadwal ditetapkan dan
 * notifikasi dikirim.
 */
class ScheduleGeneratorService
{
    public function __construct(
        private readonly ScheduleConflictService $conflicts,
        private readonly ScheduleService $schedules,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Susun draf jadwal untuk seluruh kelas yang dosen pengampunya sudah diplot.
     *
     * @return array{created: int, clear: int, conflict: int, skipped: list<string>}
     */
    public function generate(Semester $semester): array
    {
        $rooms = Ruangan::query()
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', 'active'))
            ->orderBy('capacity')
            ->get();

        $summary = ['created' => 0, 'clear' => 0, 'conflict' => 0, 'skipped' => []];

        KelasKuliah::query()
            ->with(['penawaranMataKuliah.mataKuliah', 'plottingDosens'])
            ->whereHas('penawaranMataKuliah', fn ($query) => $query->where('semester_id', $semester->id))
            ->whereDoesntHave('jadwalKuliahs', fn ($query) => $query->whereNotIn('status', ['cancelled']))
            ->orderByDesc('jumlah_peserta')
            ->get()
            ->each(function (KelasKuliah $kelas) use ($semester, $rooms, &$summary) {
                $plotting = $kelas->plottingDosens
                    ->where('status', 'assigned')
                    ->sortBy(fn (PlottingDosen $plotting) => $plotting->role_pengampu === 'utama' ? 0 : 1)
                    ->first();

                if (! $plotting) {
                    $summary['skipped'][] = $kelas->kode_kelas . ' (dosen pengampu belum diplot)';

                    return;
                }

                $schedule = $this->placeClass($kelas, $plotting, $semester, $rooms);
                $summary['created']++;
                $schedule->conflict_status === 'clear' ? $summary['clear']++ : $summary['conflict']++;
            });

        $this->audit->record('SCHEDULE_GENERATED', 'M4', $semester, [], $summary);

        return $summary;
    }

    /**
     * Tetapkan seluruh jadwal draf semester. Ditolak bila masih ada bentrok yang belum disesuaikan.
     */
    public function finalizeSemester(Semester $semester): int
    {
        $drafts = JadwalKuliah::query()
            ->where('semester_id', $semester->id)
            ->whereIn('status', ['draft', 'planned', 'rescheduled'])
            ->get();

        $blocked = $drafts->filter(fn (JadwalKuliah $jadwal) => $this->conflicts->detect($jadwal)->where('severity', 'error')->isNotEmpty());

        if ($blocked->isNotEmpty()) {
            throw ValidationException::withMessages([
                'jadwal' => 'Masih ada ' . $blocked->count() . ' jadwal bentrok (dosen/ruang/mahasiswa). Sesuaikan secara manual sebelum menetapkan jadwal.',
            ]);
        }

        $drafts->each(fn (JadwalKuliah $jadwal) => $this->schedules->finalize($jadwal));

        return $drafts->count();
    }

    private function placeClass(KelasKuliah $kelas, PlottingDosen $plotting, Semester $semester, Collection $rooms): JadwalKuliah
    {
        $config = config('sifak_flow.m4');
        $mataKuliah = $kelas->penawaranMataKuliah?->mataKuliah;
        $minutes = max(1, (int) ($mataKuliah?->sks ?? 2)) * (int) $config['minutes_per_sks'];
        $participants = max((int) $kelas->jumlah_peserta, (int) $kelas->penawaranMataKuliah?->jumlah_peminat / max(1, $kelas->penawaranMataKuliah?->kelasKuliahs()->count() ?? 1));
        $candidateRooms = $rooms->filter(fn (Ruangan $room) => (int) $room->capacity >= $participants)->values();
        $candidateRooms = $candidateRooms->isNotEmpty() ? $candidateRooms : $rooms->sortByDesc('capacity')->values();

        $schedule = JadwalKuliah::create([
            'tenant_id' => $kelas->tenant_id,
            'semester_id' => $semester->id,
            'kelas_kuliah_id' => $kelas->id,
            'mata_kuliah_id' => $mataKuliah?->id,
            'dosen_id' => $plotting->dosen_id,
            'ruangan_id' => $candidateRooms->first()?->id,
            'academic_year' => $semester->tahunAkademik?->code,
            'term' => $semester->name,
            'day_of_week' => $config['schedule_days'][0],
            'starts_at' => $config['schedule_start_times'][0],
            'ends_at' => Carbon::parse($config['schedule_start_times'][0])->addMinutes($minutes)->format('H:i'),
            'mode' => 'onsite',
            'status' => 'draft',
            'created_by' => Auth::id(),
            'conflict_status' => 'pending',
        ]);

        $best = null;

        foreach ($config['schedule_days'] as $day) {
            foreach ($config['schedule_start_times'] as $start) {
                foreach ($candidateRooms->isNotEmpty() ? $candidateRooms : collect([null]) as $room) {
                    $schedule->fill([
                        'day_of_week' => $day,
                        'starts_at' => $start,
                        'ends_at' => Carbon::parse($start)->addMinutes($minutes)->format('H:i'),
                        'ruangan_id' => $room?->id,
                    ]);

                    $count = $this->conflicts->detect($schedule, persist: false)->count();

                    if ($best === null || $count < $best['count']) {
                        $best = ['count' => $count, 'day' => $day, 'start' => $start, 'room' => $room?->id];
                    }

                    if ($count === 0) {
                        break 3;
                    }
                }
            }
        }

        $schedule->fill([
            'day_of_week' => $best['day'],
            'starts_at' => $best['start'],
            'ends_at' => Carbon::parse($best['start'])->addMinutes($minutes)->format('H:i'),
            'ruangan_id' => $best['room'],
        ])->save();

        // Simpan konflik yang tersisa agar Admin Fakultas dapat menyesuaikan manual.
        $this->conflicts->detect($schedule->fresh());

        return $schedule->fresh();
    }
}
