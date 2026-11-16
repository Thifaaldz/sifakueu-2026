<?php

/*
 * Parameter alur bisnis M1–M7 sesuai Proposal TA SIFAK Revisi 57 (BPMN subbab 4.1.4,
 * flowchart subbab 4.1.5, aturan bisnis Tabel 4.5). Nilai di sini adalah default; ambang per tenant disimpan pada
 * tabel konfigurasi masing-masing modul (monitoring_rules, sidang_requirements, dll.).
 */

return [
    // true = job latar belakang dijalankan sinkron (berguna bila queue worker belum berjalan).
    'sync_jobs' => (bool) env('SIFAK_SYNC_JOBS', false),

    'm1' => [
        // Gambar 4.10: rekomendasi penguji yang tersedia, sejalan rumpun ilmu, dan belum 10 sidang;
        // disetujui Kaprodi, dikonfirmasi kesediaannya, lalu dijadwalkan bebas bentrok.
        'examiner_recommendation_limit' => 5,
        'required_examiners' => 2,
        // Tabel 4.5: setiap dosen paling banyak menguji 10 sidang.
        'max_exams_per_dosen' => (int) env('SIFAK_MAX_EXAMS_PER_DOSEN', 10),
        // Cakupan hitungan batas sidang: 'semester' (semester pendaftaran) atau 'all' (seluruh periode).
        'max_exams_scope' => env('SIFAK_MAX_EXAMS_SCOPE', 'semester'),
        // Alokasi jadwal sidang otomatis (tanggal, ruang, waktu) bebas bentrok.
        'slot_days_ahead' => 21,
        'slot_start_times' => ['08:00', '10:00', '13:00', '15:00'],
        'working_days' => [1, 2, 3, 4, 5],
        'min_days_from_today' => 3,
    ],

    'm3' => [
        // Tabel 4.5: alert tingkat tinggi wajib dieskalasi paling lambat tiga hari.
        'escalation_days' => [
            'high' => 3,
            'medium' => 7,
            'low' => 14,
        ],
        'escalate_to_role' => 'kaprodi',
        'min_ipk' => 2.5,
        'critical_ipk' => 2.0,
        // SKS lulus kurang dari 50% kurikulum pada semester 6.
        'sks_check_semester' => 6,
        'sks_min_ratio' => 0.5,
    ],

    'm4' => [
        // Gambar 4.13: pemeriksaan jenis dan ukuran berkas KRS/KHS hasil unduhan SIAKAD.
        'upload_extensions' => ['pdf', 'csv', 'txt', 'xlsx'],
        'upload_max_kb' => 5120,
        'default_total_sks' => 144,
        // Revisi 57: M4 hanya unggah, validasi, dan penyimpanan KRS/KHS (tanpa jadwal kuliah).
        // Konversi huruf mutu KHS ke angka (skala 0-100) dan bobot (0-4).
        'grade_scale' => [
            'A' => [4.0, 90], 'A-' => [3.75, 85], 'B+' => [3.5, 80], 'B' => [3.0, 75], 'B-' => [2.75, 70],
            'C+' => [2.5, 65], 'C' => [2.0, 60], 'D' => [1.0, 50], 'E' => [0.0, 30],
        ],
        'passing_grades' => ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C'],
    ],

    'm5' => [
        // Gambar 4.14: rumpun ilmu ditetapkan bila skor TF-IDF/cosine minimal sebesar ini.
        'rumpun_min_score' => 10,
        'publication_import_sources' => ['google_scholar', 'sinta', 'scopus', 'manual'],
        // Ketersediaan: dosen berstatus beban "overload" tidak direkomendasikan.
        'unavailable_workload_statuses' => ['overload'],
    ],

    'm6' => [
        // Tabel 4.5: rekomendasi profil lulusan setelah SKS ditempuh minimal 50% kurikulum.
        'min_curriculum_ratio' => 0.5,
        'top_profiles' => 3,
        'cpl_target' => 80,
        'target_skill_weight' => 0.25,
    ],

    'm7' => [
        'supervisor_recommendation_limit' => 5,
        // Bagian wajib yang diinput mahasiswa berbasis template.
        'required_sections' => ['DAFTAR_ISI', 'BAB_1', 'BAB_2', 'BAB_3', 'BAB_4', 'BAB_5', 'DAFTAR_PUSTAKA'],
        'min_bibliography_entries' => 5,
        'compile_formats' => ['pdf', 'docx'],
    ],
];
