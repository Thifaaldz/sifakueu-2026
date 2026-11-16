<?php

namespace App\Support\Access;

/**
 * Isi halaman "Modul & Hak Akses": aktor, lingkup data, dan hak akses per modul sesuai
 * Tabel 4.1 Proposal. Daftar menu diambil langsung dari RoleFeatureRegistry agar selalu sinkron.
 */
class ActorModuleRegistry
{
    /** Kode tindakan Tabel 4.1. */
    public const ACTION_CODES = [
        'L' => 'lihat',
        'B' => 'buat, ajukan, atau input',
        'S' => 'setujui atau tetapkan',
        'M' => 'pantau dasbor',
        'K' => 'kelola data, template, atau konfigurasi',
    ];

    public const MODULES = [
        'M1' => 'Sidang',
        'M2' => 'Surat',
        'M3' => 'Monitoring dan Alert',
        'M4' => 'KRS dan KHS',
        'M5' => 'Profiling Dosen',
        'M6' => 'Profiling Mahasiswa',
        'M7' => 'Dokumen TA dan Repositori',
    ];

    /**
     * Matriks hak akses Tabel 4.1 per role (role tambahan memakai hak baca).
     *
     * @return array<string, array{label: string, panel: string, scope: string, matrix: array<string, string>}>
     */
    public const ACTORS = [
        'mahasiswa' => ['label' => 'Mahasiswa', 'panel' => '/mahasiswa', 'scope' => 'Data sendiri',
            'matrix' => ['M1' => 'L,B', 'M2' => 'L,B', 'M3' => 'L', 'M4' => 'L,B', 'M6' => 'L,B', 'M7' => 'L,B']],
        'dosen' => ['label' => 'Dosen', 'panel' => '/dosen', 'scope' => 'Data diri dan mahasiswa bimbingan atau uji',
            'matrix' => ['M1' => 'L,B', 'M3' => 'L,B', 'M5' => 'L,K', 'M7' => 'L,B,S']],
        'dosen_pa' => ['label' => 'Dosen PA', 'panel' => '/dosen', 'scope' => 'Mahasiswa perwalian',
            'matrix' => ['M3' => 'L,B']],
        'dosen_pembimbing' => ['label' => 'Dosen Pembimbing', 'panel' => '/dosen', 'scope' => 'Mahasiswa bimbingan',
            'matrix' => ['M7' => 'L,B,S']],
        'dosen_penguji' => ['label' => 'Dosen Penguji', 'panel' => '/dosen', 'scope' => 'Mahasiswa yang diuji',
            'matrix' => ['M1' => 'L,B']],
        'admin_fakultas' => ['label' => 'Admin Fakultas', 'panel' => '/admin', 'scope' => 'Seluruh program studi pada fakultas',
            'matrix' => ['M1' => 'L,S,K', 'M2' => 'L,K', 'M3' => 'L,M', 'M5' => 'K', 'M6' => 'L,M', 'M7' => 'L,M']],
        'admin_prodi' => ['label' => 'Admin Prodi', 'panel' => '/admin', 'scope' => 'Program studi sendiri (hak sama dengan Admin Fakultas)',
            'matrix' => ['M1' => 'L,S,K', 'M2' => 'L,K', 'M3' => 'L,M', 'M5' => 'K', 'M6' => 'L,M', 'M7' => 'L,M']],
        'admin_universitas' => ['label' => 'Admin Universitas', 'panel' => '/admin', 'scope' => 'Seluruh fakultas pada tenant',
            'matrix' => ['M1' => 'L,S,K', 'M2' => 'L,K', 'M3' => 'L,M', 'M5' => 'K', 'M6' => 'L,M', 'M7' => 'L,M']],
        'kaprodi' => ['label' => 'Kaprodi', 'panel' => '/pimpinan', 'scope' => 'Seluruh data pada tenant',
            'matrix' => ['M1' => 'Penuh', 'M2' => 'Penuh', 'M3' => 'Penuh', 'M4' => 'Penuh', 'M5' => 'Penuh', 'M6' => 'Penuh', 'M7' => 'Penuh']],
        'dekan' => ['label' => 'Dekan', 'panel' => '/pimpinan', 'scope' => 'Seluruh data pada tenant',
            'matrix' => ['M1' => 'Penuh', 'M2' => 'Penuh', 'M3' => 'Penuh', 'M4' => 'Penuh', 'M5' => 'Penuh', 'M6' => 'Penuh', 'M7' => 'Penuh']],
        'wd' => ['label' => 'Wakil Dekan', 'panel' => '/pimpinan', 'scope' => 'Seluruh data pada tenant',
            'matrix' => ['M1' => 'Penuh', 'M2' => 'Penuh', 'M3' => 'Penuh', 'M4' => 'Penuh', 'M5' => 'Penuh', 'M6' => 'Penuh', 'M7' => 'Penuh']],
        'kbk' => ['label' => 'Koordinator KBK', 'panel' => '/pimpinan', 'scope' => 'Rumpun ilmu/KBK', 'matrix' => ['M5' => 'L']],
        'lpm' => ['label' => 'LPM / Gugus Mutu', 'panel' => '/pimpinan', 'scope' => 'Mutu akademik', 'matrix' => ['M3' => 'L', 'M6' => 'L', 'M7' => 'L']],
        'baak' => ['label' => 'BAAK', 'panel' => '/pimpinan', 'scope' => 'Administrasi akademik', 'matrix' => ['M1' => 'L', 'M7' => 'L']],
        'kepala_laboratorium' => ['label' => 'Kepala Laboratorium', 'panel' => '/pimpinan', 'scope' => 'Laboratorium', 'matrix' => ['M5' => 'L']],
    ];

    public static function forRoles(array $roles): array
    {
        $modules = [];

        foreach ($roles as $role) {
            if (isset(self::modules()[$role])) {
                $modules[$role] = self::modules()[$role];
            }
        }

        return $modules;
    }

    public static function modules(): array
    {
        $modules = [
            'super_admin' => [
                'label' => 'Super Admin Platform',
                'panel' => 'https://sifakueu.test/admin',
                'scope' => 'Platform',
                'menus' => [
                    'Dashboard',
                    'Tenant Management: Semua Tenant, Tambah Fakultas, Tenant Pending, Tenant Suspended, Provisioning Failed',
                    'Domain & Subdomain: Domain Tenant, Reserved Subdomain, Domain Validation',
                    'Provisioning: Provisioning Queue, Provisioning History, Migration Status, Retry Provisioning',
                    'Tenant Health: Database Health, Storage Health, Queue Status, Scheduler Status, Last Error',
                    'Access Management: Super Admin, Platform Operator, Tenant Admin',
                    'Backup & Restore: Backup Tenant, Backup History, Restore Tenant',
                    'Logs & Audit: Platform Audit, Provisioning Log, Tenant Audit Summary, Error Log',
                    'System: Application Version, Schema Version, Queue Worker, Scheduler, Maintenance',
                    'Settings: Base Domain, Notification, Storage, Security',
                ],
                'allowed' => [
                    'Melihat seluruh tenant',
                    'Membuat tenant baru dan subdomain tenant',
                    'Menjalankan provisioning, retry provisioning, backup, dan restore',
                    'Melihat health tenant, status migration, audit platform, dan konfigurasi global',
                    'Suspend dan reactivate tenant',
                ],
                'denied' => [
                    'Tidak melakukan approval akademik tenant',
                    'Tidak menginput nilai sidang',
                    'Tidak mengubah KRS atau dokumen TA mahasiswa secara default',
                ],
            ],
        ];

        $features = RoleFeatureRegistry::features();

        foreach (self::ACTORS as $role => $actor) {
            $modules[$role] = [
                'label' => $actor['label'],
                'panel' => '{tenant}' . $actor['panel'],
                'scope' => $actor['scope'],
                'menus' => collect($features[$role] ?? [])
                    ->map(fn (array $items, string $group) => $group . ': ' . implode(', ', $items))
                    ->values()
                    ->all(),
                'allowed' => collect($actor['matrix'])
                    ->map(fn (string $codes, string $module) => $module . ' ' . self::MODULES[$module] . ' — ' . self::describe($codes))
                    ->values()
                    ->all(),
                'denied' => collect(self::MODULES)
                    ->reject(fn (string $name, string $module) => isset($actor['matrix'][$module]))
                    ->map(fn (string $name, string $module) => $module . ' ' . $name . ' — tidak ada akses')
                    ->values()
                    ->all(),
            ];
        }

        return $modules;
    }

    private static function describe(string $codes): string
    {
        if ($codes === 'Penuh') {
            return 'seluruh tindakan';
        }

        return collect(explode(',', $codes))
            ->map(fn (string $code) => self::ACTION_CODES[trim($code)] ?? $code)
            ->implode('; ');
    }
}
