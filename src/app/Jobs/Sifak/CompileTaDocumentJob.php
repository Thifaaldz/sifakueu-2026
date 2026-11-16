<?php

namespace App\Jobs\Sifak;

use App\Jobs\Concerns\RunsInTenant;
use App\Models\TugasAkhir;
use App\Services\Sifak\TaFinalizationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * M7 — job latar belakang: kompilasi dokumen utuh PDF/DOCX sesuai template tenant (Gambar 4.16).
 */
class CompileTaDocumentJob implements ShouldQueue
{
    use Queueable;
    use RunsInTenant;

    public int $tries = 2;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $tugasAkhirId,
        public readonly ?int $actorId = null,
    ) {}

    public function handle(TaFinalizationService $finalization): void
    {
        $this->inTenant($this->tenantId, function () use ($finalization) {
            $finalization->compile(TugasAkhir::query()->findOrFail($this->tugasAkhirId));
        }, $this->actorId);
    }

    public function failed(Throwable $exception): void
    {
        $this->inTenant($this->tenantId, function () {
            TugasAkhir::query()->whereKey($this->tugasAkhirId)->where('status', 'compiling')->update(['status' => 'ready_for_finalization']);
        });
    }
}
