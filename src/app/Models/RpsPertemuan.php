<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RpsPertemuan extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'rps_id',
        'sub_cpmk_id',
        'minggu_ke',
        'is_ujian',
        'tujuan_khusus',
        'pokok_bahasan',
        'materi',
        'indikator',
        'kriteria_penilaian',
        'bentuk_penilaian',
        'metode_pembelajaran',
        'pembelajaran_luring',
        'pembelajaran_daring',
        'pengalaman_belajar',
        'media',
        'referensi',
        'bobot',
    ];

    protected $casts = [
        'is_ujian' => 'boolean',
        'bobot' => 'decimal:2',
    ];

    public function rps(): BelongsTo
    {
        return $this->belongsTo(Rps::class);
    }

    public function subCpmk(): BelongsTo
    {
        return $this->belongsTo(SubCpmk::class);
    }
}
