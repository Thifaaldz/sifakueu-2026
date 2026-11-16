<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Indikator kinerja (IK): ukuran capaian yang menjabarkan satu CPL (Proposal Revisi 57).
 */
class IndikatorKinerja extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'cpl_id', 'code', 'description', 'bobot', 'sequence'];

    protected $casts = ['bobot' => 'decimal:2'];

    public function cpl(): BelongsTo
    {
        return $this->belongsTo(Cpl::class);
    }

    /** pemetaan_cpmk_ik */
    public function cpmkMappings(): HasMany
    {
        return $this->hasMany(PemetaanCpmkIk::class);
    }

    public function cpmks(): BelongsToMany
    {
        return $this->belongsToMany(Cpmk::class, 'cpmk_ik')->withPivot(['tenant_id', 'bobot'])->withTimestamps();
    }

    public function scores(): HasMany
    {
        return $this->hasMany(MahasiswaIkScore::class);
    }
}
