<?php

namespace App\Listeners\Sifak;

use App\Events\Sifak\KrsKhsStored;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\Tenant;
use App\Services\Sifak\MonitoringEvaluationService;
use App\Services\Sifak\StudentProfileService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Event "KRS dan KHS tersimpan" memicu (Proposal Revisi 57, Gambar 4.13):
 * - M3: pemantauan studi (rule engine IPK, SKS lulus, dan status sempro);
 * - M6: profiling mahasiswa (capaian IK, CPL, dan keahlian).
 */
class HandleKrsKhsStored
{
    public function __construct(
        private readonly MonitoringEvaluationService $monitoring,
        private readonly StudentProfileService $profiles,
    ) {}

    public function handle(KrsKhsStored $event): void
    {
        $context = app(TenantContext::class);
        $previous = $context->get();

        if ($context->id() !== $event->tenantId) {
            $context->set(Tenant::query()->findOrFail($event->tenantId));
        }

        try {
            $mahasiswa = Mahasiswa::query()->find($event->mahasiswaId);
            $krs = Krs::query()->find($event->krsId);

            if (! $mahasiswa || ! $krs) {
                return;
            }

            $this->safely('M3 monitoring', fn () => $this->monitoring->evaluate($mahasiswa->fresh()));

            $this->safely('M6 profiling', fn () => $this->profiles->recalculate($mahasiswa->fresh()));
        } finally {
            if ($previous?->id !== $context->id()) {
                $previous ? $context->set($previous) : $context->clear();
            }
        }
    }

    private function safely(string $step, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            // Kegagalan satu modul tidak membatalkan data KRS/KHS yang sudah tersimpan.
            Log::error('SIFAK KRS/KHS event step failed', ['step' => $step, 'exception' => $exception]);
        }
    }
}
