<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\DosenProfil;
use App\Models\DosenPublikasi;
use App\Models\DosenSertifikasi;
use App\Models\Keahlian;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\RiwayatMengajar;
use App\Models\RumpunIlmu;
use App\Models\Semester;
use App\Models\TahunAkademik;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seluruh dosen FASILKOM dari "Data Dosen Fasilkom 05 Juni 2026.xlsx" (docs/dataseeder).
 *
 * Sumber: database/seeders/data/dosen_fasilkom_2026.json (dibangun scripts/dosen/build_dosen_2026.py)
 * = Data Dosen Fasilkom 2026 (NIDN, jabatan fungsional, pendidikan, serdos, homebase)
 * + Penelitian Dosen SI (Google Scholar) 2022-2024 + prototipe profiling-dosen-2025. Yang diisi:
 * - dosen (63) per homebase IF / SI / Magister Ilmu Komputer / PJJ IF dengan NIDN asli,
 * - publikasi Google Scholar 2022-2024 (judul, tahun, tautan) sebagai teks profiling rumpun ilmu M5,
 * - mata kuliah per prodi dari daftar MK prototipe, dengan rumpun ilmu,
 * - riwayat mengajar dari kolom "Pernah Diajar" (semester tidak diketahui -> semester_id null),
 * - publikasi Google Scholar (judul), h-index & i10-index di profil dosen,
 * - bidang keilmuan prototipe sebagai keahlian berstatus pending (perlu validasi KBK).
 * - sertifikasi dosen (serdos) bagi dosen yang sudah tersertifikasi.
 *
 * MK Sistem Informasi diambil dari Kurikulum 2022 (SistemInformasiKurikulum2022Seeder, dipanggil otomatis)
 * sehingga riwayat mengajar dosen SI tertaut ke MK berkode asli beserta CPMK dan RPS-nya.
 *
 * php artisan db:seed --class=FasilkomDosenProfilingSeeder
 * php artisan sifak:m5:recalculate --slug=fasilkom
 */
class FasilkomDosenProfilingSeeder extends Seeder
{
    private const RUMPUN = [
        'RPL' => ['Rekayasa Perangkat Lunak', 'Software engineering, sistem informasi, dan pengembangan aplikasi.'],
        'KCD' => ['Kecerdasan Buatan dan Sains Data', 'Artificial intelligence, machine learning, pengolahan citra, data mining, dan big data.'],
        'JKK' => ['Jaringan dan Keamanan Komputer', 'Jaringan komputer, keamanan informasi, kriptografi, sistem operasi, dan Internet of Things.'],
        'SIB' => ['Sistem Informasi dan Bisnis Digital', 'Enterprise architecture, tata kelola TI, proses bisnis, manajemen informasi, dan e-business.'],
        'MID' => ['Matematika dan Ilmu Dasar', 'Matematika, statistik, dan metodologi penelitian.'],
    ];

    /** kode => [nama, deskripsi, rumpun] */
    private const KEAHLIAN = [
        'RPL-SE' => ['Software Engineering', 'Rekayasa perangkat lunak, SDLC, arsitektur aplikasi, dan pengujian.', 'RPL'],
        'RPL-WEB' => ['Web Application Development', 'Pengembangan aplikasi web, Laravel, API, dan integrasi sistem.', 'RPL'],
        'DATA-DB' => ['Database & Data Engineering', 'Basis data, pemodelan data, dan pipeline data akademik.', 'RPL'],
        'AI-ML' => ['Artificial Intelligence', 'Kecerdasan buatan, machine learning, dan analitik prediktif.', 'KCD'],
        'KCD-ML' => ['Machine Learning', 'Machine learning, deep learning, dan model prediktif.', 'KCD'],
        'KCD-CV' => ['Computer Vision', 'Pengolahan citra digital, image classification, dan object detection.', 'KCD'],
        'KCD-DM' => ['Data Mining & Big Data', 'Data mining, clustering, data warehouse, dan big data analytics.', 'KCD'],
        'JKK-NET' => ['Computer Network', 'Jaringan komputer, routing, wireless, dan SDN.', 'JKK'],
        'JKK-SEC' => ['Cyber Security', 'Keamanan informasi, kriptografi, digital forensics, dan penetration testing.', 'JKK'],
        'JKK-IOT' => ['Internet of Things', 'IoT, embedded system, dan sensor.', 'JKK'],
        'SI-BIS' => ['Business Information System', 'Analisis proses bisnis, sistem informasi manajemen, dan enterprise system.', 'SIB'],
        'SIB-EA' => ['Enterprise Architecture', 'Enterprise architecture, ERP, dan business process.', 'SIB'],
        'SIB-GOV' => ['IT Governance', 'Tata kelola TI, COBIT, ITIL, audit sistem informasi, dan manajemen risiko.', 'SIB'],
        'SIB-EBIZ' => ['E-Business', 'E-business, e-commerce, dan bisnis digital.', 'SIB'],
    ];

    /** Bidang keilmuan prototipe -> kode keahlian SIFAK. */
    private const BIDANG_KE_KEAHLIAN = [
        'Software Engineering' => 'RPL-SE',
        'Artificial Intelligence' => 'AI-ML',
        'Networking' => 'JKK-NET',
        'Internet of Things' => 'JKK-IOT',
        'Enterprise Architecture' => 'SIB-EA',
        'Information Systems' => 'SI-BIS',
        'Cyber Security' => 'JKK-SEC',
        'Data Science' => 'KCD-DM',
    ];

    /** Rumpun per MK; MK umum (agama, isu sosial, organisasi) tanpa rumpun. */
    public const MK_RUMPUN = [
        'RPL' => ['Algoritma dan Pemrograman', 'Bahasa Pemrograman', 'Basis Data', 'Desain dan Analisis Algoritma', 'Game Development', 'Interaksi Manusia Komputer', 'Manajemen Proyek Perangkat Lunak', 'Mobile Application and Technology', 'Pemrograman Berorientasi Objek', 'Pemrograman Mobile', 'Pemrograman Web', 'Pengembangan Perangkat Lunak', 'Perancangan Aplikasi Mobile', 'Rekayasa Perangkat Lunak', 'Sistem Basis Data Terdistribusi', 'Software Quality Assurance', 'Struktur Data', 'Arsitektur Berbasis Layanan', 'Rekayasa Layanan', 'Topik dalam Pemrograman', 'Topik dalam Mobile Application', 'Kapita Selekta Informatika'],
        'KCD' => ['Big Data', 'Data Mining', 'Data Warehouse', 'Kecerdasan Artifisial', 'Machine Learning', 'Pengolahan Citra', 'Intelegensia Bisnis', 'Topik dalam Artificial Inteligence', 'Topik dalam Business Intelligence', 'Topik dalam Data Mining', 'Topik dalam Image Processing', 'Topik dalam Information Retrieval'],
        'JKK' => ['Cyber Security', 'Internet of Things', 'Jaringan Komputer', 'Jaringan Komputer Lanjut', 'Jaringan Mobile', 'Keamanan Informasi', 'Kriptografi', 'Jaminan dan Keamanan Informasi', 'Organisasi dan Arsitektur Komputer', 'Sistem Operasi', 'Topik dalam Wireless dan Mobile Technology', 'IT untuk Pemulihan Bencana'],
        'SIB' => ['Analisis Kebutuhan Informasi', 'Analisis Resiko Sistem Informasi', 'Analisis dan Perancangan Sistem Informasi', 'Arsitektur Enterprise', 'Audit dan Kendali Sistem Informasi', 'Dasar Sistem Informasi', 'E-Bisnis', 'Evaluasi Sistem Informasi', 'Implementasi Sistem Informasi', 'Infrastruktur dan Manajemen Layanan TI', 'Integrasi dan Kustomisasi ERP', 'Manajemen Informasi', 'Manajemen Pengetahuan', 'Manajemen Proyek Sistem Informasi', 'Manajemen Sumber Daya Informasi', 'Masyarakat Virtual', 'Pemodelan Proses Bisnis', 'Sistem Informasi Enterprise', 'Kapita Selekta Sistem Informasi', 'Topik dalam Enterprise Architecture', 'Topik dalam Enterprise Information System', 'Topik dalam IT Governance', 'Topik dalam Knowledge Governance', 'Topik dalam Risk Management'],
        'MID' => ['Aljabar Linier dan Matriks', 'Kalkulus 1', 'Kalkulus 2', 'Matematika Diskrit', 'Statistik', 'Metodologi Penelitian', 'Metode Sampling dan Survei SI'],
    ];

    /** Data fiktif dari seeder demo sebelumnya (M5ProfilingDemoSeeder) yang diganti data asli. */
    private const DEMO_DOSEN_NIDN = ['0390000001', '0390000002', '0390000003', '0390000004', '0390000005'];

    private const DEMO_MK_CODES = ['IF201', 'IF202', 'IF203', 'IF204', 'IF205', 'IF301', 'IF302', 'IF303', 'IF304', 'IF305', 'IF401', 'IF402', 'IF403', 'IF404', 'SI301', 'SI302', 'SI303', 'SI304', 'SI305'];

    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', config('sifak.default_tenant_slug', 'ueu'))->firstOrFail();
        app(TenantContext::class)->set($tenant);

        $data = json_decode(file_get_contents(database_path('seeders/data/dosen_fasilkom_2026.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->removeDemoData();
        $this->seedPreviousSemesters($tenant);
        $this->call(SistemInformasiKurikulum2022Seeder::class);

        $rumpuns = collect(self::RUMPUN)->map(fn (array $item, string $code) => RumpunIlmu::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => $item[0]],
            ['code' => $code, 'description' => $item[1], 'status' => 'active']
        ));

        $keahlians = collect(self::KEAHLIAN)->map(fn (array $item, string $code) => Keahlian::updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => $code],
            ['name' => $item[0], 'description' => $item[1], 'rumpun_ilmu_id' => $rumpuns[$item[2]]->id, 'status' => 'active']
        ));

        $prodis = $this->seedProgramStudis($tenant);
        $courses = $this->seedCourses($tenant, $data['mata_kuliah'], $prodis, $rumpuns);
        $this->removeSupersededSiCourses($prodis['SI']);

        foreach ($data['dosen'] as $row) {
            $this->seedDosen($tenant, $row, $prodis, $courses, $rumpuns, $keahlians);
        }

        // Dosen impor prototipe (NIDN sementara "UEU...") yang tidak ada di Data Dosen 2026 dihapus.
        Dosen::withTrashed()
            ->where('nidn', 'like', 'UEU%')
            ->whereNull('user_id')
            ->whereNotIn('nidn', collect($data['dosen'])->map(fn (array $row) => $row['nidn'] ?: $this->placeholderNidn($row['name'])))
            ->get()
            ->each->forceDelete();

        $this->command?->info(count($data['dosen']) . ' dosen FASILKOM diimpor dari Data Dosen Fasilkom 2026.');
    }

    private function seedDosen(Tenant $tenant, array $row, array $prodis, array $courses, $rumpuns, $keahlians): void
    {
        // PJJ memakai kurikulum Teknik Informatika (sama seperti prototipe).
        $courseKey = $row['prodi'] === 'PJJIF' ? 'IF' : $row['prodi'];
        $taught = collect($row['mengajar'])->map(fn ($name) => $courses[$courseKey][$name] ?? null)->filter()->unique('id');

        $nidn = $row['nidn'] ?: $this->placeholderNidn($row['name']);

        $dosen = Dosen::updateOrCreate(
            ['tenant_id' => $tenant->id, 'nidn' => $nidn],
            [
                'name' => $row['name'],
                'program_studi_id' => $prodis[$row['prodi']]->id,
                'rumpun_ilmu_id' => $this->dominantRumpun($taught, $row, $rumpuns, $keahlians)?->id,
                'academic_position' => $row['jabatan_fungsional'],
                'last_education' => $row['pendidikan'] ?: $this->lastEducation($row['name']),
                'status' => $row['aktif'] ? 'active' : 'inactive',
            ]
        );

        DosenProfil::updateOrCreate(
            ['tenant_id' => $tenant->id, 'dosen_id' => $dosen->id],
            [
                'profile_summary' => collect([
                    $row['jenis_pegawai'] . ' (' . $row['hubungan_kerja'] . ')',
                    'Homebase ' . $row['homebase'],
                    $row['nuptk'] ? 'NUPTK ' . $row['nuptk'] : null,
                    $row['scholar_id']
                        ? 'Google Scholar ' . $row['scholar_id'] . ' · h-index ' . ($row['h_index'] ?? 0) . ' · i10-index ' . ($row['i10_index'] ?? 0)
                        : 'Belum ada profil Google Scholar.',
                ])->filter()->implode(' · '),
                'profile_status' => 'draft',
            ]
        );

        if ($row['serdos']) {
            DosenSertifikasi::updateOrCreate(
                ['tenant_id' => $tenant->id, 'dosen_id' => $dosen->id, 'name' => 'Sertifikasi Dosen (Serdos)'],
                ['issuer' => 'Kemdiktisaintek', 'field' => 'Pendidik Profesional', 'validation_status' => 'validated']
            );
        }

        foreach ($taught as $mataKuliah) {
            RiwayatMengajar::updateOrCreate(
                ['tenant_id' => $tenant->id, 'dosen_id' => $dosen->id, 'mata_kuliah_id' => $mataKuliah->id, 'semester_id' => null],
                ['sks' => $mataKuliah->sks, 'status' => 'completed']
            );
        }

        // Publikasi 2022-2024 dari spreadsheet penelitian (bertahun dan bertautan), lalu sisa judul Scholar prototipe.
        foreach ($row['publikasi'] as $publikasi) {
            DosenPublikasi::updateOrCreate(
                ['tenant_id' => $tenant->id, 'dosen_id' => $dosen->id, 'title' => Str::limit($publikasi['title'], 250, '')],
                [
                    'year' => $publikasi['year'],
                    'type' => $publikasi['type'] ?? 'artikel',
                    'doi_url' => $publikasi['url'] ? Str::limit($publikasi['url'], 250, '') : null,
                    'source' => 'google_scholar',
                ]
            );
        }

        foreach ($row['publikasi_scholar'] as $title) {
            DosenPublikasi::firstOrCreate(
                ['tenant_id' => $tenant->id, 'dosen_id' => $dosen->id, 'title' => Str::limit($title, 250, '')],
                ['source' => 'google_scholar']
            );
        }

        // Skor bidang prototipe rendah (TF-IDF teks panjang), jadi hanya 2 teratas dan berstatus pending.
        collect($row['bidang'])
            ->filter(fn (array $bidang) => $bidang['skor'] >= 3 && isset(self::BIDANG_KE_KEAHLIAN[$bidang['bidang']]))
            ->sortByDesc('skor')
            ->take(2)
            ->each(fn (array $bidang) => $dosen->keahlians()->syncWithoutDetaching([
                $keahlians[self::BIDANG_KE_KEAHLIAN[$bidang['bidang']]]->id => [
                    'tenant_id' => $tenant->id,
                    'level' => $bidang['skor'] >= 8 ? 'intermediate' : 'beginner',
                    'evidence_source' => 'Google Scholar (profiling-dosen-2025), skor ' . $bidang['skor'] . '%',
                    'validation_status' => 'pending',
                ],
            ]));
    }

    private function seedProgramStudis(Tenant $tenant): array
    {
        $informatika = ProgramStudi::query()->where('code', 'IF')->firstOrFail();
        $sistemInformasi = ProgramStudi::query()->where('code', 'SI')->firstOrFail();

        return [
            'IF' => $informatika,
            'SI' => $sistemInformasi,
            'MIK' => ProgramStudi::updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => 'MIK'],
                ['fakultas_id' => $informatika->fakultas_id, 'name' => 'Magister Ilmu Komputer', 'degree' => 'S2', 'status' => 'active']
            ),
            'PJJIF' => ProgramStudi::updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => 'PJJIF'],
                ['fakultas_id' => $informatika->fakultas_id, 'name' => 'PJJ Teknik Informatika', 'degree' => 'S1', 'status' => 'active']
            ),
        ];
    }

    /**
     * @return array<string, array<string, MataKuliah>> [prodi][nama MK]
     */
    private function seedCourses(Tenant $tenant, array $lists, array $prodis, $rumpuns): array
    {
        $rumpunByCourse = collect(self::MK_RUMPUN)->flatMap(fn (array $names, string $code) => array_fill_keys($names, $code));
        $prefix = ['IF' => 'TIF', 'SI' => 'SIF', 'MIK' => 'MIK'];
        $kurikulumSi = $this->kurikulumSiCourses($prodis['SI']);
        $courses = [];

        foreach ($lists as $prodi => $names) {
            foreach (array_values($names) as $index => $name) {
                $rumpun = $rumpunByCourse[$name] ?? null;

                if ($prodi === 'SI' && isset($kurikulumSi[$name])) {
                    $kurikulumSi[$name]->update(['rumpun_ilmu_id' => $rumpun ? $rumpuns[$rumpun]->id : null]);
                    $courses[$prodi][$name] = $kurikulumSi[$name];

                    continue;
                }

                $courses[$prodi][$name] = MataKuliah::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'code' => sprintf('%s%03d', $prefix[$prodi], $index + 1)],
                    [
                        'program_studi_id' => $prodis[$prodi]->id,
                        'rumpun_ilmu_id' => $rumpun ? $rumpuns[$rumpun]->id : null,
                        'name' => $name,
                        'sks' => 3,
                        // Semester kurikulum tidak ada di sumber; perkiraan: MK dasar/umum awal, lainnya semester 5.
                        'semester' => $prodi === 'MIK' ? 1 : (in_array($rumpun, ['MID', null], true) ? 1 : 5),
                        'type' => 'wajib',
                        'status' => 'active',
                    ]
                );
            }
        }

        return $courses;
    }

    private function kurikulumSiCourses(ProgramStudi $sistemInformasi)
    {
        return MataKuliah::query()
            ->where('program_studi_id', $sistemInformasi->id)
            ->whereHas('kurikulums', fn ($query) => $query->where('code', SistemInformasiKurikulum2022Seeder::KURIKULUM_CODE))
            ->get()
            ->keyBy('name');
    }

    /** MK SI berkode sementara (SIFnnn) dari impor sebelumnya yang kini digantikan MK Kurikulum 2022. */
    private function removeSupersededSiCourses(ProgramStudi $sistemInformasi): void
    {
        MataKuliah::withTrashed()
            ->where('program_studi_id', $sistemInformasi->id)
            ->where('code', 'like', 'SIF%')
            ->whereIn('name', $this->kurikulumSiCourses($sistemInformasi)->keys())
            ->get()
            ->each->forceDelete();
    }

    private function seedPreviousSemesters(Tenant $tenant): void
    {
        $tahun = TahunAkademik::updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => '2025/2026'],
            ['start_year' => 2025, 'end_year' => 2026, 'status' => 'closed']
        );

        Semester::updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => '2025-GANJIL'],
            ['tahun_akademik_id' => $tahun->id, 'name' => 'Ganjil', 'starts_on' => '2025-09-01', 'ends_on' => '2026-01-31', 'status' => 'closed']
        );
        Semester::updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => '2025-GENAP'],
            ['tahun_akademik_id' => $tahun->id, 'name' => 'Genap', 'starts_on' => '2026-02-15', 'ends_on' => '2026-07-15', 'status' => 'closed']
        );
    }

    private function removeDemoData(): void
    {
        Dosen::withTrashed()->whereIn('nidn', self::DEMO_DOSEN_NIDN)->get()->each->forceDelete();
        MataKuliah::withTrashed()->whereIn('code', self::DEMO_MK_CODES)->get()->each->forceDelete();
    }

    /**
     * Rumpun utama: rumpun MK yang paling sering diajar; bila tidak ada, rumpun bidang teratas; lalu default prodi.
     */
    private function dominantRumpun($taught, array $row, $rumpuns, $keahlians): ?RumpunIlmu
    {
        $fromTeaching = $taught->pluck('rumpun_ilmu_id')
            ->filter(fn ($id) => $id && $id !== $rumpuns['MID']->id)
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();

        if ($fromTeaching) {
            return $rumpuns->firstWhere('id', $fromTeaching);
        }

        $topBidang = collect($row['bidang'])->sortByDesc('skor')->first();
        if ($topBidang && $topBidang['skor'] > 0 && isset(self::BIDANG_KE_KEAHLIAN[$topBidang['bidang']])) {
            return $rumpuns->firstWhere('id', $keahlians[self::BIDANG_KE_KEAHLIAN[$topBidang['bidang']]]->rumpun_ilmu_id);
        }

        return $rumpuns[$row['prodi'] === 'SI' ? 'SIB' : 'RPL'];
    }

    private function lastEducation(string $name): ?string
    {
        if (preg_match('/\bPh\.?\s?D\b|^Dr\.?\s|,\s*Dr\.?(\s|,|$)|\bDr\.\s/i', $name)) {
            return 'S3';
        }

        // Gelar setelah koma pertama; gelar kadang disambung titik ("S.Pd.M.Si", "S.Kom.MMSI").
        $titles = Str::after($name, ',');

        return preg_match('/(^|[\s.,])(M\.\s?[A-Za-z]|MT\b|MM\b|MBA\b|MTI\b|MMSI\b|MSc\b|MKom\b|MSi\b)/', $titles) ? 'S2' : null;
    }

    /**
     * Kode sementara yang stabil dari nama, dipakai bila NIDN kosong di Data Dosen 2026
     * (11 dosen, umumnya dosen tidak tetap/baru). Ganti dengan NIDN/NUPTK asli bila tersedia.
     */
    private function placeholderNidn(string $name): string
    {
        return 'UEU' . str_pad((string) (crc32(Str::upper($name)) % 10000000), 7, '0', STR_PAD_LEFT);
    }
}
