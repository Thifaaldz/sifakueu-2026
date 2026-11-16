<?php

return [
    'sections' => [
        ['code' => 'FRONT_MATTER', 'name' => 'Halaman Awal', 'sequence' => 10, 'required' => false, 'template_type' => 'front_matter'],
        ['code' => 'DAFTAR_ISI', 'name' => 'Daftar Isi', 'sequence' => 15, 'required' => true, 'template_type' => 'toc'],
        ['code' => 'BAB_1', 'name' => 'Bab 1', 'sequence' => 20, 'required' => true, 'template_type' => 'chapter'],
        ['code' => 'BAB_2', 'name' => 'Bab 2', 'sequence' => 30, 'required' => true, 'template_type' => 'chapter'],
        ['code' => 'BAB_3', 'name' => 'Bab 3', 'sequence' => 40, 'required' => true, 'template_type' => 'chapter'],
        ['code' => 'BAB_4', 'name' => 'Bab 4', 'sequence' => 50, 'required' => true, 'template_type' => 'chapter'],
        ['code' => 'BAB_5', 'name' => 'Bab 5', 'sequence' => 60, 'required' => true, 'template_type' => 'chapter'],
        ['code' => 'DAFTAR_PUSTAKA', 'name' => 'Daftar Pustaka', 'sequence' => 70, 'required' => true, 'template_type' => 'bibliography'],
        ['code' => 'LAMPIRAN', 'name' => 'Lampiran', 'sequence' => 80, 'required' => false, 'template_type' => 'appendix'],
    ],
    // Template isi per jenis bagian (dokumen TA diinput berbasis template tenant).
    'templates' => [
        'toc' => "DAFTAR ISI\nBAB 1 PENDAHULUAN\n1.1 Latar Belakang\n1.2 Rumusan Masalah\n1.3 Tujuan\nBAB 2 TINJAUAN PUSTAKA\nBAB 3 METODOLOGI PENELITIAN\nBAB 4 HASIL DAN PEMBAHASAN\nBAB 5 PENUTUP\nDAFTAR PUSTAKA",
        'chapter' => "JUDUL BAB\n\nSubbab 1\nTuliskan isi subbab di sini.\n\nSubbab 2\nTuliskan isi subbab di sini.",
        'bibliography' => "Nama, A. (Tahun). Judul tulisan. Nama Jurnal, Volume(Nomor), halaman.\nNama, B., & Nama, C. (Tahun). Judul buku. Penerbit.",
        'front_matter' => "HALAMAN JUDUL\nLEMBAR PENGESAHAN\nABSTRAK\nKATA PENGANTAR",
        'appendix' => 'LAMPIRAN',
    ],
    'upload' => [
        'extensions' => ['pdf', 'docx', 'xlsx', 'csv', 'png', 'jpg', 'jpeg', 'zip'],
        'max_kb' => 20480,
    ],
    'repository' => [
        'default_access_level' => 'internal',
    ],
];
