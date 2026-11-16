// Sumber konten bersama untuk PPT, PDF, dan lembar kebutuhan data penjabaran alur SIFAK M1–M7.
// Screenshot diambil dari sistem berjalan: node scripts/qa/proposal-shots.cjs (docs/mockup/screenshots_sistem).
// Jumlah data = hitungan baris DB tenant fasilkom saat dokumen dibuat (2 November 2026).

const S = (file, caption, fig) => ({ file, caption, fig });

const modules = [
  {
    code: 'M1', name: 'Sidang', fig: 'Gambar 4.10', color: 'accent1',
    actors: 'Mahasiswa, Admin Fakultas, Dosen Penguji',
    summary: 'Pendaftaran sempro/sidang TA divalidasi otomatis, penguji ditetapkan dari rekomendasi rumpun ilmu, jadwal dialokasikan tanpa bentrok, lalu hasil dan berita acara dibuat otomatis.',
    steps: [
      ['Daftar & unggah berkas', 'Mahasiswa mengisi pendaftaran, mengunggah berkas, lalu Submit.'],
      ['Validasi syarat', 'Sistem memeriksa SKS, IPK, prasyarat MK, berkas, pembimbing, dan kesiapan TA. Bila gagal: ditolak + alasan.'],
      ['Verifikasi & penguji', 'Admin memverifikasi dan memilih 2 penguji dari rekomendasi rumpun ilmu (≠ pembimbing).'],
      ['Jadwal bebas bentrok', 'Sistem mencari slot tanggal, waktu, dan ruang; notifikasi ke semua pihak.'],
      ['Nilai & berita acara', 'Penguji menginput nilai dan revisi; berita acara PDF dan status studi diperbarui.'],
      ['Arsip ke M7', 'Sidang TA lulus → dokumen TA final masuk repositori.'],
    ],
    screens: [
      S('M1_Sidang/01_Mahasiswa_Pendaftaran_Sidang_Validasi_Syarat.png', 'Mahasiswa: kartu pendaftaran dengan progres status dan jadwal', '4.25'),
      S('M1_Sidang/05_Mahasiswa_Unggah_Berkas_Sidang.png', 'Mahasiswa: unggah berkas sidang', 'tambahan'),
      S('M1_Sidang/02_AdminFakultas_Verifikasi_Penetapan_Penguji.png', 'Admin Fakultas: verifikasi & penetapan penguji', '4.26'),
      S('M1_Sidang/03_AdminFakultas_Kalender_Jadwal_Sidang.png', 'Admin Fakultas: kalender jadwal sidang', '4.27'),
      S('M1_Sidang/04_Dosen_Input_Hasil_Sidang_Berita_Acara.png', 'Dosen: input hasil sidang & berita acara', '4.28'),
    ],
    data: [
      ['Jenis sidang & syarat', 'MIN_SKS, MIN_IPK, prasyarat MK, berkas wajib per jenis (Sempro, Sidang TA)', 'Konfigurasi Admin', 'sidang_types / sidang_requirements', '2 jenis / 14 syarat', true],
      ['IPK & SKS lulus mahasiswa', 'Diambil dari KHS yang diunggah', 'M4 (KRS/KHS)', 'krs, krs_details', 'dari M4', true],
      ['Tugas akhir & pembimbing', 'Judul, pembimbing yang sudah acc, status dokumen TA', 'M7', 'tugas_akhirs', '3', true],
      ['Rumpun ilmu & beban dosen', 'Dasar rekomendasi penguji', 'M5', 'dosens.rumpun_ilmu_id', '73 dosen', true],
      ['Ruangan & slot waktu', 'Nama ruang, kapasitas, jam operasional', 'Data master', 'ruangans', '2 (perlu dilengkapi)', true],
      ['Berkas sidang', 'PDF/JPG/PNG/ZIP: berkas administrasi, naskah', 'Unggahan mahasiswa', 'sidang_files', '-', true],
      ['Komponen nilai', 'Bobot penilaian penguji', 'Konfigurasi Admin', 'sidang_scores', '-', false],
    ],
  },
  {
    code: 'M2', name: 'Surat Menyurat', fig: 'Gambar 4.11', color: 'accent2',
    actors: 'Mahasiswa/Dosen (pemohon), Kaprodi/Dekan, Admin Fakultas',
    summary: 'Pengajuan surat mengisi template otomatis, disetujui berjenjang, diberi nomor unik berurutan, dibuat PDF ber-QR, lalu diarsipkan.',
    steps: [
      ['Ajukan surat', 'Pemohon memilih jenis surat, mengisi form dinamis, melampirkan berkas.'],
      ['Isi template', 'Sistem mengisi template dengan data pemohon (nama, NIM/NIDN, prodi, fakultas).'],
      ['Persetujuan berjenjang', 'Rute sesuai konfigurasi tenant; pejabat Setujui atau Kembalikan + catatan.'],
      ['Nomor otomatis', 'Nomor surat dibuat dalam transaksi (unik & berurutan).'],
      ['PDF + QR', 'Job membuat PDF dengan QR verifikasi publik.'],
      ['Arsip & notifikasi', 'Surat diarsipkan dengan jejak audit; pemohon diberi tahu.'],
    ],
    screens: [
      S('M2_Surat_Menyurat/01_Mahasiswa_Katalog_Pengajuan_Surat.png', 'Mahasiswa: form pengajuan surat', '4.29'),
      S('M2_Surat_Menyurat/03_Surat_PDF_Nomor_Otomatis_QR.png', 'Mahasiswa: kartu surat dengan tahap & nomor', '4.31'),
      S('M2_Surat_Menyurat/02_Kaprodi_Persetujuan_Berjenjang.png', 'Kaprodi: persetujuan berjenjang', '4.30'),
      S('M2_Surat_Menyurat/06_Kaprodi_Kembalikan_Catatan_Perbaikan.png', 'Kaprodi: kembalikan dengan catatan', 'tambahan'),
      S('M2_Surat_Menyurat/04_Halaman_Publik_Verifikasi_QR.png', 'Publik: verifikasi keaslian lewat QR', '4.32'),
      S('M2_Surat_Menyurat/05_AdminFakultas_Arsip_Jejak_Audit.png', 'Admin Fakultas: arsip & jejak audit', '4.33'),
    ],
    data: [
      ['Jenis surat & template', 'Kode, nama, isi template dengan placeholder, field form, lampiran wajib', 'Konfigurasi Admin', 'jenis_surats', '1 (perlu ditambah)', true],
      ['Alur persetujuan', 'Urutan peran penyetuju per jenis surat', 'Konfigurasi tenant', 'approval_flows', '1', true],
      ['Data pemohon', 'Nama, NIM/NIDN, prodi, fakultas, semester', 'Profil pengguna', 'users, mahasiswas, dosens', 'otomatis', true],
      ['Format & urutan nomor', 'Pola nomor (mis. 001/FASILKOM/XI/2026) dan sequence per tahun', 'Konfigurasi tenant', 'letter sequences', '-', true],
      ['Pejabat penandatangan', 'Akun & peran Kaprodi, Dekan, WD', 'Data pengguna', 'users + roles', 'tersedia', true],
    ],
  },
  {
    code: 'M3', name: 'Monitoring & Alert', fig: 'Gambar 4.12', color: 'accent4',
    actors: 'Sistem (rule engine), Mahasiswa, Dosen PA, Kaprodi',
    summary: 'Setiap data KHS baru dievaluasi oleh rule engine; pelanggaran menjadi alert berwarna sesuai risiko, diteruskan ke Dosen PA, dan dieskalasi ke Kaprodi bila tidak ditindaklanjuti.',
    steps: [
      ['Data akademik masuk', 'KHS tersimpan (M4) atau hasil sidang (M1) memicu evaluasi.'],
      ['Rule engine', 'Aturan IPK < 2,5; SKS lulus < 50% pada semester ≥ 6; belum sempro; dll.'],
      ['Snapshot dasbor', 'Bila aman, dasbor status studi diperbarui.'],
      ['Alert + notifikasi', 'Alert merah/kuning dibuat dengan batas waktu; Dosen PA diberi tahu.'],
      ['Eskalasi otomatis', 'Scheduler tiap jam: lewat batas → eskalasi ke Kaprodi (risiko tinggi maks. 3 hari).'],
      ['Tindak lanjut & tutup', 'Tindak lanjut dicatat; alert ditutup.'],
    ],
    screens: [
      S('M3_Monitoring_Alert/01_Mahasiswa_Dasbor_Studi_Alert.png', 'Mahasiswa: dasbor status studi & peringatan', '4.34'),
      S('M3_Monitoring_Alert/02_Kaprodi_Daftar_Mahasiswa_Berisiko.png', 'Kaprodi: daftar mahasiswa berisiko', '4.35'),
      S('M3_Monitoring_Alert/03_Kaprodi_Detail_Alert_Eskalasi_Tindak_Lanjut.png', 'Kaprodi: tindak lanjut & tutup alert', '4.36'),
    ],
    data: [
      ['Aturan & ambang', 'Kode aturan, indikator, ambang, tingkat risiko, batas waktu tindak lanjut', 'Konfigurasi Admin', 'monitoring_rules', '11 aturan', true],
      ['IPK, SKS lulus, semester', 'Hasil ekstraksi KHS', 'M4', 'krs, krs_details', 'dari M4', true],
      ['Status sempro / sidang', 'Sudah daftar/lulus sempro & sidang TA', 'M1', 'sidang_registrations', '3', true],
      ['Relasi Dosen PA', 'Dosen PA tiap mahasiswa (penerima alert), tercatat pada KRS', 'M4 / Admin', 'krs.dosen_pa_id', 'perlu lengkap', true],
      ['Progres TA', 'Persentase & aktivitas TA', 'M7', 'tugas_akhirs', '3', false],
    ],
  },
  {
    code: 'M4', name: 'KRS/KHS & Penjadwalan', fig: 'Gambar 4.13–4.14', color: 'accent3',
    actors: 'Mahasiswa, Admin Fakultas, Dosen',
    summary: 'Mahasiswa mengunggah KRS & KHS dari SIAKAD; sistem mengekstrak, memvalidasi, dan menyimpan nilai. Peminat MK menjadi dasar plotting dosen (M5) dan penyusunan jadwal otomatis bebas bentrok.',
    steps: [
      ['Unggah KRS & KHS', 'Berkas SIAKAD: CSV, XLSX, atau PDF teks.'],
      ['Periksa & ekstraksi', 'Cek jenis/ukuran; ekstraksi NIM, semester, MK, SKS, nilai.'],
      ['Validasi', 'NIM = akun, MK terdaftar di kurikulum, total SKS cocok. Gagal → unggah ulang.'],
      ['Simpan & picu modul', 'Nilai tersimpan; event memicu M3, peminat MK, dan M6.'],
      ['Plot pengampu', 'Admin memplot dosen dari rekomendasi Top-N (M5).'],
      ['Jadwal otomatis', 'Susun jadwal & ruang; bentrok dosen/ruang/mahasiswa ditandai lalu ditetapkan.'],
    ],
    screens: [
      S('M4_KRS_Penjadwalan/01_Mahasiswa_Unggah_KRS_KHS_SIAKAD.png', 'Mahasiswa: unggah KRS & KHS SIAKAD', '4.37'),
      S('M4_KRS_Penjadwalan/02_Mahasiswa_Hasil_Ekstraksi_Validasi_KRS_KHS.png', 'Mahasiswa: hasil ekstraksi & validasi', '4.38'),
      S('M4_KRS_Penjadwalan/03_AdminFakultas_Peminat_Mata_Kuliah.png', 'Admin Fakultas: peminat mata kuliah', '4.39'),
      S('M4_KRS_Penjadwalan/04_AdminFakultas_Penyusunan_Jadwal_Bentrok.png', 'Admin Fakultas: jadwal & deteksi bentrok', '4.40'),
      S('M4_KRS_Penjadwalan/05_AdminFakultas_Susun_Jadwal_Otomatis.png', 'Admin Fakultas: susun jadwal otomatis', 'tambahan'),
    ],
    data: [
      ['Berkas KRS & KHS SIAKAD', 'Kolom: nim, semester, kode_mk, nama_mk, sks, nilai (CSV/XLSX/PDF teks)', 'Unggahan mahasiswa', 'krs, krs_details', '2 KRS / 4 detail', true],
      ['Kurikulum & mata kuliah', 'Kode, nama, SKS, semester, prasyarat, rumpun MK', 'Kurikulum SI 2022', 'mata_kuliahs', '163 MK', true],
      ['Semester akademik', 'Kode, tanggal mulai/selesai, status aktif', 'Data master', 'semesters', '3', true],
      ['Ruangan', 'Nama, kapasitas, jenis (kelas/lab)', 'Data master', 'ruangans', '2 (perlu dilengkapi)', true],
      ['Slot waktu', 'Hari & jam kuliah yang diizinkan', 'Konfigurasi', 'config sifak_flow', 'default', true],
      ['Pengampu & preferensi', 'Rekomendasi M5, preferensi mengajar dosen', 'M5 / Dosen', 'dosen preferences', '-', false],
    ],
  },
  {
    code: 'M5', name: 'Rumpun Ilmu & Rekomendasi Dosen', fig: 'Gambar 4.15', color: 'accent5',
    actors: 'Admin Fakultas, Dosen, Sistem (TF-IDF)',
    summary: 'Publikasi dosen diimpor lalu diklasifikasikan ke rumpun ilmu dengan TF-IDF + cosine similarity. Rumpun dan beban kerja menjadi dasar rekomendasi pengampu (M4), penguji (M1), dan pembimbing (M7).',
    steps: [
      ['Impor publikasi', 'CSV dari Google Scholar, SINTA, atau Scopus.'],
      ['TF-IDF + cosine', 'Teks publikasi dicocokkan dengan deskripsi rumpun ilmu.'],
      ['Tetapkan rumpun', 'Rumpun & skor disimpan di profil dosen (dihitung ulang harian).'],
      ['Cek ketersediaan', 'Dosen dengan beban overload dikeluarkan; kecocokan rumpun diprioritaskan.'],
      ['Rekomendasi Top-N', 'Untuk pengampu MK, penguji sidang, dan pembimbing TA.'],
      ['Keputusan manusia', 'Admin menetapkan; di luar rekomendasi wajib justifikasi.'],
    ],
    screens: [
      S('M5_Profiling_Dosen/01_Dosen_Profil_Publikasi_Bibliometrik.png', 'Profil dosen: publikasi & bibliometrik', '4.41'),
      S('M5_Profiling_Dosen/02_AdminFakultas_Plotting_TopN_Justifikasi.png', 'Admin Fakultas: plotting Top-N + justifikasi', '4.42'),
      S('M5_Profiling_Dosen/03_AdminFakultas_Impor_Publikasi_CSV.png', 'Admin Fakultas: impor CSV publikasi', 'tambahan'),
    ],
    data: [
      ['Data dosen', 'NIDN, nama, email, homebase, jabatan fungsional', 'Data kepegawaian', 'dosens', '73 dosen', true],
      ['Publikasi dosen', 'nidn/email, judul, tahun, jenis, penerbit, doi, bidang, kata_kunci', 'Scholar / SINTA / Scopus (CSV)', 'dosen_publikasis', '633', true],
      ['Rumpun ilmu', 'Nama + deskripsi/kata kunci tiap rumpun', 'Ditetapkan prodi', 'rumpun_ilmus', '5 rumpun', true],
      ['Rumpun mata kuliah', 'Pemetaan MK ke rumpun ilmu', 'Kurikulum', 'mata_kuliahs', '163 MK', true],
      ['Beban kerja', 'SKS mengajar, bimbingan, penguji aktif', 'Dihitung sistem', 'dosen_profils', '70 profil', true],
      ['Sertifikasi & riwayat mengajar', 'Pelengkap profil', 'Dosen', 'dosen certs / history', '-', false],
    ],
  },
  {
    code: 'M6', name: 'Profiling Mahasiswa', fig: 'Gambar 4.16', color: 'accent6',
    actors: 'Mahasiswa, Kaprodi, Sistem',
    summary: 'Nilai KHS dipetakan ke CPL lewat RPS (CPMK, Sub-CPMK). Setelah SKS ≥ 50% kurikulum, mahasiswa memasukkan keahlian target dan menerima tiga profil lulusan/karier teratas beserta gap CPL.',
    steps: [
      ['KHS tersimpan', 'Event dari M4 memicu perhitungan ulang profil.'],
      ['Muat RPS', 'CPMK, Sub-CPMK beserta bobot, dan pemetaan CPL–CPMK.'],
      ['Skor CPL', 'Capaian CPL & keahlian dihitung dari nilai.'],
      ['Cek kelayakan', 'SKS ≥ 50% kurikulum? Belum → rekomendasi belum tampil.'],
      ['Keahlian target', 'Mahasiswa memasukkan keahlian yang ingin dicapai.'],
      ['Top-3 + gap CPL', 'Mahasiswa memilih profil lulusan/karier; Kaprodi melihat sebarannya.'],
    ],
    screens: [
      S('M6_Profiling_Mahasiswa/04_Mahasiswa_Input_Keahlian_Target.png', 'Mahasiswa: input keahlian target', 'tambahan'),
      S('M6_Profiling_Mahasiswa/01_Mahasiswa_Skor_CPL_Top3_Profil_Lulusan.png', 'Mahasiswa: skor profil lulusan teratas', '4.43'),
      S('M6_Profiling_Mahasiswa/02_Mahasiswa_Rekomendasi_Profil_Lulusan_Karier.png', 'Mahasiswa: kartu rekomendasi + gap CPL', '4.44'),
      S('M6_Profiling_Mahasiswa/03_Kaprodi_Dasbor_Sebaran_Profil_Lulusan.png', 'Kaprodi: dasbor sebaran profil lulusan', '4.45'),
    ],
    data: [
      ['RPS', 'RPS per MK beserta pertemuan', 'Dokumen RPS 2026', 'rps', '110 RPS', true],
      ['CPMK & Sub-CPMK', 'Kode, deskripsi, bobot penilaian', 'RPS', 'cpmks / sub_cpmks', '165 / 329', true],
      ['CPL & pemetaan', 'CPL prodi dan matriks CPL–CPMK', 'Kurikulum SI 2022', 'cpls / cpl_cpmk', '12 / 253', true],
      ['Profil lulusan & karier', 'Nama profil, CPL pendukung, arah karier', 'Kurikulum', 'graduate_profiles', '7 profil', true],
      ['Nilai KHS', 'Nilai per MK', 'M4', 'krs_details', 'dari M4', true],
      ['Keahlian target', 'Tag keahlian pilihan mahasiswa', 'Input mahasiswa', 'mahasiswa_profiles', '-', true],
    ],
  },
  {
    code: 'M7', name: 'Dokumen TA & Repositori', fig: 'Gambar 4.17', color: 'accent1',
    actors: 'Mahasiswa, Dosen Pembimbing, Admin Fakultas',
    summary: 'Judul TA diklasifikasikan ke rumpun ilmu, mahasiswa memilih pembimbing dari rekomendasi, menulis bab berbasis template dengan versi & log revisi, lalu dokumen dikompilasi dan diarsipkan setelah lulus sidang.',
    steps: [
      ['Judul & rumpun', 'Mahasiswa menginput judul; TF-IDF menentukan rumpun ilmu judul.'],
      ['Pilih pembimbing', 'Dari rekomendasi rumpun sejalan & tersedia; dosen acc atau tolak.'],
      ['Tulis bab', 'Daftar isi, bab 1–5, daftar pustaka berbasis template; tiap simpan = versi baru.'],
      ['Review per bab', 'Pembimbing memberi nilai 0–100 + komentar atau minta revisi.'],
      ['Validasi & kompilasi', 'Cek kelengkapan bab & daftar pustaka (≥ 5 entri); kompilasi PDF/DOCX.'],
      ['Sidang & repositori', 'Siap daftar sidang (M1); lulus → final & masuk repositori.'],
    ],
    screens: [
      S('M7_Dokumen_TA_Repositori/06_Mahasiswa_Pilih_Pembimbing_Rekomendasi.png', 'Mahasiswa: pilih pembimbing dari rekomendasi', 'tambahan'),
      S('M7_Dokumen_TA_Repositori/07_Dosen_Acc_Pembimbingan.png', 'Dosen: acc pembimbingan', 'tambahan'),
      S('M7_Dokumen_TA_Repositori/01_Mahasiswa_Editor_Bab_TA_Komentar.png', 'Mahasiswa: tulis/revisi isi bab', '4.46'),
      S('M7_Dokumen_TA_Repositori/08_Dosen_Nilai_Komentar_Per_Bab.png', 'Dosen: nilai & komentar per bab', 'tambahan'),
      S('M7_Dokumen_TA_Repositori/02_Dosen_Review_Bab_Log_Revisi.png', 'Dosen: log revisi', '4.47'),
      S('M7_Dokumen_TA_Repositori/03_Mahasiswa_Kompilasi_PDF_DOCX.png', 'Mahasiswa: kartu TA & progres', '4.48'),
      S('M7_Dokumen_TA_Repositori/04_Repositori_TA_Pencarian.png', 'Repositori TA & pencarian', '4.49'),
      S('M7_Dokumen_TA_Repositori/05_AdminFakultas_Progres_Dokumen_TA.png', 'Admin Fakultas: progres dokumen TA', '4.50'),
    ],
    data: [
      ['Template bab', 'Daftar bagian wajib (Halaman Awal, Bab 1–5, Daftar Pustaka, Lampiran, Daftar Isi)', 'Konfigurasi tenant', 'ta_sections', '9 bagian', true],
      ['Template dokumen tenant', 'Cover, format halaman, logo untuk kompilasi', 'Konfigurasi tenant', 'config sifak_m7', 'default', true],
      ['Judul, topik, kata kunci', 'Input mahasiswa (ID/EN)', 'Mahasiswa', 'tugas_akhirs', '3', true],
      ['Rumpun & ketersediaan dosen', 'Dasar rekomendasi pembimbing', 'M5', 'dosens', '73', true],
      ['Isi bab & daftar pustaka', 'Teks bab; pustaka ≥ 5 entri format "Penulis. (Tahun). Judul."', 'Mahasiswa', 'ta_document_versions', '-', true],
      ['Nilai & komentar per bab', 'Nilai 0–100 dari pembimbing', 'Dosen', 'ta_progress_logs', '-', true],
    ],
  },
];

const platform = {
  title: 'Platform Multi-Tenant',
  summary: 'Super Admin mengelola tenant (universitas/fakultas) pada panel pusat; tiap tenant memiliki subdomain dan basis data sendiri. Rektor/WR melihat dasbor agregat lintas fakultas.',
  screens: [
    S('00_Umum/01_Login_Tenant_Universitas.png', 'Login tenant', '4.23'),
    S('00_Umum/02_Halaman_Tenant_Tidak_Tersedia.png', 'Tenant tidak tersedia', '4.24'),
    S('01_SuperAdmin_Panel_Pusat/02_Daftar_Tenant_Universitas.png', 'Super Admin: daftar tenant', '4.52'),
    S('01_SuperAdmin_Panel_Pusat/03_Buat_Tenant_Validasi_Slug.png', 'Super Admin: buat tenant (validasi slug)', '4.53'),
    S('01_SuperAdmin_Panel_Pusat/01_Dasbor_Platform.png', 'Super Admin: dasbor platform', '4.51'),
    S('01_SuperAdmin_Panel_Pusat/04_Konfigurasi_Tenant.png', 'Super Admin: konfigurasi tenant', '4.54'),
    S('02_Rektor_WR/01_Dasbor_Agregat_Lintas_Fakultas.png', 'Rektor/WR: dasbor agregat', 'tambahan'),
    S('99_Responsif_Mobile/01_Mahasiswa_Mobile_Dasbor_Lokasi_Sidang.png', 'Tampilan HP mahasiswa', '4.55'),
  ],
  data: [
    ['Tenant', 'Nama universitas/fakultas, slug subdomain, logo, basis data', 'Super Admin', 'tenants (DB pusat)', 'tersedia', true],
    ['Akun & peran', 'Email, peran (admin, dosen, mahasiswa, kaprodi, dekan, dst.)', 'Admin tenant', 'users + roles', '17 akun', true],
    ['Mahasiswa', 'NIM, nama, email, angkatan, prodi', 'Data akademik', 'mahasiswas', '4 (demo)', true],
    ['Unit akademik', 'Fakultas & prodi', 'Admin tenant', 'academic units', 'tersedia', true],
  ],
};

const stats = [
  ['73', 'dosen'], ['633', 'publikasi'], ['163', 'mata kuliah'], ['110', 'RPS'], ['165', 'CPMK'], ['12', 'CPL'],
];

// Data yang masih tipis untuk uji coba nyata.
const gaps = [
  ['Ruangan', '2 ruang', 'Lengkapi semua ruang kelas & lab beserta kapasitas agar jadwal kuliah dan sidang realistis.'],
  ['Jenis surat', '1 jenis', 'Tambah template surat yang sering diajukan (izin penelitian, cuti, rekomendasi, dll.).'],
  ['Mahasiswa', '4 akun demo', 'Impor data mahasiswa aktif + Dosen PA untuk uji monitoring dan profiling.'],
  ['KRS/KHS', '2 KRS', 'Kumpulkan contoh ekspor KRS & KHS SIAKAD (CSV/XLSX) dari beberapa angkatan.'],
];

const templates = {
  krs_khs: { columns: ['nim', 'semester', 'kode_mk', 'nama_mk', 'sks', 'nilai'], rows: [
    ['2026001002', 'Semester 1 (2025/2026 Ganjil)', 'CSF101', 'Algoritma dan Pemrograman', 3, 'A'],
    ['2026001002', 'Semester 1 (2025/2026 Ganjil)', 'CSF102', 'Dasar Sistem Informasi', 3, 'B+'],
  ], note: 'Dari ekspor SIAKAD. Header boleh: kode/kode_matakuliah, nilai_huruf/grade. Kolom semester sebaiknya memuat angka semester (mis. "Semester 1 (2025/2026 Ganjil)"). PDF hanya PDF teks asli (bukan hasil pindai).' },
  publikasi: { columns: ['nidn', 'email', 'nama', 'judul', 'tahun', 'jenis', 'penerbit', 'doi', 'bidang', 'kata_kunci'], rows: [
    ['0312088501', 'dosen.fasilkom@sifak.local', 'Dr. Dosen FASILKOM', 'Penerapan TF-IDF untuk Klasifikasi Dokumen Akademik', 2025, 'Jurnal', 'Jurnal Ilmu Komputer', 'https://doi.org/10.0000/contoh', 'Sistem Informasi', 'tf-idf; klasifikasi teks'],
  ], note: 'Dari Google Scholar, SINTA, atau Scopus. Dosen dicocokkan lewat NIDN atau email.' },
  ruangan: { columns: ['kode', 'nama', 'kapasitas', 'jenis', 'gedung', 'lantai'], rows: [
    ['R301', 'Ruang Kuliah 301', 40, 'kelas', 'Gedung A', 3],
    ['LAB1', 'Laboratorium Komputer 1', 30, 'lab', 'Gedung B', 1],
  ], note: 'Data master ruangan untuk jadwal kuliah dan sidang. Diinput lewat menu Data Master > Ruangan.' },
  mahasiswa: { columns: ['nim', 'nama', 'email', 'angkatan', 'semester', 'prodi', 'nidn_dosen_pa'], rows: [
    ['2026001010', 'Nama Mahasiswa', 'nama@student.esaunggul.ac.id', 2026, 1, 'Sistem Informasi', '0312088501'],
  ], note: 'Data mahasiswa aktif. Dosen PA dicatat pada KRS tiap semester (penerima alert M3).' },
};

module.exports = { modules, platform, stats, gaps, templates, date: '2 November 2026' };
