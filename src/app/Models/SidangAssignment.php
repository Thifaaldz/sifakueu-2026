<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SidangAssignment extends Model
{
    use BelongsToTenant;

    /** Penugasan yang masih berlaku (bukan yang tidak bersedia atau sudah diganti). */
    public const ACTIVE_STATUSES = ['recommended', 'approved', 'willing', 'assigned', 'confirmed'];

    protected $fillable = [
        'tenant_id', 'sidang_registration_id', 'dosen_id', 'role', 'recommendation_id', 'recommendation_score', 'recommendation_reason',
        'status', 'approval_status', 'approved_by', 'approved_at', 'willingness_status', 'contacted_by', 'contacted_at', 'responded_at',
        'response_note', 'assigned_by', 'assigned_at', 'justification',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'approved_at' => 'datetime',
        'contacted_at' => 'datetime',
        'responded_at' => 'datetime',
        'recommendation_score' => 'float',
    ];

    public function isExaminer(): bool
    {
        return str_starts_with((string) $this->role, 'PENGUJI');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(SidangRegistration::class, 'sidang_registration_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
