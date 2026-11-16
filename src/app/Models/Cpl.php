<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cpl extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'kurikulum_id', 'code', 'name', 'description', 'category', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class);
    }

    public function mataKuliahMappings(): HasMany
    {
        return $this->hasMany(PemetaanMkCpl::class);
    }

    public function ploMappings(): HasMany
    {
        return $this->hasMany(PemetaanCplPlo::class);
    }

    /** Satu CPL terdiri atas beberapa indikator kinerja (IK). */
    public function indikatorKinerjas(): HasMany
    {
        return $this->hasMany(IndikatorKinerja::class)->orderBy('sequence');
    }

    public function cpmks(): BelongsToMany
    {
        return $this->belongsToMany(Cpmk::class, 'cpl_cpmk')
            ->withPivot('tenant_id')
            ->withPivotValue('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->id())
            ->withTimestamps();
    }
}
