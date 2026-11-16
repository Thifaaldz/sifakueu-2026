// Daftar layar untuk proposal-shots.cjs / proposal-wireframes.cjs, mengikuti Gambar 4.23–4.55
// Proposal TA SIFAK Revisi 41 (subbab 4.1.10) dan alur M1–M7 yang sudah disesuaikan.
// [file, akun, path, opsi].
// opsi.row: buka baris ke-n tabel; opsi.click: klik teks (aksi baris/header) lalu tunggu modal;
// opsi.inRow: klik aksi pada baris yang memuat teks; opsi.then: klik lanjutan di dalam modal; opsi.exact: cocokkan label klik persis; opsi.full: full page; opsi.mobile: viewport HP; opsi.js: skrip tambahan sebelum tangkapan.
// Tangkapan bertanda "tambahan" tidak memiliki nomor gambar di proposal, tetapi menampilkan langkah alur baru.
module.exports = [
  // 4.1.10.1 Antarmuka umum
  ['00_Umum/01_Login_Tenant_Universitas.png', 'guest', '/admin/login'], // Gambar 4.23
  ['00_Umum/02_Halaman_Tenant_Tidak_Tersedia.png', 'guest', 'https://tidakada.sifakueu.test/admin/login'], // Gambar 4.24

  // 4.1.10.2 M1 Sidang (Gambar 4.10)
  ['M1_Sidang/01_Mahasiswa_Pendaftaran_Sidang_Validasi_Syarat.png', 'mhs', '/mahasiswa/sidang-registrations'], // 4.25: status + alasan penolakan
  ['M1_Sidang/02_AdminFakultas_Verifikasi_Penetapan_Penguji.png', 'admin', '/admin/sidang-registrations', { click: 'Verifikasi & Tetapkan Penguji', then: 'Pilih salah satu opsi' }], // 4.26: rekomendasi penguji rumpun ilmu
  ['M1_Sidang/03_AdminFakultas_Kalender_Jadwal_Sidang.png', 'admin', '/admin/sidang-schedules'], // 4.27
  ['M1_Sidang/04_Dosen_Input_Hasil_Sidang_Berita_Acara.png', 'dosen', '/dosen/sidang-scores/create'], // 4.28
  ['M1_Sidang/05_Mahasiswa_Unggah_Berkas_Sidang.png', 'rina', '/mahasiswa/sidang-registrations', { click: 'Unggah Berkas' }], // tambahan

  // 4.1.10.3 M2 Surat (Gambar 4.11)
  ['M2_Surat_Menyurat/01_Mahasiswa_Katalog_Pengajuan_Surat.png', 'mhs', '/mahasiswa/surats/create'], // 4.29
  ['M2_Surat_Menyurat/02_Kaprodi_Persetujuan_Berjenjang.png', 'kaprodi', '/pimpinan/surats'], // 4.30: Setujui / Kembalikan
  ['M2_Surat_Menyurat/03_Surat_PDF_Nomor_Otomatis_QR.png', 'mhs', '/mahasiswa/surats'], // 4.31
  // 4.32: token berubah setiap seeding ulang; ganti dengan nilai surats.qr_public_token terbaru.
  ['M2_Surat_Menyurat/04_Halaman_Publik_Verifikasi_QR.png', 'guest', '/verify/letter/' + (process.env.SIFAK_QR_TOKEN || 'o3hrBcZ71JyGimdpt0I5fUpT5pEAxkY6L9xb1PwXYSM0bJGe')],
  ['M2_Surat_Menyurat/05_AdminFakultas_Arsip_Jejak_Audit.png', 'admin', '/admin/letter-archives'], // 4.33
  ['M2_Surat_Menyurat/06_Kaprodi_Kembalikan_Catatan_Perbaikan.png', 'kaprodi', '/pimpinan/surats', { click: 'Kembalikan' }], // tambahan

  // 4.1.10.4 M3 Monitoring dan Alert (Gambar 4.12)
  ['M3_Monitoring_Alert/01_Mahasiswa_Dasbor_Studi_Alert.png', 'mhs', '/mahasiswa', { full: true }], // 4.34
  ['M3_Monitoring_Alert/02_Kaprodi_Daftar_Mahasiswa_Berisiko.png', 'kaprodi', '/pimpinan/monitoring-snapshots'], // 4.35
  ['M3_Monitoring_Alert/03_Kaprodi_Detail_Alert_Eskalasi_Tindak_Lanjut.png', 'kaprodi', '/pimpinan/alerts', { click: 'Tindak lanjut' }], // 4.36

  // 4.1.10.5 M4 KRS/KHS dan Penjadwalan (Gambar 4.13, 4.14)
  ['M4_KRS_Penjadwalan/01_Mahasiswa_Unggah_KRS_KHS_SIAKAD.png', 'mhs', '/mahasiswa/krs', { click: 'Unggah KRS & KHS (SIAKAD)' }], // 4.37
  ['M4_KRS_Penjadwalan/02_Mahasiswa_Hasil_Ekstraksi_Validasi_KRS_KHS.png', 'mhs', '/mahasiswa/krs-details'], // 4.38
  ['M4_KRS_Penjadwalan/03_AdminFakultas_Peminat_Mata_Kuliah.png', 'admin', '/admin/penawaran-mata-kuliahs'], // 4.39
  ['M4_KRS_Penjadwalan/04_AdminFakultas_Penyusunan_Jadwal_Bentrok.png', 'admin', '/admin/jadwal-kuliahs'], // 4.40
  ['M4_KRS_Penjadwalan/05_AdminFakultas_Susun_Jadwal_Otomatis.png', 'admin', '/admin/jadwal-kuliahs', { click: 'Susun Jadwal Otomatis' }], // tambahan

  // 4.1.10.6 M5 Profiling Dosen (Gambar 4.15)
  ['M5_Profiling_Dosen/01_Dosen_Profil_Publikasi_Bibliometrik.png', 'admin', '/admin/dosens/48/profiling'], // 4.41
  ['M5_Profiling_Dosen/02_AdminFakultas_Plotting_TopN_Justifikasi.png', 'admin', '/admin/rekomendasi-pengampus'], // 4.42
  ['M5_Profiling_Dosen/03_AdminFakultas_Impor_Publikasi_CSV.png', 'admin', '/admin/dosen-publikasis', { click: 'Impor CSV Publikasi' }], // tambahan

  // 4.1.10.7 M6 Profiling Mahasiswa (Gambar 4.16)
  ['M6_Profiling_Mahasiswa/01_Mahasiswa_Skor_CPL_Top3_Profil_Lulusan.png', 'mhs', '/mahasiswa/mahasiswa-graduate-profile-scores'], // 4.43
  ['M6_Profiling_Mahasiswa/02_Mahasiswa_Rekomendasi_Profil_Lulusan_Karier.png', 'mhs', '/mahasiswa/student-recommendations'], // 4.44
  ['M6_Profiling_Mahasiswa/03_Kaprodi_Dasbor_Sebaran_Profil_Lulusan.png', 'kaprodi', '/pimpinan', { full: true }], // 4.45
  ['M6_Profiling_Mahasiswa/04_Mahasiswa_Input_Keahlian_Target.png', 'mhs', '/mahasiswa/mahasiswa-profiles', { click: 'Keahlian Target' }], // tambahan

  // 4.1.10.8 M7 Dokumen TA dan Repositori (Gambar 4.17)
  ['M7_Dokumen_TA_Repositori/01_Mahasiswa_Editor_Bab_TA_Komentar.png', 'rina', '/mahasiswa/ta-documents', { click: 'Tulis / Revisi Isi', inRow: 'Bab 2' }], // 4.46
  ['M7_Dokumen_TA_Repositori/02_Dosen_Review_Bab_Log_Revisi.png', 'dosen', '/dosen/ta-progress-logs'], // 4.47
  ['M7_Dokumen_TA_Repositori/03_Mahasiswa_Kompilasi_PDF_DOCX.png', 'mhs', '/mahasiswa/tugas-akhirs'], // 4.48
  ['M7_Dokumen_TA_Repositori/04_Repositori_TA_Pencarian.png', 'mhs', '/mahasiswa/repository-items'], // 4.49
  ['M7_Dokumen_TA_Repositori/05_AdminFakultas_Progres_Dokumen_TA.png', 'admin', '/admin/tugas-akhirs'], // 4.50
  ['M7_Dokumen_TA_Repositori/06_Mahasiswa_Pilih_Pembimbing_Rekomendasi.png', 'rina', '/mahasiswa/tugas-akhirs', { click: 'Pilih Pembimbing', then: 'Pilih salah satu opsi' }], // tambahan
  ['M7_Dokumen_TA_Repositori/07_Dosen_Acc_Pembimbingan.png', 'dosen', '/dosen/tugas-akhirs', { click: 'Acc Pembimbingan' }], // tambahan
  ['M7_Dokumen_TA_Repositori/08_Dosen_Nilai_Komentar_Per_Bab.png', 'dosen', '/dosen/ta-documents', { click: 'Approve', exact: true }], // tambahan

  // 4.1.10.9 Manajemen tenant dan panel Super Admin
  ['01_SuperAdmin_Panel_Pusat/01_Dasbor_Platform.png', 'superadmin', '/admin', { full: true }], // 4.51
  ['01_SuperAdmin_Panel_Pusat/02_Daftar_Tenant_Universitas.png', 'superadmin', '/admin/tenants'], // 4.52
  ['01_SuperAdmin_Panel_Pusat/03_Buat_Tenant_Validasi_Slug.png', 'superadmin', '/admin/tenants/create'], // 4.53
  ['01_SuperAdmin_Panel_Pusat/04_Konfigurasi_Tenant.png', 'superadmin', '/admin/tenants/1/edit'], // 4.54

  ['02_Rektor_WR/01_Dasbor_Agregat_Lintas_Fakultas.png', 'univ', '/admin', { full: true }],

  // 4.1.10.10 Antarmuka responsif
  ['99_Responsif_Mobile/01_Mahasiswa_Mobile_Dasbor_Lokasi_Sidang.png', 'mhs', '/mahasiswa', { mobile: true, js: "window.Alpine && Alpine.store('sidebar').close()" }], // 4.55
];
