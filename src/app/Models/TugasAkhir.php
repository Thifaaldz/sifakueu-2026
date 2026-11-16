<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TugasAkhir extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'rumpun_ilmu_id', 'rumpun_score', 'rumpun_candidates', 'proposed_pembimbing_id', 'supervision_status', 'supervision_note', 'supervision_responded_at', 'compiled_pdf_file_id', 'compiled_docx_file_id', 'compiled_at', 'finalized_at',
        'mahasiswa_id',
        'program_studi_id',
        'pembimbing_1_id',
        'pembimbing_2_id',
        'judul',
        'judul_en',
        'topik',
        'keywords',
        'tahun_akademik_id',
        'semester_id',
        'status',
        'progress_percent',
        'final_document_version_id',
    ];

    protected $casts = [
        'keywords' => 'array',
        'progress_percent' => 'decimal:2',
        'rumpun_score' => 'decimal:2',
        'rumpun_candidates' => 'array',
        'supervision_responded_at' => 'datetime',
        'compiled_at' => 'datetime',
        'finalized_at' => 'datetime',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    public function pembimbing1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'pembimbing_1_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'pembimbing_2_id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TaDocument::class);
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(TaProgressLog::class);
    }

    public function revisionCycles(): HasMany
    {
        return $this->hasMany(RevisionCycle::class);
    }

    public function repositoryItem(): HasOne
    {
        return $this->hasOne(RepositoryItem::class);
    }

    public function finalDocumentVersion(): BelongsTo
    {
        return $this->belongsTo(TaDocumentVersion::class, 'final_document_version_id');
    }

    public function rumpunIlmu(): BelongsTo
    {
        return $this->belongsTo(RumpunIlmu::class);
    }

    public function proposedPembimbing(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'proposed_pembimbing_id');
    }

    public function compiledPdf(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'compiled_pdf_file_id');
    }

    public function compiledDocx(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'compiled_docx_file_id');
    }

    public function supervisionApproved(): bool
    {
        return $this->supervision_status === 'approved' || ($this->supervision_status === null && filled($this->pembimbing_1_id));
    }
}
