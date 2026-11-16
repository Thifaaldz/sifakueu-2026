<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rps extends Model
{
    use BelongsToTenant;

    public const JENIS_OBE = 'obe';

    public const JENIS_REGULER = 'reguler';

    protected $table = 'rps';

    protected $fillable = [
        'tenant_id',
        'mata_kuliah_id',
        'kurikulum_id',
        'koordinator_dosen_id',
        'code',
        'jenis',
        'nama_mk_en',
        'deskripsi',
        'tujuan_umum',
        'bahan_kajian',
        'pustaka_utama',
        'pustaka_pendukung',
        'media_pembelajaran',
        'komponen_penilaian',
        'revisi',
        'tanggal_penyusunan',
        'status',
    ];

    protected $casts = [
        'bahan_kajian' => 'array',
        'pustaka_utama' => 'array',
        'pustaka_pendukung' => 'array',
        'media_pembelajaran' => 'array',
        'komponen_penilaian' => 'array',
        'tanggal_penyusunan' => 'date',
    ];

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class);
    }

    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'koordinator_dosen_id');
    }

    public function pertemuans(): HasMany
    {
        return $this->hasMany(RpsPertemuan::class)->orderBy('minggu_ke');
    }
}
