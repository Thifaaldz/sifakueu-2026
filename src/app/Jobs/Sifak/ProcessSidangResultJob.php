<?php

namespace App\Jobs\Sifak;

use App\Jobs\Concerns\RunsInTenant;
use App\Models\SidangRegistration;
use App\Services\Sifak\SidangOutcomeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * M1 — job latar belakang setelah hasil sidang diinput: berita acara PDF, status studi, arsip TA (M7).
 */
class ProcessSidangResultJob implements ShouldQueue
{
    use Queueable;
    use RunsInTenant;

    public int $tries = 3;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $registrationId,
        public readonly ?int $actorId = null,
    ) {}

    public function handle(SidangOutcomeService $outcomes): void
    {
        $this->inTenant($this->tenantId, function () use ($outcomes) {
            $outcomes->process(SidangRegistration::query()->findOrFail($this->registrationId));
        }, $this->actorId);
    }
}
