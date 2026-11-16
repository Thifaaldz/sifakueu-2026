<?php

namespace App\Services\Sifak;

use App\Models\KrsDetail;
use App\Models\MataKuliah;
use App\Models\SidangRegistration;
use App\Models\SidangRequirement;
use App\Models\SidangRequirementResult;
use Illuminate\Support\Facades\Auth;

class SidangRequirementService
{
    public function __construct(private readonly TaProgressService $taProgress) {}

    public function validate(SidangRegistration $registration): array
    {
        $results = [];
        $requirements = SidangRequirement::query()
            ->where('sidang_type_id', $registration->sidang_type_id)
            ->where('active', true)
            ->orderBy('sequence')
            ->get();

        foreach ($requirements as $requirement) {
            $existing = SidangRequirementResult::query()
                ->where('sidang_registration_id', $registration->id)
                ->where('sidang_requirement_id', $requirement->id)
                ->first();

            if ($requirement->requirement_type === 'manual' && in_array($existing?->status, ['valid', 'waived'], true)) {
                $results[] = $existing;
                continue;
            }

            [$status, $note, $sourceType, $sourceId] = $this->evaluate($registration, $requirement);

            $result = SidangRequirementResult::updateOrCreate(
                [
                    'tenant_id' => $registration->tenant_id,
                    'sidang_registration_id' => $registration->id,
                    'sidang_requirement_id' => $requirement->id,
                ],
                [
                    'status' => $status,
                    'note' => $note,
                    'source_reference_type' => $sourceType,
                    'source_reference_id' => $sourceId,
                    'checked_by' => Auth::id(),
                    'checked_at' => now(),
                ]
            );

            $results[] = $result;
        }

        return $results;
    }

    public function isComplete(SidangRegistration $registration): bool
    {
        $this->validate($registration);

        return $this->missingRequired($registration)->isEmpty();
    }

    public function isSubmittable(SidangRegistration $registration): bool
    {
        $this->validate($registration);

        return $this->missingRequired($registration, ignoreManual: true)->isEmpty();
    }

    /**
     * Alasan penolakan untuk ditampilkan ke mahasiswa (Gambar 4.10: "Pendaftaran ditolak; alasan ditampilkan").
     *
     * @return list<string>
     */
    public function failures(SidangRegistration $registration, bool $ignoreManual = true): array
    {
        $this->validate($registration);

        return $this->missingRequired($registration, $ignoreManual)
            ->map(function (SidangRequirement $requirement) use ($registration) {
                $note = SidangRequirementResult::query()
                    ->where('sidang_registration_id', $registration->id)
                    ->where('sidang_requirement_id', $requirement->id)
                    ->value('note');

                return $requirement->name . ($note ? ': ' . $note : '');
            })
            ->values()
            ->all();
    }

    private function missingRequired(SidangRegistration $registration, bool $ignoreManual = false)
    {
        return $registration->type
            ->requirements()
            ->where('required', true)
            ->where('active', true)
            ->when($ignoreManual, fn ($query) => $query->where('requirement_type', '!=', 'manual'))
            ->whereDoesntHave('results', fn ($query) => $query
                ->where('sidang_registration_id', $registration->id)
                ->whereIn('status', ['valid', 'waived']))
            ->get();
    }

    private function evaluate(SidangRegistration $registration, SidangRequirement $requirement): array
    {
        $mahasiswa = $registration->mahasiswa;
        $ta = $registration->tugasAkhir;
        $rule = $requirement->validation_rule ?? [];

        return match ($requirement->code) {
            'MAHASISWA_AKTIF' => [
                $mahasiswa?->status === 'active' ? 'valid' : 'invalid',
                $mahasiswa?->status === 'active' ? 'Mahasiswa aktif.' : 'Status mahasiswa belum aktif.',
                $mahasiswa ? $mahasiswa::class : null,
                $mahasiswa?->id,
            ],
            'MIN_SKS' => [
                ((int) ($mahasiswa?->sks_lulus ?? 0)) >= (int) ($rule['min_sks'] ?? 0) ? 'valid' : 'invalid',
                'SKS lulus: ' . ((int) ($mahasiswa?->sks_lulus ?? 0)) . ' / minimal ' . ((int) ($rule['min_sks'] ?? 0)) . '.',
                $mahasiswa ? $mahasiswa::class : null,
                $mahasiswa?->id,
            ],
            'MIN_IPK' => [
                (float) ($mahasiswa?->ipk ?? 0) >= (float) ($rule['min_ipk'] ?? 0) ? 'valid' : 'invalid',
                'IPK: ' . number_format((float) ($mahasiswa?->ipk ?? 0), 2) . ' / minimal ' . number_format((float) ($rule['min_ipk'] ?? 0), 2) . '.',
                $mahasiswa ? $mahasiswa::class : null,
                $mahasiswa?->id,
            ],
            'PRASYARAT_MK' => $this->evaluatePrerequisites($registration, $rule),
            'BERKAS_ADMIN', 'BERKAS_LENGKAP' => $this->evaluateFiles($registration, $requirement, $rule),
            'TA_READY' => [
                $ta && $this->taProgress->readiness($ta)['document_ready'] ? 'valid' : 'invalid',
                $ta ? ($this->taProgress->readiness($ta)['document_ready'] ? 'Seluruh bab wajib telah disetujui.' : 'Bab belum disetujui: ' . implode(', ', $this->taProgress->readiness($ta)['pending_sections']) . '.') : 'Tugas akhir belum terhubung.',
                $ta ? $ta::class : null,
                $ta?->id,
            ],
            'TA_FINAL_DOCUMENT' => [
                $ta && $this->taProgress->readiness($ta)['final_document_available'] ? 'valid' : 'invalid',
                $ta ? ($ta->final_document_version_id ? 'Dokumen utuh hasil kompilasi M7 tersedia.' : 'Dokumen utuh belum dikompilasi di M7.') : 'Tugas akhir belum terhubung.',
                $ta ? $ta::class : null,
                $ta?->id,
            ],
            'PEMBIMBING_VALID' => [
                $ta?->pembimbing_1_id && $ta->supervisionApproved() ? 'valid' : 'invalid',
                $ta?->pembimbing_1_id && $ta->supervisionApproved() ? 'Pembimbing utama telah menyetujui (acc).' : 'Pembimbing belum menyetujui pembimbingan (M7).',
                $ta ? $ta::class : null,
                $ta?->id,
            ],
            default => [
                $requirement->requirement_type === 'manual' ? 'pending' : 'valid',
                $requirement->requirement_type === 'manual' ? 'Menunggu verifikasi manual.' : 'Validasi otomatis default.',
                null,
                null,
            ],
        };
    }

    /**
     * Mata kuliah prasyarat sidang harus lulus pada KHS (rule: {"courses": ["KODE", ...]}).
     */
    private function evaluatePrerequisites(SidangRegistration $registration, array $rule): array
    {
        $codes = collect($rule['courses'] ?? [])->filter()->values();
        $mahasiswa = $registration->mahasiswa;

        if ($codes->isEmpty() || ! $mahasiswa) {
            return ['valid', 'Tidak ada mata kuliah prasyarat yang dikonfigurasi.', null, null];
        }

        $courseIds = MataKuliah::query()->whereIn('code', $codes)->pluck('id', 'code');
        $passingGrades = config('sifak_flow.m4.passing_grades', []);
        $passed = KrsDetail::query()
            ->whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id))
            ->whereIn('mata_kuliah_id', $courseIds->values())
            ->where(fn ($query) => $query->whereNotNull('passed_at')->orWhereIn('final_grade', $passingGrades))
            ->pluck('mata_kuliah_id')
            ->unique();

        $missing = $courseIds->reject(fn ($id) => $passed->contains($id))->keys()
            ->merge($codes->diff($courseIds->keys()))
            ->unique()
            ->values();

        return [
            $missing->isEmpty() ? 'valid' : 'invalid',
            $missing->isEmpty() ? 'Seluruh mata kuliah prasyarat telah lulus.' : 'Prasyarat belum lulus: ' . $missing->implode(', ') . '.',
            $mahasiswa::class,
            $mahasiswa->id,
        ];
    }

    /**
     * Kelengkapan berkas diperiksa otomatis dari berkas yang diunggah pada pendaftaran
     * (rule opsional: {"file_types": ["transkrip", "bukti_bimbingan"]}).
     */
    private function evaluateFiles(SidangRegistration $registration, SidangRequirement $requirement, array $rule): array
    {
        $files = $registration->files()->get();
        $required = collect($rule['file_types'] ?? []);

        if ($required->isEmpty()) {
            $complete = $files->where('sidang_requirement_id', $requirement->id)->isNotEmpty() || $files->isNotEmpty();

            return [
                $complete ? 'valid' : 'invalid',
                $complete ? 'Berkas pendaftaran telah diunggah.' : 'Berkas pendaftaran belum diunggah.',
                null,
                null,
            ];
        }

        $missing = $required->diff($files->pluck('file_type'))->values();

        return [
            $missing->isEmpty() ? 'valid' : 'invalid',
            $missing->isEmpty() ? 'Berkas lengkap.' : 'Berkas belum lengkap: ' . $missing->implode(', ') . '.',
            null,
            null,
        ];
    }
}
