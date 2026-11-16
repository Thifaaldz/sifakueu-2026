<?php

namespace App\Jobs\Sifak;

use App\Jobs\Concerns\RunsInTenant;
use App\Models\Surat;
use App\Models\User;
use App\Services\Sifak\LetterWorkflowService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * M2 — job latar belakang (Gambar 4.11): surat PDF dengan QR code verifikasi dibuat,
 * surat diarsipkan, dan notifikasi dikirim ke pemohon.
 */
class GenerateLetterDocumentJob implements ShouldQueue
{
    use Queueable;
    use RunsInTenant;

    public int $tries = 3;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $suratId,
        public readonly ?int $actorId = null,
    ) {}

    public function handle(LetterWorkflowService $letters): void
    {
        $this->inTenant($this->tenantId, function () use ($letters) {
            $surat = Surat::query()->findOrFail($this->suratId);

            if (in_array($surat->status, [LetterWorkflowService::STATUS_ARCHIVED, LetterWorkflowService::STATUS_DISTRIBUTED], true)) {
                return;
            }

            $actor = ($this->actorId ? User::query()->find($this->actorId) : null) ?? $surat->requester;
            $letters->produceAndArchive($surat, $actor);
        }, $this->actorId);
    }
}
