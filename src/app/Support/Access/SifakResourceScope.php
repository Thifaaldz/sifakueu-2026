<?php

namespace App\Support\Access;

use App\Models\Alert;
use App\Models\AlertEscalation;
use App\Models\AlertFollowup;
use App\Models\BebanDosen;
use App\Models\Cpl;
use App\Models\DokumenTa;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\DosenLokasi;
use App\Models\DosenPendidikan;
use App\Models\DosenPengalamanIndustri;
use App\Models\DosenPreferensiMk;
use App\Models\DosenProfil;
use App\Models\DosenPublikasi;
use App\Models\DosenSertifikasi;
use App\Models\GeneratedLetter;
use App\Models\JenisSurat;
use App\Models\JadwalKuliah;
use App\Models\JadwalConflict;
use App\Models\JadwalHistory;
use App\Models\JadwalKonsultasi;
use App\Models\Keahlian;
use App\Models\KelasKuliah;
use App\Models\GraduateProfile;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\KrsValidationResult;
use App\Models\LetterArchive;
use App\Models\LetterAttachment;
use App\Models\LetterDistribution;
use App\Models\LetterNumber;
use App\Models\LetterRequestValue;
use App\Models\LetterVerification;
use App\Models\LetterVerificationToken;
use App\Models\Mahasiswa;
use App\Models\MahasiswaCertification;
use App\Models\MahasiswaCplScore;
use App\Models\MahasiswaGraduateProfileScore;
use App\Models\MahasiswaInterest;
use App\Models\MahasiswaMbkm;
use App\Models\MahasiswaOrganization;
use App\Models\MahasiswaPloScore;
use App\Models\MahasiswaPortfolio;
use App\Models\MahasiswaProfile;
use App\Models\MatriksKesesuaian;
use App\Models\MataKuliah;
use App\Models\MonitoringIndicatorResult;
use App\Models\MonitoringOverride;
use App\Models\MonitoringRule;
use App\Models\MonitoringSnapshot;
use App\Models\CompetencyGap;
use App\Models\RecommendationHistory;
use App\Models\StudentRecommendation;
use App\Models\PendaftaranSidang;
use App\Models\Plo;
use App\Models\PenawaranMataKuliah;
use App\Models\PeriodeKrs;
use App\Models\PlottingDosen;
use App\Models\ProgramStudi;
use App\Models\RekomendasiPengampu;
use App\Models\RiwayatMengajar;
use App\Models\RepositoryItem;
use App\Models\RevisionCycle;
use App\Models\SidangAssignment;
use App\Models\SidangFile;
use App\Models\SidangMinute;
use App\Models\SidangRegistration;
use App\Models\SidangRequirement;
use App\Models\SidangResult;
use App\Models\SidangRevision;
use App\Models\SidangRubric;
use App\Models\SidangSchedule;
use App\Models\SidangScore;
use App\Models\SidangType;
use App\Models\Surat;
use App\Models\SuratApproval;
use App\Models\TaApproval;
use App\Models\TaComment;
use App\Models\TaDocument;
use App\Models\TaDocumentVersion;
use App\Models\TaProgressLog;
use App\Models\TaReview;
use App\Models\TaSection;
use App\Models\TugasAkhir;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class SifakResourceScope
{
    /**
     * @var array<string, array<int, string>>
     */
    private static array $columnCache = [];

    public static function apply(Builder $query, ?string $model): Builder
    {
        $user = auth()->user();
        $panelId = Filament::getCurrentPanel()?->getId();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($panelId === 'super-admin') {
            return $query;
        }

        if (in_array($panelId, ['admin', 'pimpinan'], true)) {
            return self::forAcademicUnit($query, $model, $user);
        }

        return match ($panelId) {
            'mahasiswa' => self::forMahasiswaPanel($query, $model, $user->id),
            'dosen' => self::forDosenPanel($query, $model, $user),
            default => $query,
        };
    }

    private static function forMahasiswaPanel(Builder $query, ?string $model, int $userId): Builder
    {
        $mahasiswaId = self::mahasiswaIdForUser($userId);

        return match ($model) {
            Mahasiswa::class => $query->where('user_id', $userId),
            Krs::class,
            PendaftaranSidang::class,
            DokumenTa::class,
            MonitoringSnapshot::class,
            MonitoringOverride::class,
            MahasiswaProfile::class,
            MahasiswaInterest::class,
            MahasiswaCertification::class,
            MahasiswaPortfolio::class,
            MahasiswaOrganization::class,
            MahasiswaMbkm::class,
            MahasiswaCplScore::class,
            \App\Models\MahasiswaIkScore::class,
            MahasiswaPloScore::class,
            MahasiswaGraduateProfileScore::class,
            CompetencyGap::class,
            StudentRecommendation::class,
            RecommendationHistory::class,
            Alert::class => $mahasiswaId ? $query->where('mahasiswa_id', $mahasiswaId) : $query->whereRaw('1 = 0'),
            MonitoringIndicatorResult::class => $mahasiswaId ? $query->whereHas('snapshot', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            AlertFollowup::class,
            AlertEscalation::class => $mahasiswaId ? $query->whereHas('alert', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            MonitoringRule::class => $query->where('active', true),
            Cpl::class,
            Plo::class,
            GraduateProfile::class => $query,
            KrsDetail::class,
            KrsValidationResult::class => $mahasiswaId ? $query->whereHas('krs', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            JenisSurat::class => $query->where('is_active', true),
            Surat::class => $query->where('requester_id', $userId),
            SuratApproval::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $userId)),
            LetterRequestValue::class,
            LetterAttachment::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $userId)),
            LetterVerification::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $userId)),
            LetterNumber::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $userId)),
            GeneratedLetter::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $userId)),
            LetterDistribution::class,
            LetterArchive::class => $query->whereHas('generatedLetter.surat', fn (Builder $builder) => $builder->where('requester_id', $userId)),
            LetterVerificationToken::class => $query->whereHas('generatedLetter.surat', fn (Builder $builder) => $builder->where('requester_id', $userId)),
            PenawaranMataKuliah::class => $mahasiswaId
                ? $query->whereHas('programStudi.mahasiswas', fn (Builder $builder) => $builder->where('mahasiswas.id', $mahasiswaId))
                : $query->whereRaw('1 = 0'),
            KelasKuliah::class => $mahasiswaId
                ? $query->whereHas('krsDetails.krs', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId))
                : $query->whereRaw('1 = 0'),
            JadwalHistory::class => $mahasiswaId
                ? $query->whereHas('jadwalKuliah.kelasKuliah.krsDetails.krs', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId))
                : $query->whereRaw('1 = 0'),
            JadwalKuliah::class,
            MataKuliah::class,
            Dosen::class => $query,
            JadwalKonsultasi::class => $query->whereHas('dosen', fn (Builder $builder) => $builder->where('status', 'active')),
            DosenLokasi::class => $query->whereRaw('1 = 0'),
            TugasAkhir::class => $mahasiswaId ? $query->where('mahasiswa_id', $mahasiswaId) : $query->whereRaw('1 = 0'),
            SidangRegistration::class => $mahasiswaId ? $query->where('mahasiswa_id', $mahasiswaId) : $query->whereRaw('1 = 0'),
            SidangAssignment::class,
            SidangSchedule::class,
            SidangResult::class,
            SidangRevision::class,
            SidangMinute::class,
            SidangFile::class,
            SidangScore::class => $mahasiswaId ? $query->whereHas('registration', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            SidangType::class,
            SidangRequirement::class,
            SidangRubric::class => $query,
            RevisionCycle::class,
            TaProgressLog::class,
            RepositoryItem::class => $mahasiswaId ? $query->whereHas('tugasAkhir', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            TaDocument::class => $mahasiswaId ? $query->whereHas('tugasAkhir', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            TaDocumentVersion::class => $mahasiswaId ? $query->whereHas('document.tugasAkhir', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            TaReview::class,
            TaComment::class => $mahasiswaId ? $query->whereHas('version.document.tugasAkhir', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            TaApproval::class => $mahasiswaId ? $query->whereHas('document.tugasAkhir', fn (Builder $builder) => $builder->where('mahasiswa_id', $mahasiswaId)) : $query->whereRaw('1 = 0'),
            TaSection::class => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    private static function forDosenPanel(Builder $query, ?string $model, $user): Builder
    {
        $dosenId = self::dosenIdForUser($user->id);

        if (! $dosenId) {
            return $query->whereRaw('1 = 0');
        }

        $assignedMahasiswaIds = PendaftaranSidang::query()
            ->where(function (Builder $builder) use ($dosenId) {
                $builder
                    ->where('pembimbing_id', $dosenId)
                    ->orWhere('penguji_1_id', $dosenId)
                    ->orWhere('penguji_2_id', $dosenId);
            })
            ->pluck('mahasiswa_id')
            ->merge(SidangRegistration::query()
                ->whereHas('assignments', fn (Builder $builder) => $builder->where('dosen_id', $dosenId))
                ->pluck('mahasiswa_id'))
            ->unique()
            ->values()
            ->all();

        return match ($model) {
            Dosen::class => $query->where('user_id', $user->id),
            Keahlian::class,
            MataKuliah::class => $query,
            JadwalKuliah::class => $query->where('dosen_id', $dosenId),
            KrsDetail::class,
            KrsValidationResult::class => $user->hasRole('dosen_pa')
                ? $query
                : $query->whereHas('krs', fn (Builder $builder) => $builder->whereIn('mahasiswa_id', $assignedMahasiswaIds)),
            PenawaranMataKuliah::class,
            PeriodeKrs::class => $query,
            KelasKuliah::class => $query->whereHas('plottingDosens', fn (Builder $builder) => $builder->where('dosen_id', $dosenId)),
            PlottingDosen::class => $query->where('dosen_id', $dosenId),
            JadwalHistory::class,
            JadwalConflict::class => $query->whereHas('jadwalKuliah', fn (Builder $builder) => $builder->where('dosen_id', $dosenId)),
            DosenProfil::class,
            DosenPendidikan::class,
            DosenSertifikasi::class,
            DosenPublikasi::class,
            DosenPengalamanIndustri::class,
            RiwayatMengajar::class,
            DosenPreferensiMk::class,
            BebanDosen::class,
            MatriksKesesuaian::class,
            RekomendasiPengampu::class,
            JadwalKonsultasi::class,
            DosenLokasi::class => $query->where('dosen_id', $dosenId),
            PendaftaranSidang::class => $query->where(function (Builder $builder) use ($dosenId) {
                $builder
                    ->where('pembimbing_id', $dosenId)
                    ->orWhere('penguji_1_id', $dosenId)
                    ->orWhere('penguji_2_id', $dosenId);
            }),
            SidangRegistration::class => $query->whereHas('assignments', fn (Builder $builder) => $builder->where('dosen_id', $dosenId)),
            SidangAssignment::class,
            SidangSchedule::class,
            SidangResult::class,
            SidangRevision::class,
            SidangMinute::class,
            SidangFile::class => $query->whereHas('registration.assignments', fn (Builder $builder) => $builder->where('dosen_id', $dosenId)),
            SidangScore::class => $query->where(function (Builder $builder) use ($dosenId) {
                $builder->where('examiner_id', $dosenId)
                    ->orWhereHas('registration.assignments', fn (Builder $assignmentQuery) => $assignmentQuery->where('dosen_id', $dosenId));
            }),
            SidangType::class,
            SidangRequirement::class,
            SidangRubric::class => $query,
            DokumenTa::class => $query->whereIn('mahasiswa_id', $assignedMahasiswaIds),
            Mahasiswa::class => $user->hasRole('dosen_pa')
                ? $query
                : $query->whereIn('id', $assignedMahasiswaIds),
            Krs::class => $user->hasRole('dosen_pa')
                ? $query
                : $query->whereRaw('1 = 0'),
            JenisSurat::class => $query->where('is_active', true),
            Surat::class => $query->where('requester_id', $user->id),
            SuratApproval::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $user->id)),
            LetterRequestValue::class,
            LetterAttachment::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $user->id)),
            LetterVerification::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $user->id)),
            LetterNumber::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $user->id)),
            GeneratedLetter::class => $query->whereHas('surat', fn (Builder $builder) => $builder->where('requester_id', $user->id)),
            LetterDistribution::class,
            LetterArchive::class => $query->whereHas('generatedLetter.surat', fn (Builder $builder) => $builder->where('requester_id', $user->id)),
            LetterVerificationToken::class => $query->whereHas('generatedLetter.surat', fn (Builder $builder) => $builder->where('requester_id', $user->id)),
            Alert::class => $user->hasRole('dosen_pa')
                ? $query
                : $query->where(function (Builder $builder) use ($user, $assignedMahasiswaIds) {
                    $builder
                        ->where('assigned_to', $user->id)
                        ->orWhereIn('mahasiswa_id', $assignedMahasiswaIds);
                }),
            MonitoringSnapshot::class,
            MonitoringOverride::class,
            MahasiswaProfile::class,
            MahasiswaInterest::class,
            MahasiswaCertification::class,
            MahasiswaPortfolio::class,
            MahasiswaOrganization::class,
            MahasiswaMbkm::class,
            MahasiswaCplScore::class,
            \App\Models\MahasiswaIkScore::class,
            MahasiswaPloScore::class,
            MahasiswaGraduateProfileScore::class,
            CompetencyGap::class,
            StudentRecommendation::class,
            RecommendationHistory::class => $user->hasRole('dosen_pa')
                ? $query
                : $query->whereIn('mahasiswa_id', $assignedMahasiswaIds),
            MonitoringIndicatorResult::class => $user->hasRole('dosen_pa')
                ? $query
                : $query->whereHas('snapshot', fn (Builder $builder) => $builder->whereIn('mahasiswa_id', $assignedMahasiswaIds)),
            AlertFollowup::class,
            AlertEscalation::class => $user->hasRole('dosen_pa')
                ? $query
                : $query->whereHas('alert', fn (Builder $builder) => $builder
                    ->where('assigned_to', $user->id)
                    ->orWhereIn('mahasiswa_id', $assignedMahasiswaIds)),
            MonitoringRule::class => $query->where('active', true),
            Cpl::class,
            Plo::class,
            GraduateProfile::class => $query,
            TugasAkhir::class => $query->where(function (Builder $builder) use ($dosenId) {
                // Termasuk permohonan pembimbingan yang menunggu acc dosen ini (M7, Gambar 4.16).
                $builder->where('pembimbing_1_id', $dosenId)->orWhere('pembimbing_2_id', $dosenId)
                    ->orWhere(fn (Builder $pending) => $pending->where('proposed_pembimbing_id', $dosenId)->where('supervision_status', 'pending'));
            }),
            RevisionCycle::class,
            TaProgressLog::class,
            RepositoryItem::class => $query->whereHas('tugasAkhir', fn (Builder $builder) => $builder
                ->where('pembimbing_1_id', $dosenId)
                ->orWhere('pembimbing_2_id', $dosenId)),
            TaDocument::class => $query->whereHas('tugasAkhir', fn (Builder $builder) => $builder
                ->where('pembimbing_1_id', $dosenId)
                ->orWhere('pembimbing_2_id', $dosenId)),
            TaDocumentVersion::class => $query->whereHas('document.tugasAkhir', fn (Builder $builder) => $builder
                ->where('pembimbing_1_id', $dosenId)
                ->orWhere('pembimbing_2_id', $dosenId)),
            TaReview::class,
            TaComment::class => $query->whereHas('version.document.tugasAkhir', fn (Builder $builder) => $builder
                ->where('pembimbing_1_id', $dosenId)
                ->orWhere('pembimbing_2_id', $dosenId)),
            TaApproval::class => $query->whereHas('document.tugasAkhir', fn (Builder $builder) => $builder
                ->where('pembimbing_1_id', $dosenId)
                ->orWhere('pembimbing_2_id', $dosenId)),
            TaSection::class => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Tenant = universitas. User yang terikat fakultas/prodi hanya melihat data
     * unitnya; user tanpa unit (Admin Universitas) melihat seluruh universitas.
     * Data dengan prodi/fakultas kosong dianggap berlaku lintas unit.
     */
    private static function forAcademicUnit(Builder $query, ?string $model, User $user): Builder
    {
        $prodiIds = $user->scopedProgramStudiIds();

        if ($prodiIds === null || ! $model) {
            return $query;
        }

        $fakultasIds = $user->scopedFakultasIds() ?? [];
        $table = $query->getModel()->getTable();
        $columns = self::columnsFor($query);

        $dosenInUnit = fn () => Dosen::query()->select('id')->where(fn (Builder $builder) => $builder
            ->whereIn('program_studi_id', $prodiIds)
            ->orWhereNull('program_studi_id'));
        $mahasiswaInUnit = fn () => Mahasiswa::query()->select('id')->whereIn('program_studi_id', $prodiIds);

        return match (true) {
            $model === Fakultas::class => $query->whereIn($table . '.id', $fakultasIds),
            $model === ProgramStudi::class => $query->whereIn($table . '.id', $prodiIds),
            $model === User::class => $query->where(fn (Builder $builder) => $builder
                ->whereIn($table . '.program_studi_id', $prodiIds)
                ->orWhere(fn (Builder $unit) => $unit->whereNull($table . '.program_studi_id')->whereIn($table . '.fakultas_id', $fakultasIds))
                ->orWhereIn($table . '.id', Mahasiswa::query()->select('user_id')->whereNotNull('user_id')->whereIn('program_studi_id', $prodiIds))
                ->orWhereIn($table . '.id', Dosen::query()->select('user_id')->whereNotNull('user_id')->whereIn('program_studi_id', $prodiIds))),
            in_array('program_studi_id', $columns, true) => $query->where(fn (Builder $builder) => $builder
                ->whereIn($table . '.program_studi_id', $prodiIds)
                ->orWhereNull($table . '.program_studi_id')),
            in_array('mahasiswa_id', $columns, true) => $query->whereIn($table . '.mahasiswa_id', $mahasiswaInUnit()),
            in_array('dosen_id', $columns, true) => $query->whereIn($table . '.dosen_id', $dosenInUnit()),
            in_array('fakultas_id', $columns, true) => $query->where(fn (Builder $builder) => $builder
                ->whereIn($table . '.fakultas_id', $fakultasIds)
                ->orWhereNull($table . '.fakultas_id')),
            default => $query,
        };
    }

    /**
     * @return array<int, string>
     */
    private static function columnsFor(Builder $query): array
    {
        $model = $query->getModel();
        $key = ($model->getConnectionName() ?? 'default') . '.' . $model->getConnection()->getDatabaseName() . '.' . $model->getTable();

        return self::$columnCache[$key] ??= Schema::connection($model->getConnectionName())->getColumnListing($model->getTable());
    }

    private static function mahasiswaIdForUser(int $userId): ?int
    {
        return Mahasiswa::query()->where('user_id', $userId)->value('id');
    }

    private static function dosenIdForUser(int $userId): ?int
    {
        return Dosen::query()->where('user_id', $userId)->value('id');
    }
}
