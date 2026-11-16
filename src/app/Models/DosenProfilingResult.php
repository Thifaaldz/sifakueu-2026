<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DosenProfilingResult extends Model
{
    use BelongsToTenant;

    public const CATEGORIES = [
        'rumpun' => 'Rumpun Ilmu',
        'mata_kuliah' => 'Mata Kuliah',
        'pembimbing' => 'Bidang Pembimbing TA',
        'penguji' => 'Bidang Penguji Sidang',
    ];

    protected $fillable = [
        'tenant_id',
        'dosen_id',
        'semester_id',
        'category',
        'target_type',
        'target_id',
        'target_name',
        'ranking',
        'score',
        'components',
        'evidence',
        'generated_at',
    ];

    protected $casts = [
        'components' => 'array',
        'evidence' => 'array',
        'score' => 'decimal:2',
        'generated_at' => 'datetime',
    ];

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
