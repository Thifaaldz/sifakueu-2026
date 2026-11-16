<?php

namespace App\Jobs\Concerns;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;

/**
 * Job latar belakang membawa identitas tenant (subbab 4.1.6): koneksi dialihkan ke basis data
 * tenant sebelum job berjalan dan dibersihkan setelahnya.
 */
trait RunsInTenant
{
    protected function inTenant(int $tenantId, callable $callback, ?int $actorId = null): mixed
    {
        $context = app(TenantContext::class);
        $previous = $context->get();

        if ($actorId && ! Auth::id()) {
            Auth::onceUsingId($actorId);
        }

        // Job sinkron pada tenant yang sama: jangan purge koneksi (bisa memutus transaksi berjalan).
        if ($context->id() === $tenantId) {
            return $callback();
        }

        $context->set(Tenant::query()->findOrFail($tenantId));

        try {
            return $callback();
        } finally {
            $previous ? $context->set($previous) : $context->clear();
        }
    }

    /**
     * Jalankan job di antrean, atau sinkron bila SIFAK_SYNC_JOBS=true (mis. tanpa queue worker).
     */
    public static function dispatchFlow(mixed ...$arguments): void
    {
        if (config('sifak_flow.sync_jobs')) {
            dispatch_sync(new static(...$arguments));

            return;
        }

        dispatch(new static(...$arguments))->afterCommit();
    }
}
