<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * pemetaan_cpmk_ik: CPMK dipetakan ke IK beserta bobotnya (ERD M6, Proposal Revisi 57).
 */
class PemetaanCpmkIk extends Model
{
    use BelongsToTenant;

    protected $table = 'cpmk_ik';

    protected $fillable = ['tenant_id', 'cpmk_id', 'indikator_kinerja_id', 'bobot'];

    protected $casts = ['bobot' => 'decimal:2'];

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(Cpmk::class);
    }

    public function indikatorKinerja(): BelongsTo
    {
        return $this->belongsTo(IndikatorKinerja::class);
    }
}
