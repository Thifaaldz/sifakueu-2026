<?php

namespace App\Events\Sifak;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Event "KRS dan KHS tersimpan" (Gambar 4.13) yang memicu pemantauan studi (M3),
 * perhitungan peminat/penjadwalan (M4), dan profiling mahasiswa (M6).
 */
class KrsKhsStored
{
    use Dispatchable;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $mahasiswaId,
        public readonly int $krsId,
    ) {}
}
