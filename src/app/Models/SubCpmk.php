<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubCpmk extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'cpmk_id', 'code', 'description', 'indikator', 'bobot', 'sequence'];

    protected $casts = ['bobot' => 'decimal:2'];

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(Cpmk::class);
    }

    public function pertemuans(): HasMany
    {
        return $this->hasMany(RpsPertemuan::class);
    }
}
