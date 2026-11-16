<?php

namespace App\Services\Sifak;

use App\Events\Sifak\KrsKhsStored;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PenawaranMataKuliah;
use App\Models\Semester;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\File\FileService;
use App\Support\Siakad\KrsKhsExtractor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * M4 — unggah KRS dan KHS hasil unduhan SIAKAD (Gambar 4.13).
 *
 * 1. Sistem memeriksa jenis dan ukuran berkas; tidak valid -> ditolak dengan pesan kesalahan.
 * 2. Ekstraksi data: NIM, semester, mata kuliah, SKS, dan nilai.
 * 3. Validasi: NIM sesuai akun, mata kuliah terdaftar pada kurikulum tenant, total SKS sesuai.
 *    Tidak sesuai -> ditolak disertai alasan sehingga mahasiswa mengunggah ulang.
 * 4. Data KRS dan nilai disimpan ke basis data tenant; berkas ke penyimpanan tenant.
 * 5. Event "KRS dan KHS tersimpan" memicu M3, M4 (penjadwalan), dan M6.
 */
class KrsKhsUploadService
{
    public function __construct(
        private readonly KrsKhsExtractor $extractor,
        private readonly FileService $files,
        private readonly AuditService $audit,
    ) {}

    public function upload(Mahasiswa $mahasiswa, Semester $semester, UploadedFile $krsFile, ?UploadedFile $khsFile = null): Krs
    {
        // 1. Pemeriksaan jenis dan ukuran berkas.
        $this->checkFile($krsFile, 'krs_file');

        if ($khsFile) {
            $this->checkFile($khsFile, 'khs_file');
        }

        // 2. Ekstraksi data.
        $krsData = $this->extractor->extract($krsFile->getRealPath(), $krsFile->getClientOriginalExtension());
        $khsData = $khsFile ? $this->extractor->extract($khsFile->getRealPath(), $khsFile->getClientOriginalExtension()) : null;

        // 3. Validasi kesesuaian dengan akun dan kurikulum tenant.
        $courses = $this->validateData($mahasiswa, $krsData, $khsData);

        // 4. Simpan data dan berkas.
        $krs = DB::transaction(function () use ($mahasiswa, $semester, $krsFile, $khsFile, $krsData, $khsData, $courses) {
            $krs = Krs::query()->firstOrNew([
                'tenant_id' => $mahasiswa->tenant_id,
                'mahasiswa_id' => $mahasiswa->id,
                'semester_id' => $semester->id,
            ]);
            $old = $krs->exists ? $krs->toArray() : [];

            $krs->fill([
                'tahun_akademik_id' => $semester->tahun_akademik_id,
                'academic_year' => $semester->tahunAkademik?->code ?? (string) now()->year,
                'term' => $semester->name,
                'status' => 'final',
                'source' => 'siakad_upload',
                'submitted_at' => now(),
                'finalized_at' => now(),
                'finalized_by' => Auth::id(),
                'total_sks' => $courses->sum('sks'),
                'ips' => $khsData['ips'] ?? $this->ips($courses),
                'extracted_payload' => ['krs' => $krsData, 'khs' => $khsData],
                'validation_notes' => [['code' => 'SIAKAD_UPLOAD', 'severity' => 'info', 'passed' => true, 'message' => 'KRS/KHS SIAKAD tervalidasi.']],
            ])->save();

            $krsStored = $this->files->upload($krsFile, 'krs', $krs, ['directory' => $mahasiswa->nim . '/' . $semester->code, 'status' => 'active', 'extensions' => $this->extensions(), 'max_kb' => $this->maxKb()]);
            $khsStored = $khsFile ? $this->files->upload($khsFile, 'krs', $krs, ['directory' => $mahasiswa->nim . '/' . $semester->code, 'status' => 'active', 'extensions' => $this->extensions(), 'max_kb' => $this->maxKb()]) : null;
            $krs->update(['krs_file_id' => $krsStored->id, 'khs_file_id' => $khsStored?->id ?? $krs->khs_file_id]);

            $keepIds = [];
            foreach ($courses as $course) {
                $offeringId = PenawaranMataKuliah::query()
                    ->where('semester_id', $semester->id)
                    ->where('mata_kuliah_id', $course['mata_kuliah_id'])
                    ->value('id');

                $detail = KrsDetail::updateOrCreate(
                    ['tenant_id' => $krs->tenant_id, 'krs_id' => $krs->id, 'mata_kuliah_id' => $course['mata_kuliah_id']],
                    [
                        'penawaran_mata_kuliah_id' => $offeringId,
                        'sks' => $course['sks'],
                        'status' => 'approved',
                        'validation_status' => 'valid',
                        'validation_note' => null,
                        'final_grade' => $course['grade'],
                        'final_score' => $course['score'],
                        'passed_at' => $course['grade'] && in_array($course['grade'], $this->passingGrades(), true) ? now() : null,
                    ]
                );
                $keepIds[] = $detail->id;
            }

            $krs->details()->whereNotIn('id', $keepIds)->delete();
            $this->refreshStudentAcademicRecord($mahasiswa, $krsData, $khsData);
            $this->audit->record('KRS_KHS_UPLOADED', 'M4', $krs, $old, $krs->fresh()->toArray());

            return $krs->fresh('details');
        });

        // 5. Event pemicu M3, M4, dan M6.
        event(new KrsKhsStored($mahasiswa->tenant_id, $mahasiswa->id, $krs->id));

        return $krs;
    }

    private function checkFile(UploadedFile $file, string $field): void
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, $this->extensions(), true)) {
            throw ValidationException::withMessages([$field => 'Berkas ditolak: jenis berkas harus ' . implode(', ', $this->extensions()) . '.']);
        }

        if (($file->getSize() ?: 0) > $this->maxKb() * 1024) {
            throw ValidationException::withMessages([$field => 'Berkas ditolak: ukuran melebihi ' . $this->maxKb() . ' KB.']);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([$field => 'Berkas ditolak: unggahan rusak atau tidak lengkap.']);
        }
    }

    /**
     * @return Collection<int, array{mata_kuliah_id: int, code: string, sks: int, grade: ?string, score: ?float}>
     */
    private function validateData(Mahasiswa $mahasiswa, array $krsData, ?array $khsData): Collection
    {
        $errors = [];

        if ($krsData['courses'] === []) {
            $errors[] = 'Data mata kuliah tidak dapat diekstraksi dari berkas KRS. Unggah berkas asli SIAKAD (PDF teks) atau ekspor CSV/XLSX.';
        }

        foreach (array_filter(['KRS' => $krsData, 'KHS' => $khsData]) as $label => $data) {
            if (blank($data['nim'])) {
                $errors[] = "NIM tidak ditemukan pada berkas {$label}.";
            } elseif ((string) $data['nim'] !== (string) $mahasiswa->nim) {
                $errors[] = "NIM pada berkas {$label} ({$data['nim']}) tidak sesuai dengan akun ({$mahasiswa->nim}).";
            }
        }

        $curriculum = MataKuliah::query()
            ->where(fn ($query) => $query->whereNull('program_studi_id')->orWhere('program_studi_id', $mahasiswa->program_studi_id))
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', 'active'))
            ->get(['id', 'code', 'sks'])
            ->keyBy(fn (MataKuliah $mataKuliah) => strtoupper(preg_replace('/[\s-]+/', '', (string) $mataKuliah->code)));

        $grades = collect($khsData['courses'] ?? [])->keyBy('code');
        $courses = collect();

        foreach ($krsData['courses'] as $course) {
            $mataKuliah = $curriculum->get($course['code']);

            if (! $mataKuliah) {
                $errors[] = "Mata kuliah {$course['code']} " . ($course['name'] ? "({$course['name']}) " : '') . 'tidak terdaftar pada kurikulum tenant.';

                continue;
            }

            if ((int) $mataKuliah->sks !== (int) $course['sks']) {
                $errors[] = "SKS {$course['code']} pada berkas ({$course['sks']}) berbeda dengan kurikulum ({$mataKuliah->sks}).";
            }

            $grade = $grades->get($course['code']);
            $courses->push([
                'mata_kuliah_id' => $mataKuliah->id,
                'code' => $course['code'],
                'sks' => (int) $mataKuliah->sks,
                'grade' => $grade['grade'] ?? $course['grade'],
                'score' => $grade['score'] ?? $course['score'] ?? $this->scoreForGrade($grade['grade'] ?? $course['grade']),
            ]);
        }

        foreach ($grades->keys()->diff(collect($krsData['courses'])->pluck('code')) as $code) {
            $errors[] = "Mata kuliah {$code} ada pada KHS tetapi tidak ada pada KRS.";
        }

        $declared = $krsData['declared_total_sks'];
        if ($declared !== null && $declared !== (int) collect($krsData['courses'])->sum('sks')) {
            $errors[] = "Total SKS pada berkas ({$declared}) tidak sama dengan jumlah SKS mata kuliah (" . collect($krsData['courses'])->sum('sks') . ').';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['krs_file' => array_merge(['Data ditolak, perbaiki atau unggah ulang berkas:'], array_values(array_unique($errors)))]);
        }

        return $courses;
    }

    /**
     * Perbarui IPK, SKS lulus, dan semester mahasiswa dari seluruh nilai KHS yang tersimpan.
     */
    private function refreshStudentAcademicRecord(Mahasiswa $mahasiswa, array $krsData, ?array $khsData): void
    {
        $scale = config('sifak_flow.m4.grade_scale', []);
        $best = KrsDetail::query()
            ->whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id)->whereIn('status', ['approved', 'final']))
            ->whereNotNull('final_grade')
            ->get(['mata_kuliah_id', 'sks', 'final_grade'])
            ->groupBy('mata_kuliah_id')
            ->map(fn (Collection $items) => $items->sortByDesc(fn (KrsDetail $detail) => $scale[$detail->final_grade][0] ?? 0)->first());

        $passed = $best->filter(fn (KrsDetail $detail) => in_array($detail->final_grade, $this->passingGrades(), true));
        $credits = (int) $best->sum('sks');
        $points = $best->sum(fn (KrsDetail $detail) => ($scale[$detail->final_grade][0] ?? 0) * (int) $detail->sks);

        $computedSks = (int) $passed->sum('sks');

        // KHS SIAKAD memuat nilai kumulatif (IPK/total SKS); bila tidak ada, hitungan dari KHS yang
        // diunggah hanya dipakai jika sudah mencakup riwayat lengkap, sehingga data lama tidak turun.
        $updates = [
            'sks_lulus' => max((int) $mahasiswa->sks_lulus, $computedSks),
            'ipk' => $khsData['ipk']
                ?? ($credits > 0 && $computedSks >= (int) $mahasiswa->sks_lulus ? round($points / $credits, 2) : $mahasiswa->ipk),
        ];

        if ($number = $krsData['semester_number'] ?? null) {
            $updates['semester'] = max((int) $mahasiswa->semester, $number);
        }

        $mahasiswa->update($updates);
    }

    private function ips(Collection $courses): ?float
    {
        $scale = config('sifak_flow.m4.grade_scale', []);
        $graded = $courses->filter(fn (array $course) => isset($scale[$course['grade'] ?? '']));
        $credits = $graded->sum('sks');

        return $credits > 0 ? round($graded->sum(fn (array $course) => $scale[$course['grade']][0] * $course['sks']) / $credits, 2) : null;
    }

    private function scoreForGrade(?string $grade): ?float
    {
        $scale = config('sifak_flow.m4.grade_scale', []);

        return $grade && isset($scale[$grade]) ? (float) $scale[$grade][1] : null;
    }

    private function passingGrades(): array
    {
        return config('sifak_flow.m4.passing_grades', []);
    }

    private function extensions(): array
    {
        return config('sifak_flow.m4.upload_extensions', ['pdf', 'csv', 'xlsx']);
    }

    private function maxKb(): int
    {
        return (int) config('sifak_flow.m4.upload_max_kb', 5120);
    }
}
