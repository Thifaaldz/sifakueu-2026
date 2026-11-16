// Laporan kebutuhan data asli SIFAK (pengganti data seeder): kolom yang harus dikumpulkan per jenis data.
// Daftar kolom mengikuti struktur tabel DB tenant; angka "saat ini" = hitungan DB tenant fasilkom per 2 November 2026.
// Jalankan: node scripts/laporan-data/build-pdf.cjs
const fs = require('fs');
const path = require('path');
const { launch } = require('../qa/lib.cjs');

const ROOT = path.resolve(__dirname, '..', '..');
const OUT_DIR = path.join(ROOT, 'docs', 'laporan-kebutuhan-data');
const OUT = path.join(OUT_DIR, 'SIFAK_Laporan_Kebutuhan_Data.pdf');
const DATE = '2 November 2026';

const W = 'Wajib', O = 'Opsional', S = 'Sistem';
// Status sumber data saat ini
const ST = {
  real: ['Data asli', 'ok'],
  partial: ['Sebagian asli', 'warn'],
  seed: ['Data seeder/demo', 'bad'],
  missing: ['Belum ada', 'bad'],
};

const groups = [
  {
    title: 'Struktur Akademik',
    intro: 'Data dasar yang menjadi induk semua data lain. Dikumpulkan sekali dan jarang berubah.',
    items: [
      {
        name: 'Fakultas', table: 'fakultas', now: '1 fakultas', status: 'partial', source: 'Bagian TU / website fakultas',
        cols: [
          ['Kode fakultas', 'code', W, 'Teks singkat', 'FASILKOM'],
          ['Nama fakultas', 'name', W, 'Teks', 'Fakultas Ilmu Komputer'],
          ['Singkatan', 'short_name', O, 'Teks', 'Fasilkom'],
          ['Alamat', 'address', W, 'Teks', 'Jl. Arjuna Utara No. 9, Jakarta Barat'],
          ['Email & telepon', 'email, phone', W, 'Teks', 'fasilkom@esaunggul.ac.id'],
          ['Logo', 'logo_path', W, 'PNG/SVG', 'Dipakai di kop surat & cover TA'],
        ],
      },
      {
        name: 'Program Studi', table: 'program_studis', now: '4 prodi (IF, SI, MIK, PJJ IF)', status: 'partial', source: 'SK pembukaan prodi / SIAKAD',
        cols: [
          ['Kode prodi', 'code', W, 'Teks', 'SI'],
          ['Nama prodi', 'name', W, 'Teks', 'Sistem Informasi'],
          ['Jenjang', 'degree', W, 'S1 / S2 / D3', 'S1'],
          ['Kaprodi', 'kaprodi_dosen_id', W, 'NIDN dosen', '0312088501'],
        ],
      },
      {
        name: 'Tahun Akademik & Semester', table: 'tahun_akademiks, semesters', now: '2 tahun / 3 semester', status: 'partial', source: 'Kalender akademik BAAK',
        cols: [
          ['Kode tahun akademik', 'tahun_akademiks.code', W, 'YYYY/YYYY', '2026/2027'],
          ['Nama semester', 'semesters.name', W, 'Ganjil / Genap / Pendek', 'Ganjil'],
          ['Kode semester', 'semesters.code', W, 'Teks', '2026-GANJIL'],
          ['Tanggal mulai & selesai', 'starts_on, ends_on', W, 'Tanggal', '2026-09-01 s.d. 2027-01-31'],
          ['Periode isi KRS', 'periode_krs.tanggal_mulai/selesai', W, 'Tanggal', '2026-08-15 s.d. 2026-08-31'],
          ['Periode revisi KRS', 'tanggal_revisi_mulai/selesai', O, 'Tanggal', '2026-09-01 s.d. 2026-09-14'],
        ],
      },
      {
        name: 'Ruangan', table: 'ruangans', now: '2 ruang', status: 'seed', source: 'Bagian sarana prasarana',
        cols: [
          ['Kode ruang', 'code', W, 'Teks unik', 'R-301'],
          ['Nama ruang', 'name', W, 'Teks', 'Ruang Kuliah 301'],
          ['Kapasitas', 'capacity', W, 'Angka', '45'],
          ['Jenis', 'type', W, 'kelas / lab / sidang', 'kelas'],
          ['Gedung & lantai', 'building, floor', W, 'Teks / angka', 'Gedung FASILKOM, 3'],
          ['Lokasi', 'location', O, 'Teks', 'Gedung FASILKOM Lt. 3'],
        ],
      },
    ],
  },
  {
    title: 'Kurikulum & Mata Kuliah',
    intro: 'Kurikulum menentukan MK yang valid saat KRS/KHS diunggah (M4), dasar profil lulusan (M6), dan rumpun MK untuk plotting dosen (M5).',
    items: [
      {
        name: 'Kurikulum', table: 'kurikulums', now: 'KUR-SI-2022, KUR-IF-2026', status: 'partial', source: 'Dokumen kurikulum prodi',
        cols: [
          ['Kode kurikulum', 'code', W, 'Teks', 'KUR-SI-2026'],
          ['Nama', 'name', W, 'Teks', 'Kurikulum Sistem Informasi 2026'],
          ['Prodi', 'program_studi_id', W, 'Kode prodi', 'SI'],
          ['Tahun berlaku', 'year, start_year, end_year', W, 'Tahun', '2026 s.d. (kosong)'],
          ['Total SKS lulus', 'total_sks', W, 'Angka', '144'],
          ['Status aktif', 'is_active', W, 'Ya/Tidak', 'Ya'],
        ],
      },
      {
        name: 'Mata Kuliah', table: 'mata_kuliahs', now: '163 MK (SI 100, IF 47, MIK 16)', status: 'partial', source: 'Struktur kurikulum / SIAKAD',
        note: 'Kode MK harus <b>sama persis</b> dengan kode di ekspor KRS/KHS SIAKAD, karena validasi M4 mencocokkan lewat kode.',
        cols: [
          ['Kode MK', 'code', W, 'Teks unik', 'CIS301'],
          ['Nama MK', 'name', W, 'Teks', 'Sistem Informasi Enterprise'],
          ['SKS', 'sks', W, 'Angka', '3'],
          ['Semester', 'semester', W, '1–8', '3'],
          ['Jenis', 'type', W, 'wajib / pilihan', 'wajib'],
          ['Prasyarat', 'prerequisite_course_ids', O, 'Daftar kode MK', 'CIS201; CIS202'],
          ['Rumpun ilmu MK', 'rumpun_ilmu_id', W, 'Nama rumpun', 'Sistem Informasi dan Bisnis Digital'],
          ['Prodi', 'program_studi_id', W, 'Kode prodi', 'SI'],
        ],
      },
      {
        name: 'CPL (Capaian Pembelajaran Lulusan)', table: 'cpls', now: '12 CPL', status: 'partial', source: 'Dokumen kurikulum OBE',
        cols: [
          ['Kode CPL', 'code', W, 'Teks', 'CPL08'],
          ['Nama singkat', 'name', W, 'Teks', 'Analitik & Intelijen Bisnis'],
          ['Deskripsi', 'description', W, 'Paragraf', 'Mampu membangun pemodelan data analitik ...'],
          ['Kategori', 'category', W, 'SIKAP / PENGETAHUAN / KETERAMPILAN_UMUM / KETERAMPILAN_KHUSUS', 'KETERAMPILAN_KHUSUS'],
        ],
      },
      {
        name: 'Pemetaan MK – CPL', table: 'pemetaan_mk_cpls', now: '148 pemetaan', status: 'partial', source: 'Matriks CPL–MK di dokumen kurikulum',
        cols: [
          ['Kode MK', 'mata_kuliah_id', W, 'Kode MK', 'CBI501'],
          ['Kode CPL', 'cpl_id', W, 'Kode CPL', 'CPL08'],
          ['Bobot', 'weight', O, 'Angka 0–1 / persen', '0.5'],
        ],
      },
      {
        name: 'Profil Lulusan & PLO', table: 'graduate_profiles, plos', now: '7 profil / 7 PLO', status: 'partial', source: 'Dokumen kurikulum',
        cols: [
          ['Kode profil', 'code', W, 'Teks', 'PL-DA'],
          ['Nama profil lulusan', 'name', W, 'Teks', 'Data Analyst'],
          ['Deskripsi & arah karier', 'description', W, 'Paragraf', 'Menganalisis data untuk keputusan bisnis ...'],
          ['CPL pendukung', 'metadata', W, 'Daftar kode CPL', 'CPL02; CPL08'],
        ],
      },
      {
        name: 'Rumpun Ilmu, KBK & Keahlian', table: 'rumpun_ilmus, kbks, keahlians', now: '5 rumpun / 1 KBK / 14 keahlian', status: 'partial', source: 'Ditetapkan prodi',
        note: 'Deskripsi/kata kunci rumpun dipakai TF-IDF (M5, M7). Makin lengkap kata kuncinya, makin tepat klasifikasinya.',
        cols: [
          ['Kode & nama rumpun', 'rumpun_ilmus.code, name', W, 'Teks', 'SIBD – Sistem Informasi dan Bisnis Digital'],
          ['Deskripsi / kata kunci rumpun', 'rumpun_ilmus.description', W, 'Paragraf / daftar kata', 'ERP; business intelligence; e-business; ...'],
          ['KBK (kelompok bidang keahlian)', 'kbks.code, name, field', W, 'Teks', 'KBK Enterprise System'],
          ['Ketua KBK', 'kbks.ketua_dosen_id', W, 'NIDN', '0312088501'],
          ['Keahlian', 'keahlians.name, rumpun_ilmu_id', W, 'Teks + rumpun', 'Data Warehouse → SIBD'],
        ],
      },
    ],
  },
  {
    title: 'RPS (Rencana Pembelajaran Semester)',
    intro: 'Satu RPS per MK. RPS memuat CPMK, Sub-CPMK, dan rencana 16 pertemuan. Bobot Sub-CPMK dipakai untuk menghitung skor CPL mahasiswa (M6).',
    items: [
      {
        name: 'Identitas RPS', table: 'rps', now: '110 RPS untuk 55 MK SI (versi OBE + reguler); 45 MK SI, semua MK IF & MIK belum punya RPS', status: 'partial', source: 'Dokumen RPS dosen pengampu',
        note: '27 RPS 2026 dari Drive sudah diekstrak ke <code>kurikulum_si_2026.json</code>, tetapi <b>belum dimuat ke database</b> (belum ada seeder-nya). Semua RPS di DB masih berstatus <i>draft</i> dan belum punya koordinator.',
        cols: [
          ['Kode RPS', 'code', W, 'Teks', 'RPS-SI26-CBI501'],
          ['Mata kuliah', 'mata_kuliah_id', W, 'Kode MK', 'CBI501'],
          ['Kurikulum', 'kurikulum_id', W, 'Kode kurikulum', 'KUR-SI-2026'],
          ['Dosen koordinator', 'koordinator_dosen_id', W, 'NIDN', '0312088501'],
          ['Nama MK (Inggris)', 'nama_mk_en', O, 'Teks', 'Business Intelligence'],
          ['Deskripsi MK', 'deskripsi', W, 'Paragraf', 'MK yang mempelajari konsep BI ...'],
          ['Tujuan umum', 'tujuan_umum', O, 'Paragraf', '-'],
          ['Bahan kajian', 'bahan_kajian', W, 'Daftar', 'Arsitektur BI; Data Warehouse; ETL; OLAP'],
          ['Pustaka utama & pendukung', 'pustaka_utama, pustaka_pendukung', W, 'Daftar referensi', 'Sharda, R. (2020). Business Intelligence ...'],
          ['Media pembelajaran', 'media_pembelajaran', W, 'Perangkat lunak & keras', 'LMS, Power BI, proyektor'],
          ['Komponen penilaian', 'komponen_penilaian', W, 'Komponen + bobot %', 'Tugas 40; UTS 25; UAS 35'],
          ['Revisi & tanggal penyusunan', 'revisi, tanggal_penyusunan', W, 'Angka / tanggal', '0, 2026-08-01'],
          ['Status', 'status', W, 'draft / disahkan', 'disahkan'],
        ],
      },
      {
        name: 'CPMK', table: 'cpmks', now: '165 CPMK', status: 'partial', source: 'Dokumen RPS',
        cols: [
          ['Kode CPMK', 'code', W, 'Teks', 'CPMK05'],
          ['Deskripsi', 'description', W, 'Kalimat', 'Membangun pemodelan data analitik ...'],
          ['CPL yang didukung', 'cpl_cpmk', W, 'Daftar kode CPL', 'CPL01; CPL08'],
          ['Bobot', 'bobot', W, 'Persen (total per MK = 100)', '55'],
          ['Urutan', 'sequence', O, 'Angka', '1'],
        ],
      },
      {
        name: 'Sub-CPMK', table: 'sub_cpmks', now: '329 Sub-CPMK', status: 'partial', source: 'Dokumen RPS',
        cols: [
          ['Kode Sub-CPMK', 'code', W, 'Teks', 'Sub-CPMK05.1'],
          ['CPMK induk', 'cpmk_id', W, 'Kode CPMK', 'CPMK05'],
          ['Deskripsi', 'description', W, 'Kalimat', 'Mahasiswa mampu menjelaskan konsep dasar BI'],
          ['Indikator', 'indikator', W, 'Kalimat', 'Ketepatan menjelaskan definisi BI'],
          ['Bobot', 'bobot', W, 'Persen', '10'],
        ],
      },
      {
        name: 'Rencana Pertemuan (16 minggu)', table: 'rps_pertemuans', now: '1.760 baris (16 × 110 RPS)', status: 'partial', source: 'Tabel mingguan di RPS',
        cols: [
          ['Minggu ke-', 'minggu_ke', W, '1–16', '8'],
          ['Ujian?', 'is_ujian', W, 'Ya/Tidak (UTS minggu 8, UAS minggu 16)', 'Ya'],
          ['Sub-CPMK', 'sub_cpmk_id', W, 'Kode Sub-CPMK', 'Sub-CPMK05.1'],
          ['Pokok bahasan & materi', 'pokok_bahasan, materi', W, 'Teks', 'Konsep Data Warehouse'],
          ['Indikator & kriteria penilaian', 'indikator, kriteria_penilaian', W, 'Teks', 'Rubrik ketepatan skema'],
          ['Bentuk penilaian', 'bentuk_penilaian', W, 'Teks', 'Tugas, kuis'],
          ['Metode pembelajaran', 'metode_pembelajaran', W, 'Teks', 'Case-based learning'],
          ['Luring / daring', 'pembelajaran_luring, pembelajaran_daring', O, 'Teks (TM/BM/PT menit)', 'TM 3×50 menit'],
          ['Pengalaman belajar & media', 'pengalaman_belajar, media', O, 'Teks', 'Diskusi kelompok; Power BI'],
          ['Referensi', 'referensi', O, 'Nomor pustaka', '[1] Bab 3'],
          ['Bobot penilaian', 'bobot', W, 'Persen', '10'],
        ],
      },
    ],
  },
  {
    title: 'Dosen',
    intro: 'Data dosen dipakai untuk rumpun ilmu & rekomendasi pengampu (M5), penguji sidang (M1), pembimbing TA (M7), dan Dosen PA (M3).',
    items: [
      {
        name: 'Identitas Dosen', table: 'dosens (+ users)', now: '73 dosen; email kosong 73, pendidikan terakhir kosong 58, jabatan kosong 6', status: 'partial', source: 'Kepegawaian / PDDikti / SISTER',
        note: 'Email wajib agar dosen bisa login dan agar publikasi bisa dicocokkan. Saat ini <b>tidak ada satu pun</b> dosen yang emailnya terisi.',
        cols: [
          ['NIDN / NIDK / NUPTK', 'nidn', W, '10 digit', '0312088501'],
          ['Nama lengkap + gelar', 'name', W, 'Teks', 'Dr. Budi Santoso, S.Kom., M.Kom.'],
          ['Email kampus', 'email', W, 'Email', 'budi.santoso@esaunggul.ac.id'],
          ['Prodi homebase', 'program_studi_id', W, 'Kode prodi', 'SI'],
          ['Jabatan fungsional', 'academic_position', W, 'Asisten Ahli / Lektor / Lektor Kepala / Guru Besar', 'Lektor'],
          ['Pendidikan terakhir', 'last_education', W, 'S2 / S3', 'S3'],
          ['KBK', 'kbk_id', O, 'Kode KBK', 'KBK-ES'],
          ['Keahlian', 'skills', O, 'Daftar', 'ERP; Business Intelligence'],
          ['Pengalaman industri', 'industry_experience', O, 'Daftar', 'Konsultan SAP, 2015–2018'],
          ['Status', 'status', W, 'aktif / tugas belajar / nonaktif', 'aktif'],
          ['Rumpun ilmu, beban SKS/bimbingan/penguji', 'rumpun_ilmu_id, *_load', S, 'Dihitung sistem', '-'],
        ],
      },
      {
        name: 'Riwayat Pendidikan', table: 'dosen_pendidikans', now: '5 baris', status: 'seed', source: 'Ijazah / PDDikti',
        cols: [
          ['NIDN', 'dosen_id', W, '10 digit', '0312088501'],
          ['Jenjang', 'degree', W, 'S1 / S2 / S3', 'S2'],
          ['Institusi', 'institution', W, 'Teks', 'Universitas Indonesia'],
          ['Program studi', 'study_program', W, 'Teks', 'Ilmu Komputer'],
          ['Tahun lulus', 'graduation_year', W, 'Tahun', '2012'],
          ['Bidang', 'field', O, 'Teks', 'Sistem Informasi'],
          ['Ijazah', 'document_path', O, 'PDF', '-'],
        ],
      },
      {
        name: 'Publikasi', table: 'dosen_publikasis', now: '633 publikasi dari 63 dosen (10 dosen belum ada)', status: 'real', source: 'Google Scholar / SINTA / Scopus (CSV)',
        note: 'Ini sumber utama TF-IDF rumpun ilmu. Dosen tanpa publikasi tidak bisa diklasifikasikan dengan baik.',
        cols: [
          ['NIDN atau email', 'dosen_id', W, 'Pencocokan dosen', '0312088501'],
          ['Judul', 'title', W, 'Teks', 'Penerapan TF-IDF untuk Klasifikasi Dokumen'],
          ['Tahun', 'year', W, 'Tahun', '2025'],
          ['Jenis', 'type', W, 'Jurnal / Prosiding / Buku / HKI', 'Jurnal'],
          ['Penerbit / jurnal', 'publisher', O, 'Teks', 'Jurnal Ilmu Komputer'],
          ['DOI / URL', 'doi_url', O, 'URL', 'https://doi.org/10.xxxx'],
          ['Bidang', 'field', O, 'Teks', 'Sistem Informasi'],
          ['Kata kunci', 'keywords', W, 'Daftar (pisah ;)', 'tf-idf; klasifikasi teks'],
          ['Sumber', 'source', O, 'scholar / sinta / scopus', 'sinta'],
        ],
      },
      {
        name: 'Sertifikasi', table: 'dosen_sertifikasis', now: '9 baris', status: 'seed', source: 'Dosen (unggah sertifikat)',
        cols: [
          ['NIDN', 'dosen_id', W, '10 digit', '0312088501'],
          ['Nama sertifikasi', 'name', W, 'Teks', 'Certified SAP Associate'],
          ['Penerbit', 'issuer', W, 'Teks', 'SAP SE'],
          ['Nomor sertifikat', 'certificate_number', O, 'Teks', 'C_TS410_2022'],
          ['Tanggal terbit & kedaluwarsa', 'issued_on, expires_on', W, 'Tanggal', '2023-05-10 / 2026-05-10'],
          ['Bidang', 'field', O, 'Teks', 'ERP'],
          ['Berkas', 'file_path', O, 'PDF', '-'],
        ],
      },
      {
        name: 'Riwayat Mengajar', table: 'riwayat_mengajars', now: '521 baris', status: 'partial', source: 'SIAKAD (jadwal semester lalu)',
        cols: [
          ['NIDN', 'dosen_id', W, '10 digit', '0312088501'],
          ['Kode MK', 'mata_kuliah_id', W, 'Kode MK', 'CIS301'],
          ['Semester', 'semester_id', W, 'Kode semester', '2025-GENAP'],
          ['Kelas', 'class_name', W, 'Teks', 'SI-3A'],
          ['SKS', 'sks', W, 'Angka', '3'],
          ['Jumlah mahasiswa', 'student_count', O, 'Angka', '38'],
          ['Rata-rata EDOM', 'average_evaluation', O, 'Angka 1–4', '3.6'],
        ],
      },
      {
        name: 'Preferensi Mengajar', table: 'dosen_preferensi_mks', now: '10 baris', status: 'seed', source: 'Survei ke dosen tiap semester',
        cols: [
          ['NIDN', 'dosen_id', W, '10 digit', '0312088501'],
          ['Kode MK', 'mata_kuliah_id', W, 'Kode MK', 'CBI501'],
          ['Semester', 'semester_id', W, 'Kode semester', '2026-GANJIL'],
          ['Tingkat preferensi', 'preference_level', W, '1 (rendah) – 5 (tinggi)', '5'],
          ['Catatan', 'notes', O, 'Teks', 'Bisa kelas malam'],
        ],
      },
    ],
  },
  {
    title: 'Mahasiswa, KRS & KHS',
    intro: 'Bagian dengan data paling sedikit saat ini. Tanpa data mahasiswa dan KHS asli, M3 (monitoring), M6 (profiling), dan M1 (syarat sidang) tidak bisa diuji nyata.',
    items: [
      {
        name: 'Mahasiswa', table: 'mahasiswas (+ users)', now: '4 akun demo', status: 'seed', source: 'SIAKAD / BAAK',
        cols: [
          ['NIM', 'nim', W, 'Teks unik', '2026001010'],
          ['Nama lengkap', 'name', W, 'Teks', 'Siti Aminah'],
          ['Email kampus', 'email', W, 'Email', 'siti@student.esaunggul.ac.id'],
          ['No. HP', 'phone', O, 'Teks', '0812xxxxxxx'],
          ['Prodi', 'program_studi_id', W, 'Kode prodi', 'SI'],
          ['Angkatan', 'angkatan', W, 'Tahun', '2023'],
          ['Semester berjalan', 'semester', W, 'Angka', '7'],
          ['Dosen PA', 'krs.dosen_pa_id', W, 'NIDN', '0312088501'],
          ['Status', 'status', W, 'aktif / cuti / lulus / DO', 'aktif'],
          ['IPK & SKS lulus', 'ipk, sks_lulus', S, 'Dihitung dari KHS', '-'],
          ['Minat', 'interests', O, 'Daftar', 'data; ERP'],
        ],
      },
      {
        name: 'KRS & KHS (ekspor SIAKAD)', table: 'krs, krs_details', now: '2 KRS / 4 detail', status: 'seed', source: 'Ekspor SIAKAD (CSV / XLSX / PDF teks)',
        note: 'Satu baris per MK per mahasiswa per semester. Kumpulkan <b>semua semester</b> yang sudah ditempuh agar IPK, SKS lulus, dan skor CPL akurat.',
        cols: [
          ['NIM', 'krs.mahasiswa_id', W, 'Teks', '2023001010'],
          ['Semester', 'krs.semester_id / term', W, 'Teks berisi angka semester', 'Semester 5 (2025/2026 Ganjil)'],
          ['Kode MK', 'krs_details.mata_kuliah_id', W, 'Sama dengan kode kurikulum', 'CBI501'],
          ['Nama MK', '(validasi)', W, 'Teks', 'Business Intelligence'],
          ['SKS', 'krs_details.sks', W, 'Angka', '3'],
          ['Nilai huruf', 'final_grade', W, 'A, A-, B+, B, ..., E', 'A-'],
          ['Nilai angka', 'final_score', O, '0–100', '82'],
          ['IPS', 'krs.ips', O, 'Angka', '3.55'],
        ],
      },
      {
        name: 'Tugas Akhir berjalan', table: 'tugas_akhirs', now: '3 TA demo', status: 'seed', source: 'Prodi (daftar mahasiswa TA)',
        cols: [
          ['NIM', 'mahasiswa_id', W, 'Teks', '2022001005'],
          ['Judul (ID/EN)', 'judul, judul_en', W, 'Teks', 'Dasbor BI Penjualan Ritel ...'],
          ['Topik & kata kunci', 'topik, keywords', W, 'Teks / daftar', 'business intelligence; ritel'],
          ['Pembimbing 1 & 2', 'pembimbing_1_id, pembimbing_2_id', W, 'NIDN', '0312088501'],
          ['Semester mulai', 'semester_id', W, 'Kode semester', '2026-GANJIL'],
          ['Status', 'status', W, 'proposal / penulisan / sidang / lulus', 'penulisan'],
        ],
      },
    ],
  },
  {
    title: 'Akun, Peran & Konfigurasi Layanan',
    intro: 'Data yang diisi admin lewat aplikasi, bukan diimpor. Dikumpulkan agar alur persetujuan surat dan sidang sesuai aturan fakultas.',
    items: [
      {
        name: 'Akun pejabat & admin', table: 'users + roles', now: '17 akun (seeder)', status: 'seed', source: 'SK jabatan',
        note: 'Peran yang tersedia: admin_fakultas, admin_prodi, kaprodi, dekan, wd, kbk, lpm, baak, kepala_laboratorium, dosen, dosen_pa, dosen_pembimbing, dosen_penguji, mahasiswa, alumni.',
        cols: [
          ['Nama', 'name', W, 'Teks', 'Dr. Budi Santoso'],
          ['Email', 'email', W, 'Email', 'budi.santoso@esaunggul.ac.id'],
          ['Peran', 'roles', W, 'Satu atau lebih peran', 'kaprodi, dosen'],
          ['Prodi / fakultas', 'program_studi_id, fakultas_id', W, 'Kode', 'SI'],
          ['No. HP', 'phone', O, 'Teks', '-'],
        ],
      },
      {
        name: 'Jenis Surat & Template', table: 'jenis_surats, letter_templates', now: '1 jenis (Surat Keterangan Aktif Kuliah)', status: 'seed', source: 'Contoh surat dari TU',
        cols: [
          ['Kode & nama surat', 'code, name', W, 'Teks', 'SKAK – Surat Keterangan Aktif Kuliah'],
          ['Pemohon', 'requester_type', W, 'mahasiswa / dosen', 'mahasiswa'],
          ['Isi template + placeholder', 'template_body', W, 'Teks ber-{{field}}', 'Menerangkan bahwa {{nama}} NIM {{nim}} ...'],
          ['Field tambahan di form', 'merge_fields', O, 'Daftar', 'keperluan'],
          ['Wajib lampiran?', 'requires_attachment', W, 'Ya/Tidak', 'Tidak'],
          ['Pola nomor surat', 'number_pattern', W, 'Pola', '{seq}/FASILKOM/{bulan_romawi}/{tahun}'],
          ['Alur persetujuan', 'approval_flow', W, 'Urutan peran', 'admin_fakultas → kaprodi → dekan'],
        ],
      },
      {
        name: 'Jenis & Syarat Sidang', table: 'sidang_types, sidang_requirements', now: '2 jenis / 14 syarat', status: 'partial', source: 'Buku pedoman TA',
        cols: [
          ['Jenis sidang', 'sidang_types.name', W, 'Teks', 'Seminar Proposal'],
          ['Nama syarat', 'requirements.name', W, 'Teks', 'Minimal SKS lulus'],
          ['Jenis syarat', 'requirement_type', W, 'nilai / berkas / prasyarat MK', 'nilai'],
          ['Aturan validasi', 'validation_rule', W, 'Ekspresi', 'sks_lulus >= 110'],
          ['Wajib?', 'required', W, 'Ya/Tidak', 'Ya'],
        ],
      },
    ],
  },
];

const priorities = [
  ['1', 'Email dosen (73 dosen)', 'Dosen tidak bisa login; pencocokan publikasi via email gagal.', 'Kepegawaian'],
  ['2', 'Data mahasiswa aktif + Dosen PA', 'Hanya 4 akun demo; M3, M6, M1 tidak bisa diuji nyata.', 'BAAK / SIAKAD'],
  ['3', 'Ekspor KRS & KHS semua semester', 'Dasar IPK, SKS lulus, alert M3, dan skor CPL M6.', 'SIAKAD'],
  ['4', 'Muat 27 RPS 2026 ke database', 'Sudah diekstrak ke kurikulum_si_2026.json, tinggal dibuatkan seeder.', 'Tim pengembang'],
  ['5', 'RPS 45 MK SI yang belum ada', 'Tanpa RPS, MK tidak berkontribusi ke skor CPL.', 'Dosen pengampu / Kaprodi'],
  ['6', 'Ruangan lengkap', 'Baru 2 ruang; jadwal kuliah & sidang tidak realistis.', 'Sarpras'],
  ['7', 'Jenis surat yang sering diajukan', 'Baru 1 template.', 'TU Fakultas'],
  ['8', 'Pendidikan terakhir & riwayat pendidikan dosen', '58 dosen kosong.', 'Kepegawaian / PDDikti'],
  ['9', 'Koordinator & pengesahan RPS', 'Semua RPS masih draft, tanpa koordinator.', 'Kaprodi'],
];

const esc = (v) => String(v ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
const badge = (k) => `<span class="badge ${ST[k][1]}">${ST[k][0]}</span>`;
const req = (r) => `<span class="req ${r === W ? 'w' : r === S ? 's' : 'o'}">${r}</span>`;

let secNo = 0;
const body = groups.map((g) => {
  secNo += 1;
  let sub = 0;
  return `
  <section class="group">
    <h2><span class="num">${secNo}</span>${esc(g.title)}</h2>
    <p class="intro">${esc(g.intro)}</p>
    ${g.items.map((it) => `
      <div class="entity">
        <h3>${secNo}.${++sub} ${esc(it.name)}</h3>
        <table class="meta"><tr>
          <td><span class="k">Tabel</span><code>${esc(it.table)}</code></td>
          <td><span class="k">Sumber data</span>${esc(it.source)}</td>
          <td><span class="k">Saat ini</span>${esc(it.now)} ${badge(it.status)}</td>
        </tr></table>
        ${it.note ? `<p class="note">${it.note}</p>` : ''}
        <table class="cols">
          <thead><tr><th style="width:24%">Data yang dikumpulkan</th><th style="width:19%">Kolom DB</th><th style="width:9%">Sifat</th><th style="width:20%">Format</th><th>Contoh</th></tr></thead>
          <tbody>${it.cols.map(([l, c, r, f, e]) => `<tr><td>${esc(l)}</td><td><code>${esc(c)}</code></td><td>${req(r)}</td><td>${esc(f)}</td><td class="ex">${esc(e)}</td></tr>`).join('')}</tbody>
        </table>
      </div>`).join('')}
  </section>`;
}).join('');

const summaryRows = groups.flatMap((g) => g.items.map((it) => `<tr><td>${esc(it.name)}</td><td>${esc(it.now)}</td><td>${badge(it.status)}</td><td>${esc(it.source)}</td></tr>`)).join('');

const html = `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Laporan Kebutuhan Data SIFAK</title>
<style>
@page { size: A4; margin: 16mm 14mm 16mm 14mm; }
* { box-sizing: border-box; }
body { font-family: 'DejaVu Sans', 'Noto Sans', Arial, sans-serif; font-size: 8.6pt; color: #1f2937; line-height: 1.45; margin: 0; }
h1 { font-size: 22pt; margin: 0 0 4mm; color: #0E8A7B; line-height: 1.15; }
h2 { font-size: 13pt; margin: 0 0 2mm; color: #0f172a; border-bottom: 2px solid #0E8A7B; padding-bottom: 1.5mm; }
h2 .num { display: inline-block; background: #0E8A7B; color: #fff; border-radius: 3px; padding: 0 2.2mm; margin-right: 2.5mm; font-size: 11pt; }
h3 { font-size: 10pt; margin: 4mm 0 1.5mm; color: #0E8A7B; }
.cover { height: 255mm; display: flex; flex-direction: column; justify-content: space-between; page-break-after: always; }
.cover .top { border-left: 6px solid #0E8A7B; padding-left: 6mm; margin-top: 30mm; }
.cover .sub { font-size: 12pt; color: #475569; }
.cover .info td { padding: 1mm 4mm 1mm 0; font-size: 9.5pt; }
.group { page-break-before: always; }
.intro { color: #475569; margin: 0 0 2mm; }
.entity { page-break-inside: avoid; margin-bottom: 4mm; }
table { width: 100%; border-collapse: collapse; }
table.cols th { background: #0E8A7B; color: #fff; text-align: left; font-weight: 600; padding: 1.4mm 1.8mm; font-size: 8pt; }
table.cols td, table.list td { padding: 1.2mm 1.8mm; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
table.cols tr:nth-child(even) td, table.list tr:nth-child(even) td { background: #f8fafc; }
table.list th { background: #e2f3f1; text-align: left; padding: 1.4mm 1.8mm; font-size: 8pt; }
table.meta td { width: 33%; padding: 1.4mm 2mm; background: #f1f5f9; border: 2px solid #fff; vertical-align: top; }
.k { display: block; font-size: 7pt; text-transform: uppercase; letter-spacing: .4px; color: #64748b; }
code { font-family: 'DejaVu Sans Mono', monospace; font-size: 7.4pt; color: #334155; word-break: break-word; }
.ex { color: #475569; }
.note { background: #fff7ed; border-left: 3px solid #D97706; padding: 1.5mm 2.5mm; margin: 1.5mm 0; }
.badge { display: inline-block; padding: .2mm 1.6mm; border-radius: 8px; font-size: 7pt; font-weight: 600; white-space: nowrap; }
.badge.ok { background: #dcfce7; color: #166534; } .badge.warn { background: #fef3c7; color: #92400e; } .badge.bad { background: #fee2e2; color: #991b1b; }
.req { font-size: 7.4pt; font-weight: 600; } .req.w { color: #b91c1c; } .req.o { color: #64748b; } .req.s { color: #2563eb; }
.legend td { padding: 1mm 3mm 1mm 0; }
.pb { page-break-before: always; }
</style></head><body>
<div class="cover">
  <div class="top">
    <div class="sub">Sistem Informasi Fakultas Terintegrasi (SIFAK)</div>
    <h1>Laporan Kebutuhan Data<br>Pengganti Data Seeder</h1>
    <div class="sub">Daftar kolom yang harus dikumpulkan untuk kurikulum, mata kuliah, RPS, dosen, mahasiswa, KRS/KHS, dan konfigurasi layanan</div>
  </div>
  <table class="info">
    <tr><td><b>Tenant</b></td><td>Fakultas Ilmu Komputer, Universitas Esa Unggul (fasilkom)</td></tr>
    <tr><td><b>Kondisi data</b></td><td>Hitungan basis data per ${DATE}</td></tr>
  </table>
</div>

<h2><span class="num">0</span>Ringkasan</h2>
<p>Sebagian besar data di SIFAK saat ini berasal dari <i>seeder</i> (data contoh). Laporan ini menjabarkan, untuk setiap jenis data, <b>kolom apa saja yang perlu dikumpulkan</b>, format, contoh isian, dan dari mana datanya bisa diperoleh, agar data seeder dapat diganti dengan data asli.</p>
<table class="legend"><tr>
  <td>${req(W)} harus ada agar fitur berjalan</td><td>${req(O)} melengkapi, boleh kosong</td><td>${req(S)} dihitung otomatis, tidak perlu dikumpulkan</td>
</tr></table>

<h3>Prioritas pengumpulan</h3>
<table class="list"><thead><tr><th style="width:5%">#</th><th style="width:30%">Data</th><th>Alasan</th><th style="width:20%">Diminta ke</th></tr></thead>
<tbody>${priorities.map((p) => `<tr>${p.map((x) => `<td>${esc(x)}</td>`).join('')}</tr>`).join('')}</tbody></table>

<h3>Status setiap jenis data</h3>
<table class="list"><thead><tr><th style="width:26%">Jenis data</th><th style="width:34%">Jumlah saat ini</th><th style="width:14%">Status</th><th>Sumber</th></tr></thead>
<tbody>${summaryRows}</tbody></table>

${body}

<section class="group">
  <h2><span class="num">${secNo + 1}</span>Format Berkas Pengumpulan</h2>
  <p class="intro">Kirim dalam bentuk CSV atau XLSX, satu berkas per jenis data, baris pertama berisi nama kolom berikut. Gunakan <b>kode</b> (kode MK, NIDN, NIM, kode prodi) sebagai penghubung antar berkas, bukan nama.</p>
  <table class="list"><thead><tr><th style="width:24%">Berkas</th><th>Header kolom</th></tr></thead><tbody>
    <tr><td>mata_kuliah.csv</td><td><code>kode_mk, nama_mk, sks, semester, jenis, prasyarat, rumpun_ilmu, kode_prodi</code></td></tr>
    <tr><td>cpl.csv</td><td><code>kode_cpl, nama, deskripsi, kategori</code></td></tr>
    <tr><td>pemetaan_mk_cpl.csv</td><td><code>kode_mk, kode_cpl, bobot</code></td></tr>
    <tr><td>rps.xlsx (1 sheet/MK)</td><td><code>identitas RPS · CPMK (kode, deskripsi, cpl, bobot) · Sub-CPMK (kode, cpmk, deskripsi, indikator, bobot) · 16 pertemuan</code></td></tr>
    <tr><td>dosen.csv</td><td><code>nidn, nama, email, kode_prodi, jabatan_fungsional, pendidikan_terakhir, kbk, keahlian, status</code></td></tr>
    <tr><td>dosen_pendidikan.csv</td><td><code>nidn, jenjang, institusi, prodi, tahun_lulus, bidang</code></td></tr>
    <tr><td>publikasi.csv</td><td><code>nidn, email, nama, judul, tahun, jenis, penerbit, doi, bidang, kata_kunci</code></td></tr>
    <tr><td>sertifikasi.csv</td><td><code>nidn, nama_sertifikasi, penerbit, nomor, tanggal_terbit, tanggal_kedaluwarsa, bidang</code></td></tr>
    <tr><td>riwayat_mengajar.csv</td><td><code>nidn, kode_mk, kode_semester, kelas, sks, jumlah_mahasiswa, rata_edom</code></td></tr>
    <tr><td>mahasiswa.csv</td><td><code>nim, nama, email, angkatan, semester, kode_prodi, nidn_dosen_pa, status</code></td></tr>
    <tr><td>krs_khs.csv</td><td><code>nim, semester, kode_mk, nama_mk, sks, nilai</code> (format yang sudah diterima fitur unggah M4)</td></tr>
    <tr><td>ruangan.csv</td><td><code>kode, nama, kapasitas, jenis, gedung, lantai</code></td></tr>
    <tr><td>tugas_akhir.csv</td><td><code>nim, judul, judul_en, kata_kunci, nidn_pembimbing_1, nidn_pembimbing_2, semester_mulai, status</code></td></tr>
  </tbody></table>
  <p class="note">Contoh isian <code>krs_khs.csv</code>, <code>publikasi.csv</code>, <code>ruangan.csv</code>, dan <code>mahasiswa.csv</code> sudah tersedia di <code>docs/penjabaran-alur/templat-csv/</code>.</p>
</section>
</body></html>`;

(async () => {
  fs.mkdirSync(OUT_DIR, { recursive: true });
  const tmp = path.join(OUT_DIR, '_laporan.html');
  fs.writeFileSync(tmp, html);
  const browser = await launch();
  const page = await browser.newPage();
  await page.goto('file://' + tmp, { waitUntil: 'load' });
  await page.pdf({
    path: OUT, format: 'A4', printBackground: true, preferCSSPageSize: true,
    displayHeaderFooter: true, headerTemplate: '<span></span>',
    footerTemplate: '<div style="font-size:7pt;color:#94a3b8;width:100%;padding:0 14mm;display:flex;justify-content:space-between"><span>SIFAK · Laporan Kebutuhan Data</span><span><span class="pageNumber"></span> / <span class="totalPages"></span></span></div>',
  });
  await browser.close();
  fs.unlinkSync(tmp);
  console.log('PDF:', OUT);
})();
