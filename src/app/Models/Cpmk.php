<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cpmk extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'mata_kuliah_id', 'code', 'description', 'bobot', 'sequence'];

    protected $casts = ['bobot' => 'decimal:2'];

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function cpls(): BelongsToMany
    {
        return $this->belongsToMany(Cpl::class, 'cpl_cpmk')
            ->withPivot('tenant_id')
            ->withPivotValue('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->id())
            ->withTimestamps();
    }

    /** pemetaan_cpmk_ik beserta bobotnya. */
    public function ikMappings(): HasMany
    {
        return $this->hasMany(PemetaanCpmkIk::class);
    }

    public function indikatorKinerjas(): BelongsToMany
    {
        return $this->belongsToMany(IndikatorKinerja::class, 'cpmk_ik')
            ->withPivot(['tenant_id', 'bobot'])
            ->withPivotValue('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->id())
            ->withTimestamps();
    }

    public function subCpmks(): HasMany
    {
        return $this->hasMany(SubCpmk::class)->orderBy('sequence');
    }
}
