<?php

namespace Database\Seeders;

use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\GraduateProfile;
use App\Models\IndikatorKinerja;
use App\Models\PemetaanCpmkIk;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\PemetaanCplPlo;
use App\Models\PemetaanMkCpl;
use App\Models\Plo;
use App\Models\ProgramStudi;
use App\Models\Rps;
use App\Models\RumpunIlmu;
use App\Models\SubCpmk;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Kurikulum 2022 Program Studi Sistem Informasi beserta CPL, profil lulusan, CPMK, Sub-CPMK,
 * RPS OBE, dan RPS reguler untuk seluruh 55 mata kuliah.
 *
 * Sumber: database/seeders/data/kurikulum_si_2022.json. Kode, nama, SKS, semester, dan jenis MK
 * diambil dari dokumen "Kurikulum 2022 - Sistem Informasi"; CPL, CPMK, Sub-CPMK, dan isi RPS
 * berstatus draf dan perlu divalidasi prodi.
 *
 * php artisan db:seed --class=SistemInformasiKurikulum2022Seeder
 */
class SistemInformasiKurikulum2022Seeder extends Seeder
{
    public const KURIKULUM_CODE = 'KUR-SI-2022';

    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', config('sifak.default_tenant_slug', 'ueu'))->firstOrFail();
        app(TenantContext::class)->set($tenant);

        $data = json_decode(file_get_contents(database_path('seeders/data/kurikulum_si_2022.json')), true, flags: JSON_THROW_ON_ERROR);
        $prodi = ProgramStudi::query()->where('code', 'SI')->firstOrFail();

        $kurikulum = Kurikulum::withTrashed()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => self::KURIKULUM_CODE],
            [
                'program_studi_id' => $prodi->id,
                'name' => $data['kurikulum']['name'],
                'year' => $data['kurikulum']['year'],
                'start_year' => $data['kurikulum']['year'],
                'end_year' => null,
                'total_sks' => $data['kurikulum']['total_sks'],
                'status' => 'active',
                'is_active' => true,
            ]
        );

        if ($kurikulum->trashed()) {
            $kurikulum->restore();
        }

        $cpls = collect($data['cpl'])->mapWithKeys(fn (array $row) => [$row['code'] => Cpl::updateOrCreate(
            ['tenant_id' => $tenant->id, 'kurikulum_id' => $kurikulum->id, 'code' => $row['code']],
            ['name' => $row['name'], 'description' => $row['description'], 'category' => $row['category'], 'active' => true]
        )]);

        $this->seedProfilLulusan($tenant, $kurikulum, $prodi, $data['profil_lulusan'], $cpls);

        $rumpunIds = RumpunIlmu::query()->whereNotNull('code')->pluck('id', 'code');
        $rumpunByCourse = collect(FasilkomDosenProfilingSeeder::MK_RUMPUN)
            ->flatMap(fn (array $names, string $code) => array_fill_keys($names, $code));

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

            $this->seedCapaian($tenant, $mataKuliah, $row, $cpls);
            $this->seedRps($tenant, $kurikulum, $mataKuliah, $row);
        }

        $this->command?->info(count($data['mata_kuliah']) . ' MK Kurikulum SI 2022 beserta CPL, CPMK, Sub-CPMK, RPS OBE, dan RPS reguler diimpor.');
    }

    private function seedProfilLulusan(Tenant $tenant, Kurikulum $kurikulum, ProgramStudi $prodi, array $rows, $cpls): void
    {
        foreach ($rows as $index => $row) {
            $plo = Plo::updateOrCreate(
                ['tenant_id' => $tenant->id, 'kurikulum_id' => $kurikulum->id, 'code' => $row['code']],
                ['name' => $row['name'], 'description' => $row['description'], 'active' => true]
            );

            foreach ($row['cpl'] as $cplCode => $weight) {
                PemetaanCplPlo::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'cpl_id' => $cpls[$cplCode]->id, 'plo_id' => $plo->id],
                    ['weight' => $weight]
                );
            }

            $profile = GraduateProfile::updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => 'GP-SI-' . ($index + 1)],
                ['program_studi_id' => $prodi->id, 'name' => $row['name'], 'description' => $row['description'], 'active' => true]
            );
            $profile->plos()->syncWithoutDetaching([$plo->id => ['tenant_id' => $tenant->id, 'weight' => 1]]);
        }
    }

    private function seedCapaian(Tenant $tenant, MataKuliah $mataKuliah, array $row, $cpls): void
    {
        foreach ($row['cpl'] as $cplCode => $weight) {
            PemetaanMkCpl::updateOrCreate(
                ['tenant_id' => $tenant->id, 'mata_kuliah_id' => $mataKuliah->id, 'cpl_id' => $cpls[$cplCode]->id],
                ['weight' => $weight]
            );
        }

        $cpmkCodes = [];

        foreach ($row['cpmk'] as $cpmkIndex => $item) {
            $cpmk = Cpmk::updateOrCreate(
                ['tenant_id' => $tenant->id, 'mata_kuliah_id' => $mataKuliah->id, 'code' => $item['code']],
                ['description' => $item['description'], 'bobot' => $item['bobot'], 'sequence' => $cpmkIndex + 1]
            );
            $cpmk->cpls()->sync(collect($item['cpl'])->mapWithKeys(fn (string $code) => [$cpls[$code]->id => ['tenant_id' => $tenant->id]])->all());
            $this->seedIndikatorKinerja($tenant, $cpmk, collect($item['cpl'])->map(fn (string $code) => $cpls[$code])->all());
            $cpmkCodes[] = $item['code'];

            foreach ($item['sub_cpmk'] as $subIndex => $sub) {
                SubCpmk::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'cpmk_id' => $cpmk->id, 'code' => $sub['code']],
                    ['description' => $sub['description'], 'indikator' => $sub['indikator'], 'bobot' => $sub['bobot'], 'sequence' => $subIndex + 1]
                );
            }

            $cpmk->subCpmks()->whereNotIn('code', collect($item['sub_cpmk'])->pluck('code'))->delete();
        }

        $mataKuliah->cpmks()->whereNotIn('code', $cpmkCodes)->delete();
    }

    /**
     * Revisi 57: CPL terdiri atas indikator kinerja (IK) dan CPMK dipetakan ke IK berbobot.
     * Dataset RPS belum memuat IK resmi, sehingga setiap CPL memperoleh satu IK bawaan
     * (dapat dirinci prodi melalui menu Indikator Kinerja) dan CPMK dipetakan ke IK tersebut.
     *
     * @param  list<Cpl>  $cpls
     */
    private function seedIndikatorKinerja(Tenant $tenant, Cpmk $cpmk, array $cpls): void
    {
        $indicatorIds = [];

        foreach ($cpls as $cpl) {
            $indicator = IndikatorKinerja::query()->where('cpl_id', $cpl->id)->orderBy('sequence')->first()
                ?? IndikatorKinerja::create([
                    'tenant_id' => $tenant->id,
                    'cpl_id' => $cpl->id,
                    'code' => $cpl->code . '.IK1',
                    'description' => $cpl->description ?: $cpl->name,
                    'bobot' => 1,
                    'sequence' => 1,
                ]);

            PemetaanCpmkIk::updateOrCreate(
                ['cpmk_id' => $cpmk->id, 'indikator_kinerja_id' => $indicator->id],
                ['tenant_id' => $tenant->id, 'bobot' => 1]
            );
            $indicatorIds[] = $indicator->id;
        }

        $cpmk->ikMappings()->whereNotIn('indikator_kinerja_id', $indicatorIds)->delete();
    }

    private function seedRps(Tenant $tenant, Kurikulum $kurikulum, MataKuliah $mataKuliah, array $row): void
    {
        $subCpmkIds = SubCpmk::query()
            ->whereIn('cpmk_id', $mataKuliah->cpmks()->pluck('id'))
            ->pluck('id', 'code');

        foreach ([Rps::JENIS_OBE, Rps::JENIS_REGULER] as $jenis) {
            $item = $row['rps'][$jenis];

            $rps = Rps::updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $item['code']],
                [
                    'mata_kuliah_id' => $mataKuliah->id,
                    'kurikulum_id' => $kurikulum->id,
                    'jenis' => $jenis,
                    'nama_mk_en' => $item['nama_mk_en'],
                    'deskripsi' => $item['deskripsi'],
                    'tujuan_umum' => $item['tujuan_umum'],
                    'bahan_kajian' => $item['bahan_kajian'],
                    'pustaka_utama' => $item['pustaka_utama'],
                    'pustaka_pendukung' => $item['pustaka_pendukung'],
                    'media_pembelajaran' => $item['media_pembelajaran'],
                    'komponen_penilaian' => $item['komponen_penilaian'],
                    'status' => 'draft',
                ]
            );

            // Pertemuan ditulis ulang agar selalu sama dengan data sumber.
            $rps->pertemuans()->delete();

            foreach ($item['pertemuan'] as $pertemuan) {
                $rps->pertemuans()->create([
                    'tenant_id' => $tenant->id,
                    'sub_cpmk_id' => isset($pertemuan['sub_cpmk']) ? $subCpmkIds[$pertemuan['sub_cpmk']] : null,
                    'minggu_ke' => $pertemuan['minggu_ke'],
                    'is_ujian' => $pertemuan['is_ujian'],
                    'tujuan_khusus' => $pertemuan['tujuan_khusus'] ?? null,
                    'pokok_bahasan' => $pertemuan['pokok_bahasan'],
                    'materi' => $pertemuan['materi'],
                    'indikator' => $pertemuan['indikator'] ?? null,
                    'kriteria_penilaian' => $pertemuan['kriteria_penilaian'] ?? null,
                    'bentuk_penilaian' => $pertemuan['bentuk_penilaian'],
                    'metode_pembelajaran' => $pertemuan['metode_pembelajaran'],
                    'pembelajaran_luring' => $pertemuan['pembelajaran_luring'] ?? null,
                    'pembelajaran_daring' => $pertemuan['pembelajaran_daring'] ?? null,
                    'pengalaman_belajar' => $pertemuan['pengalaman_belajar'] ?? null,
                    'media' => $pertemuan['media'] ?? null,
                    'referensi' => $pertemuan['referensi'],
                    'bobot' => $pertemuan['bobot'] ?? 0,
                ]);
            }
        }
    }
}
