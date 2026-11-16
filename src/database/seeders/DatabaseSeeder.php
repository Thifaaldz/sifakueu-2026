<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PruneTenantSeeder::class,
            RoleSeeder::class,
            EsaUnggulTenantSeeder::class,
            FasilkomAcademicSeeder::class,
            FasilkomActorSeeder::class,
            // Dosen FASILKOM asli (Data Dosen 2026 + publikasi Google Scholar); memanggil
            // SistemInformasiKurikulum2022Seeder (Kurikulum 2022, RPS dummy) terlebih dahulu.
            FasilkomDosenProfilingSeeder::class,
            // Kurikulum OBE SI 2026: RPS asli + CPL & IK resmi SIAKAD.
            SistemInformasiKurikulumObeSeeder::class,
        ]);
    }
}
