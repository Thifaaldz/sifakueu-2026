<?php

namespace Database\Seeders;

use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\GraduateProfile;
use App\Models\IndikatorKinerja;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\PemetaanCplPlo;
use App\Models\PemetaanCpmkIk;
use App\Models\PemetaanMkCpl;
use App\Models\Plo;
use App\Models\ProgramStudi;
use App\Models\Rps;
use App\Models\RumpunIlmu;
use App\Models\SubCpmk;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Kurikulum OBE Program Studi Sistem Informasi (KUR-SI-2026) dengan RPS asli.
 *
 * Sumber: database/seeders/data/kurikulum_si_2026.json
 * - 27 RPS OBE dari docs/dataseeder/seeder RPS 2026 (scripts/rps/parse_rps_2026.py),
 * - 11 CPL dan 43 Indikator Kinerja resmi dari "CPL & Indikator Kinerja.pdf" SIAKAD
 *   (scripts/rps/enrich_ik_2026.py); pemetaan CPMK -> IK otomatis dan perlu divalidasi prodi.
 *
 * Kurikulum 2022 (SistemInformasiKurikulum2022Seeder) tetap dipakai angkatan lama dengan RPS dummy.
 *
 * php artisan db:seed --class=SistemInformasiKurikulumObeSeeder
 */
class SistemInformasiKurikulumObeSeeder extends Seeder
{
    public const KURIKULUM_CODE = 'KUR-SI-2026';

    /**
     * Profil lulusan prodi SI (sama dengan Kurikulum 2022, kode GP-SI-n) dipetakan ulang ke CPL OBE
     * agar rekomendasi M6 berlaku bagi mahasiswa kurikulum OBE. Bobot draf, perlu divalidasi prodi.
     */
    private const PROFIL_LULUSAN = [
        ['System Analyst / Business Analyst', ['CPL09' => 0.5, 'CPL04' => 0.2, 'CPL05' => 0.2, 'CPL01' => 0.1]],
        ['Information System Developer', ['CPL05' => 0.6, 'CPL02' => 0.2, 'CPL04' => 0.2]],
        ['Data Analyst', ['CPL08' => 0.6, 'CPL06' => 0.2, 'CPL02' => 0.2]],
        ['IT Governance & Audit Specialist', ['CPL10' => 0.6, 'CPL07' => 0.2, 'CPL01' => 0.2]],
        ['IT Entrepreneur', ['CPL11' => 0.5, 'CPL07' => 0.3, 'CPL09' => 0.2]],
    ];

    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', config('sifak.default_tenant_slug', 'ueu'))->firstOrFail();
        app(TenantContext::class)->set($tenant);

        $data = json_decode(file_get_contents(database_path('seeders/data/kurikulum_si_2026.json')), true, flags: JSON_THROW_ON_ERROR);
        $prodi = ProgramStudi::query()->where('code', 'SI')->firstOrFail();

        $kurikulum = Kurikulum::withTrashed()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => self::KURIKULUM_CODE],
            [
                'program_studi_id' => $prodi->id,
                'name' => 'Kurikulum OBE Sistem Informasi 2026',
                'year' => $data['kurikulum']['year'],
                'start_year' => $data['kurikulum']['year'],
                'end_year' => null,
                'total_sks' => 144,
                'status' => 'active',
                'is_active' => true,
            ]
        );

        if ($kurikulum->trashed()) {
            $kurikulum->restore();
        }

        $cpls = collect();
        $iks = collect();

        foreach ($data['cpl'] as $cplIndex => $row) {
            $cpl = Cpl::updateOrCreate(
                ['tenant_id' => $tenant->id, 'kurikulum_id' => $kurikulum->id, 'code' => $row['code']],
                ['name' => $row['name'], 'description' => $row['description'], 'category' => $row['category'], 'active' => true]
            );
            $cpls[$row['code']] = $cpl;

            foreach ($row['ik'] as $ikIndex => $ik) {
                $iks[$ik['code']] = IndikatorKinerja::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'cpl_id' => $cpl->id, 'code' => $ik['code']],
                    ['description' => $ik['description'], 'bobot' => 1, 'sequence' => $ikIndex + 1]
                );
            }

            IndikatorKinerja::query()->where('cpl_id', $cpl->id)->whereNotIn('code', collect($row['ik'])->pluck('code'))->delete();
        }

        $this->seedProfilLulusan($tenant, $kurikulum, $prodi, $cpls);

        $rumpunIds = RumpunIlmu::query()->whereNotNull('code')->pluck('id', 'code');
        $rumpunByCourse = collect(FasilkomDosenProfilingSeeder::MK_RUMPUN)
            ->flatMap(fn (array $names, string $code) => array_fill_keys($names, $code));

        $mataKuliahs = [];

        foreach ($data['mata_kuliah'] as $row) {
            $mataKuliah = MataKuliah::withTrashed()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $row['code']],
                [
                    'program_studi_id' => $prodi->id,
                    'rumpun_ilmu_id' => $rumpunIds[$rumpunByCourse[$row['name']] ?? null] ?? null,
                    'name' => $row['name'],
                    'sks' => $row['sks'],
                    'semester' => $row['semester'],
                    'type' => $row['type'],
                    'status' => 'active',
                ]
            );

            if ($mataKuliah->trashed()) {
                $mataKuliah->restore();
            }

            $kurikulum->mataKuliahs()->syncWithoutDetaching([
                $mataKuliah->id => ['tenant_id' => $tenant->id, 'semester' => $row['semester'], 'is_required' => $row['type'] === 'wajib'],
            ]);

            $this->seedCapaian($tenant, $mataKuliah, $row, $cpls, $iks);
            $this->seedRps($tenant, $kurikulum, $mataKuliah, $row);
            $mataKuliahs[$row['code']] = $mataKuliah;
        }

        // Prasyarat hanya ditautkan bila MK prasyaratnya ada pada kurikulum ini.
        foreach ($data['mata_kuliah'] as $row) {
            $prasyarat = collect($row['prasyarat'] ?? [])->map(fn (string $code) => $mataKuliahs[$code] ?? null)->filter();
            $mataKuliahs[$row['code']]->prerequisites()->sync(
                $prasyarat->mapWithKeys(fn (MataKuliah $mk) => [$mk->id => ['tenant_id' => $tenant->id]])->all()
            );
        }

        $this->command?->info(count($data['mata_kuliah']) . ' MK Kurikulum OBE SI 2026 beserta ' . $iks->count() . ' IK resmi dan RPS OBE diimpor.');
    }

    private function seedProfilLulusan(Tenant $tenant, Kurikulum $kurikulum, ProgramStudi $prodi, $cpls): void
    {
        foreach (self::PROFIL_LULUSAN as $index => [$name, $weights]) {
            $plo = Plo::updateOrCreate(
                ['tenant_id' => $tenant->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'PLO-SI26-' . ($index + 1)],
                ['name' => $name, 'description' => 'Profil lulusan ' . $name . ' (Kurikulum OBE 2026).', 'active' => true]
            );

            foreach ($weights as $cplCode => $weight) {
                PemetaanCplPlo::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'cpl_id' => $cpls[$cplCode]->id, 'plo_id' => $plo->id],
                    ['weight' => $weight]
                );
            }

            $profile = GraduateProfile::firstOrCreate(
                ['tenant_id' => $tenant->id, 'code' => 'GP-SI-' . ($index + 1)],
                ['program_studi_id' => $prodi->id, 'name' => $name, 'description' => 'Profil lulusan ' . $name . '.', 'active' => true]
            );
            $profile->plos()->syncWithoutDetaching([$plo->id => ['tenant_id' => $tenant->id, 'weight' => 1]]);
        }
    }

    private function seedCapaian(Tenant $tenant, MataKuliah $mataKuliah, array $row, $cpls, $iks): void
    {
        foreach ($row['cpl'] as $cplCode) {
            PemetaanMkCpl::updateOrCreate(
                ['tenant_id' => $tenant->id, 'mata_kuliah_id' => $mataKuliah->id, 'cpl_id' => $cpls[$cplCode]->id],
                ['weight' => round(1 / max(count($row['cpl']), 1), 4)]
            );
        }

        $cpmkCodes = [];

        foreach ($row['cpmk'] as $cpmkIndex => $item) {
            $cpmk = Cpmk::updateOrCreate(
                ['tenant_id' => $tenant->id, 'mata_kuliah_id' => $mataKuliah->id, 'code' => $item['code']],
                ['description' => $item['description'], 'bobot' => $item['bobot'], 'sequence' => $cpmkIndex + 1]
            );
            $cpmk->cpls()->sync(collect($item['cpl'])->mapWithKeys(fn (string $code) => [$cpls[$code]->id => ['tenant_id' => $tenant->id]])->all());

            $indicatorIds = collect($item['ik'] ?? [])->map(fn (string $code) => $iks[$code]->id)->unique()->values();
            foreach ($indicatorIds as $indicatorId) {
                PemetaanCpmkIk::updateOrCreate(
                    ['cpmk_id' => $cpmk->id, 'indikator_kinerja_id' => $indicatorId],
                    ['tenant_id' => $tenant->id, 'bobot' => 1]
                );
            }
            $cpmk->ikMappings()->whereNotIn('indikator_kinerja_id', $indicatorIds)->delete();
            $cpmkCodes[] = $item['code'];

            foreach ($item['sub_cpmk'] as $subIndex => $sub) {
                SubCpmk::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'cpmk_id' => $cpmk->id, 'code' => $sub['code']],
                    ['description' => $sub['description'], 'indikator' => $sub['indikator'] ?? null, 'bobot' => $sub['bobot'] ?? 0, 'sequence' => $subIndex + 1]
                );
            }

            $cpmk->subCpmks()->whereNotIn('code', collect($item['sub_cpmk'])->pluck('code'))->delete();
        }

        $mataKuliah->cpmks()->whereNotIn('code', $cpmkCodes)->delete();
    }

    private function seedRps(Tenant $tenant, Kurikulum $kurikulum, MataKuliah $mataKuliah, array $row): void
    {
        $item = $row['rps'];
        $subCpmkIds = SubCpmk::query()
            ->whereIn('cpmk_id', $mataKuliah->cpmks()->pluck('id'))
            ->pluck('id', 'code');

        $rps = Rps::updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => $item['code']],
            [
                'mata_kuliah_id' => $mataKuliah->id,
                'kurikulum_id' => $kurikulum->id,
                'jenis' => Rps::JENIS_OBE,
                'nama_mk_en' => $item['nama_mk_en'] ?? null,
                'deskripsi' => $item['deskripsi'],
                'tujuan_umum' => $item['tujuan_umum'] ?? null,
                'bahan_kajian' => $item['bahan_kajian'],
                'pustaka_utama' => $item['pustaka_utama'],
                'pustaka_pendukung' => $item['pustaka_pendukung'],
                'media_pembelajaran' => $item['media_pembelajaran'],
                'komponen_penilaian' => $item['komponen_penilaian'],
                'status' => 'active',
            ]
        );

        $rps->pertemuans()->delete();

        foreach ($item['pertemuan'] as $pertemuan) {
            $rps->pertemuans()->create([
                'tenant_id' => $tenant->id,
                'sub_cpmk_id' => isset($pertemuan['sub_cpmk']) ? ($subCpmkIds[$pertemuan['sub_cpmk']] ?? null) : null,
                'minggu_ke' => $pertemuan['minggu_ke'],
                'is_ujian' => $pertemuan['is_ujian'],
                'tujuan_khusus' => $pertemuan['tujuan_khusus'] ?? null,
                'pokok_bahasan' => Str::limit($pertemuan['pokok_bahasan'] ?? '-', 250, ''),
                'materi' => $pertemuan['materi'] ?? null,
                'indikator' => $pertemuan['indikator'] ?? null,
                'kriteria_penilaian' => $pertemuan['kriteria_penilaian'] ?? null,
                'bentuk_penilaian' => $this->short($pertemuan['bentuk_penilaian'] ?? null),
                'metode_pembelajaran' => $this->short($pertemuan['metode_pembelajaran'] ?? null),
                'pembelajaran_luring' => $pertemuan['pembelajaran_luring'] ?? null,
                'pembelajaran_daring' => $pertemuan['pembelajaran_daring'] ?? null,
                'pengalaman_belajar' => $pertemuan['pengalaman_belajar'] ?? null,
                'media' => null,
                'referensi' => $this->short($pertemuan['referensi'] ?? null),
                'bobot' => $pertemuan['bobot'] ?? 0,
            ]);
        }
    }

    private function short(?string $value): ?string
    {
        return $value === null ? null : Str::limit($value, 250, '');
    }
}
