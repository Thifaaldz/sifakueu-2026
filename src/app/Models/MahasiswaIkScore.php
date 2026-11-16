<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * skor_ik_mahasiswa: capaian IK mahasiswa dari nilai KHS yang dipetakan melalui CPMK.
 */
class MahasiswaIkScore extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'mahasiswa_id', 'indikator_kinerja_id', 'score', 'calculated_at', 'payload'];

    protected $casts = ['score' => 'decimal:2', 'calculated_at' => 'datetime', 'payload' => 'array'];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function indikatorKinerja(): BelongsTo
    {
        return $this->belongsTo(IndikatorKinerja::class);
    }
}
