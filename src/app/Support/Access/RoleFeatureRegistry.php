<?php

namespace App\Support\Access;

use App\Filament\Admin\Resources as R;
use Filament\Resources\Resource;

/**
 * Daftar fitur (menu) per role sesuai dokumen "Aktor, Menu, dan Hak Akses SIFAK".
 *
 * Menu yang tampil = fitur role ini ∩ permission user (canViewAny). Akun multi-role
 * (mis. dosen PA + pembimbing + penguji) mendapat gabungan fitur. Resource di luar
 * daftar ini ditolak oleh middleware EnforceRoleFeatures.
 */
class RoleFeatureRegistry
{
    /** Urutan grup di sidebar & dashboard: satu grup per modul proposal (M1–M7). */
    public const GROUP_ORDER = [
        'M1 Sidang',
        'M2 Surat',
        'M3 Monitoring',
        'M4 KRS & KHS',
        'M5 Profil Dosen',
        'M6 Profil Mahasiswa',
        'M7 Tugas Akhir',
        'Pengaturan',
        'Data Master',
        'Pengguna & Sistem',
    ];

    /** Grup pendukung yang tertutup secara default agar sidebar tetap ringkas. */
    public const COLLAPSED_GROUPS = ['Pengaturan', 'Data Master', 'Pengguna & Sistem'];

    public const GROUP_ICONS = [
        'M1 Sidang' => 'heroicon-o-academic-cap',
        'M2 Surat' => 'heroicon-o-envelope',
        'M3 Monitoring' => 'heroicon-o-bell-alert',
        'M4 KRS & KHS' => 'heroicon-o-calendar-days',
        'M5 Profil Dosen' => 'heroicon-o-identification',
        'M6 Profil Mahasiswa' => 'heroicon-o-chart-bar',
        'M7 Tugas Akhir' => 'heroicon-o-document-text',
        'Pengaturan' => 'heroicon-o-adjustments-horizontal',
        'Data Master' => 'heroicon-o-circle-stack',
        'Pengguna & Sistem' => 'heroicon-o-shield-check',
    ];

    public const ROLE_LABELS = [
        'super_admin' => 'Super Admin',
        'admin_universitas' => 'Admin Universitas',
        'admin_fakultas' => 'Admin Fakultas / TU',
        'admin_prodi' => 'Admin Prodi',
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'dosen_pa' => 'Dosen PA',
        'dosen_pembimbing' => 'Dosen Pembimbing',
        'dosen_penguji' => 'Dosen Penguji',
        'kaprodi' => 'Kaprodi',
        'dekan' => 'Dekan',
        'wd' => 'Wakil Dekan',
        'kbk' => 'Koordinator KBK',
        'lpm' => 'LPM / Gugus Mutu',
        'baak' => 'BAAK',
        'kepala_laboratorium' => 'Kepala Laboratorium',
        'alumni' => 'Alumni',
    ];

    /**
     * Menu per role mengikuti Tabel 4.1 Proposal (aktor dan hak akses per modul):
     * Mahasiswa (data sendiri), Dosen (data diri dan mahasiswa bimbingan/uji), Admin Fakultas
     * (seluruh prodi pada fakultas), Kaprodi/Dekan/Wakil Dekan (penuh M1–M7).
     * Hanya layar yang dibutuhkan alur M1–M7 yang tampil; tabel teknis diakses dari layar induknya.
     *
     * @return array<string, array<string, array<class-string<resource>, string>>> role => group => [resource => label]
     */
    public static function features(): array
    {
        $pengaturan = [
            R\SidangTypeResource::class => 'Jenis Sidang',
            R\SidangRequirementResource::class => 'Syarat Sidang',
            R\SidangRubricResource::class => 'Rubrik Sidang',
            R\JenisSuratResource::class => 'Jenis Surat',
            R\LetterFormFieldResource::class => 'Formulir Surat',
            R\LetterTemplateResource::class => 'Template Surat',
            R\ApprovalFlowResource::class => 'Alur Persetujuan',
            R\ApprovalFlowStepResource::class => 'Jenjang Persetujuan',
            R\TaSectionResource::class => 'Struktur Bab TA',
        ];

        $dataMaster = [
            R\FakultasResource::class => 'Profil Fakultas',
            R\ProgramStudiResource::class => 'Program Studi',
            R\MahasiswaResource::class => 'Mahasiswa',
            R\DosenResource::class => 'Dosen',
            R\KurikulumResource::class => 'Kurikulum',
            R\MataKuliahResource::class => 'Mata Kuliah',
            R\CplResource::class => 'CPL',
            R\IndikatorKinerjaResource::class => 'Indikator Kinerja (IK) & Pemetaan CPMK',
            R\PloResource::class => 'PLO',
            R\PemetaanCplPloResource::class => 'Pemetaan CPL–PLO',
            R\GraduateProfileResource::class => 'Profil Lulusan',
            R\RumpunIlmuResource::class => 'Rumpun Ilmu',
            R\KeahlianResource::class => 'Keahlian',
            R\TahunAkademikResource::class => 'Tahun Akademik',
            R\SemesterResource::class => 'Semester',
            R\RuanganResource::class => 'Ruangan',
        ];

        // Admin Fakultas (Tabel 4.1, Revisi 57) — M1 L,S,K; M2 L,K; M3 L,M; M4 –; M5 K; M6 L,M; M7 L,M.
        $adminFakultas = [
            'M1 Sidang' => [
                R\SidangRegistrationResource::class => 'Konfirmasi Kesediaan Penguji',
                R\SidangAssignmentResource::class => 'Status Penguji',
                R\SidangScheduleResource::class => 'Jadwal Sidang',
                R\SidangResultResource::class => 'Hasil Sidang',
                R\SidangMinuteResource::class => 'Berita Acara',
            ],
            'M2 Surat' => [
                R\SuratResource::class => 'Pengajuan Surat',
                R\LetterArchiveResource::class => 'Arsip Surat',
            ],
            'M3 Monitoring' => [
                R\MonitoringSnapshotResource::class => 'Status Studi Mahasiswa',
                R\AlertResource::class => 'Alert Akademik',
            ],
            'M5 Profil Dosen' => [
                R\DosenPublikasiResource::class => 'Impor Publikasi Dosen (CSV)',
            ],
            'M6 Profil Mahasiswa' => [
                R\MahasiswaProfileResource::class => 'Profil Mahasiswa',
                R\MahasiswaGraduateProfileScoreResource::class => 'Sebaran Profil Lulusan',
            ],
            'M7 Tugas Akhir' => [
                R\TugasAkhirResource::class => 'Progres Dokumen TA',
                R\TaProgressLogResource::class => 'Log Revisi',
                R\RepositoryItemResource::class => 'Repositori TA',
            ],
            'Pengaturan' => $pengaturan,
            'Data Master' => $dataMaster,
            'Pengguna & Sistem' => [
                R\UserResource::class => 'Pengguna',
                R\AuditLogResource::class => 'Jejak Audit',
                R\SifakNotificationResource::class => 'Notifikasi',
            ],
        ];

        // Kaprodi, Dekan, dan Wakil Dekan — akses penuh M1–M7 (termasuk konfigurasi modul).
        $pimpinan = array_replace_recursive(array_intersect_key($adminFakultas, array_flip(['M1 Sidang', 'M2 Surat', 'M3 Monitoring', 'M5 Profil Dosen', 'M6 Profil Mahasiswa', 'M7 Tugas Akhir', 'Pengaturan'])), [
            'M1 Sidang' => [
                R\SidangRegistrationResource::class => 'Persetujuan & Perubahan Penguji',
                R\SidangAssignmentResource::class => 'Status Penguji',
            ],
            'M2 Surat' => [R\SuratResource::class => 'Persetujuan Surat'],
            'M3 Monitoring' => [
                R\AlertEscalationResource::class => 'Eskalasi Masuk',
                R\MonitoringRuleResource::class => 'Aturan & Ambang Alert',
            ],
            'M4 KRS & KHS' => [
                R\KrsResource::class => 'KRS & KHS Mahasiswa',
                R\KrsDetailResource::class => 'Mata Kuliah & Nilai',
            ],
            'M5 Profil Dosen' => [
                R\RumpunIlmuResource::class => 'Dasbor Rumpun Ilmu & Statistik Dosen',
                R\DosenProfilResource::class => 'Profil Dosen',
                R\DosenPublikasiResource::class => 'Publikasi Dosen',
                R\RekomendasiPengampuResource::class => 'Rekomendasi Dosen Pengajar per MK',
                R\BebanDosenResource::class => 'Beban Dosen',
            ],
            'M6 Profil Mahasiswa' => [
                R\MahasiswaIkScoreResource::class => 'Capaian IK Mahasiswa',
                R\MahasiswaCplScoreResource::class => 'Capaian CPL Mahasiswa',
                R\StudentRecommendationResource::class => 'Rekomendasi Profil Lulusan',
                R\CompetencyGapResource::class => 'Gap CPL',
            ],
        ]);

        $features = [
            // Mahasiswa — M1 L,B; M2 L,B; M3 L; M4 L,B; M6 L,B; M7 L,B (data sendiri).
            'mahasiswa' => [
                'M1 Sidang' => [
                    R\SidangRegistrationResource::class => 'Pendaftaran Sidang',
                    R\SidangScheduleResource::class => 'Jadwal Sidang',
                    R\SidangResultResource::class => 'Hasil Sidang',
                    R\SidangRevisionResource::class => 'Revisi Sidang',
                ],
                'M2 Surat' => [
                    R\SuratResource::class => 'Pengajuan Surat',
                ],
                'M3 Monitoring' => [
                    R\AlertResource::class => 'Peringatan Studi',
                ],
                'M4 KRS & KHS' => [
                    R\KrsResource::class => 'Unggah KRS & KHS',
                    R\KrsDetailResource::class => 'Mata Kuliah & Nilai',
                ],
                'M6 Profil Mahasiswa' => [
                    R\MahasiswaProfileResource::class => 'Profil & Keahlian Target',
                    R\MahasiswaIkScoreResource::class => 'Capaian IK',
                    R\MahasiswaCplScoreResource::class => 'Capaian CPL',
                    R\MahasiswaGraduateProfileScoreResource::class => 'Tiga Profil Lulusan Teratas',
                    R\StudentRecommendationResource::class => 'Rekomendasi Profil Lulusan',
                ],
                'M7 Tugas Akhir' => [
                    R\TugasAkhirResource::class => 'Judul & Pembimbing',
                    R\TaDocumentResource::class => 'Bab Tugas Akhir',
                    R\TaCommentResource::class => 'Komentar Pembimbing',
                    R\RepositoryItemResource::class => 'Repositori TA',
                ],
            ],

            // Dosen — M1 L,B; M3 L,B; M5 L,K; M7 L,B,S (data diri dan mahasiswa bimbingan/uji).
            'dosen' => [
                'M1 Sidang' => [
                    R\SidangAssignmentResource::class => 'Konfirmasi Kesediaan Menguji',
                ],
                'M5 Profil Dosen' => [
                    R\DosenProfilResource::class => 'Profil Saya',
                    R\DosenPublikasiResource::class => 'Publikasi',
                    R\DosenSertifikasiResource::class => 'Sertifikasi',
                    R\RiwayatMengajarResource::class => 'Riwayat Mengajar',
                    R\DosenPreferensiMkResource::class => 'Preferensi Mata Kuliah',
                ],
            ],
            'dosen_pa' => [
                'M3 Monitoring' => [
                    R\AlertResource::class => 'Alert Mahasiswa PA',
                ],
            ],
            'dosen_pembimbing' => [
                'M7 Tugas Akhir' => [
                    R\TugasAkhirResource::class => 'Permohonan & Bimbingan',
                    R\TaDocumentResource::class => 'Review Bab',
                    R\TaCommentResource::class => 'Komentar',
                    R\TaProgressLogResource::class => 'Log Revisi',
                ],
            ],
            'dosen_penguji' => [
                'M1 Sidang' => [
                    R\SidangScheduleResource::class => 'Jadwal Menguji',
                    R\SidangScoreResource::class => 'Input Nilai Sidang',
                    R\SidangRevisionResource::class => 'Revisi Sidang',
                ],
            ],

            'admin_fakultas' => $adminFakultas,
            // Proposal: Admin Fakultas mengurus fakultas sekaligus program studinya.
            'admin_prodi' => $adminFakultas,
            'kaprodi' => $pimpinan,
            'dekan' => $pimpinan,
            'wd' => $pimpinan,

            // Peran tambahan di luar lima aktor proposal: akses baca sesuai fungsinya.
            'kbk' => [
                'M5 Profil Dosen' => [
                    R\DosenProfilResource::class => 'Profil Dosen',
                    R\DosenPublikasiResource::class => 'Publikasi Dosen',
                    R\MatriksKesesuaianResource::class => 'Matriks Kesesuaian',
                    R\RekomendasiPengampuResource::class => 'Rekomendasi Pengampu',
                ],
                'Data Master' => [
                    R\RumpunIlmuResource::class => 'Rumpun Ilmu',
                    R\KeahlianResource::class => 'Keahlian',
                    R\KbkResource::class => 'KBK',
                ],
            ],
            'lpm' => [
                'M3 Monitoring' => [R\MonitoringSnapshotResource::class => 'Status Studi Mahasiswa'],
                'M6 Profil Mahasiswa' => [
                    R\MahasiswaCplScoreResource::class => 'Capaian CPL',
                    R\MahasiswaGraduateProfileScoreResource::class => 'Sebaran Profil Lulusan',
                    R\CompetencyGapResource::class => 'Gap CPL',
                ],
                'M7 Tugas Akhir' => [R\RepositoryItemResource::class => 'Repositori TA'],
                'Data Master' => [
                    R\CplResource::class => 'CPL',
                    R\PloResource::class => 'PLO',
                    R\GraduateProfileResource::class => 'Profil Lulusan',
                ],
            ],
            'baak' => [
                'M1 Sidang' => [
                    R\SidangResultResource::class => 'Hasil Sidang',
                    R\SidangMinuteResource::class => 'Berita Acara',
                ],
                'M7 Tugas Akhir' => [R\RepositoryItemResource::class => 'Repositori TA'],
                'Data Master' => [R\MahasiswaResource::class => 'Mahasiswa'],
            ],
            'kepala_laboratorium' => [
                'M5 Profil Dosen' => [
                    R\DosenProfilResource::class => 'Profil Dosen',
                    R\DosenPublikasiResource::class => 'Publikasi Dosen',
                    R\BebanDosenResource::class => 'Beban Dosen',
                ],
            ],
        ];

        // Admin Universitas = Admin Fakultas lintas fakultas + kelola fakultas dan role.
        $features['admin_universitas'] = $adminFakultas;
        $features['admin_universitas']['Data Master'][R\FakultasResource::class] = 'Fakultas';
        $features['admin_universitas']['Pengguna & Sistem'][\BezhanSalleh\FilamentShield\Resources\RoleResource::class] = 'Role & Hak Akses';

        return $features;
    }

    /**
     * Gabungan fitur untuk sekumpulan role, terurut sesuai GROUP_ORDER.
     *
     * @param  array<int, string>  $roles
     * @return array<string, array<class-string<resource>, string>>
     */
    public static function forRoles(array $roles): array
    {
        $features = self::features();
        $merged = [];

        foreach ($roles as $role) {
            foreach ($features[$role] ?? [] as $group => $items) {
                foreach ($items as $resource => $label) {
                    if (! self::alreadyListed($merged, $resource)) {
                        $merged[$group][$resource] = $label;
                    }
                }
            }
        }

        uksort($merged, fn (string $a, string $b) => self::groupIndex($a) <=> self::groupIndex($b));

        return $merged;
    }

    /**
     * @param  array<int, string>  $roles
     * @return array<int, class-string<resource>>
     */
    public static function allowedResources(array $roles): array
    {
        return collect(self::forRoles($roles))->flatMap(fn (array $items) => array_keys($items))->unique()->values()->all();
    }

    public static function hasFeatures(array $roles): bool
    {
        return collect($roles)->contains(fn (string $role) => array_key_exists($role, self::features()));
    }

    public static function roleLabels(array $roles): array
    {
        return collect($roles)->map(fn (string $role) => self::ROLE_LABELS[$role] ?? $role)->values()->all();
    }

    /**
     * Fitur yang benar-benar dapat dibuka user (registry ∩ permission).
     *
     * @return array<string, array<int, array{resource: class-string<resource>, label: string, url: string, icon: ?string}>>
     */
    public static function visibleFor($user): array
    {
        if (! $user) {
            return [];
        }

        $result = [];

        foreach (self::forRoles($user->getRoleNames()->all()) as $group => $items) {
            foreach ($items as $resource => $label) {
                /** @var class-string<resource> $resource */
                if (! class_exists($resource) || ! self::registeredInPanel($resource) || ! $resource::canViewAny()) {
                    continue;
                }

                $result[$group][] = [
                    'resource' => $resource,
                    'label' => $label,
                    'url' => $resource::getUrl(),
                    'icon' => $resource::getNavigationIcon(),
                ];
            }
        }

        return $result;
    }

    public static function registeredInPanel(string $resource): bool
    {
        return in_array($resource, \Filament\Facades\Filament::getCurrentPanel()?->getResources() ?? [], true);
    }

    private static function alreadyListed(array $merged, string $resource): bool
    {
        foreach ($merged as $items) {
            if (array_key_exists($resource, $items)) {
                return true;
            }
        }

        return false;
    }

    private static function groupIndex(string $group): int
    {
        $index = array_search($group, self::GROUP_ORDER, true);

        return $index === false ? 999 : $index;
    }
}
