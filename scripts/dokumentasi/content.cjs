// Sumber konten Dokumentasi Modul SIFAK (Proposal Revisi 61, subbab 4.1.5–4.1.6).
// Dipakai oleh shots.cjs (screenshot sistem berjalan) dan build-pdf.cjs (dokumen A4).
//
// shot: [akun, path, opsi]
//   akun : guest | superadmin | admin | kaprodi | dosen | mhs | rina | budi
//   opsi : action  -> nama aksi Filament (wire:click) yang membuka modal
//          inRow   -> teks pada baris/kartu tempat aksi berada
//          full    -> tangkapan satu halaman penuh; mobile -> viewport ponsel
//          phase   -> state demo yang dibutuhkan (lihat stage.php); default "base"

const date = '16 November 2026';

const accounts = {
  superadmin: ['Super Admin', 'admin@admin.com', 'Panel pusat'],
  admin: ['Admin Fakultas', 'admin.fasilkom@sifak.local', 'Panel Admin'],
  kaprodi: ['Kaprodi', 'kaprodi.fasilkom@sifak.local', 'Panel Pimpinan'],
  dosen: ['Dosen (PA, pembimbing, penguji)', 'dosen.fasilkom@sifak.local', 'Panel Dosen'],
  mhs: ['Mahasiswa', 'mahasiswa.fasilkom@sifak.local', 'Panel Mahasiswa'],
  rina: ['Mahasiswa demo (Rina, prodi SI)', 'mahasiswa.demo@sifak.local', 'Panel Mahasiswa'],
  budi: ['Mahasiswa demo (Budi)', 'mahasiswa.demo2@sifak.local', 'Panel Mahasiswa'],
};

const modules = [
  {
    code: 'MT', name: 'Multi-Tenant & Pembuatan Tenant', fig: 'Gambar 4.17 dan 4.18', color: '#475569',
    flowcharts: [['MT-arsitektur.png', 'Gambar 4.17 Arsitektur multi-tenant SIFAK per universitas'], ['MT-pembuatan-tenant.png', 'Gambar 4.18 Alur pembuatan tenant universitas']],
    actors: 'Super Admin (panel pusat), pengguna tenant',
    summary: 'Setiap universitas adalah satu tenant dengan basis data sendiri. Tenant resolver membaca subdomain, mencarinya di landlord database, lalu mengalihkan koneksi ke basis data tenant. Super Admin hanya mengelola tenant di panel pusat dan tidak mengakses data akademik tenant.',
    steps: [
      {
        title: 'Masuk melalui subdomain universitas',
        text: 'Pengguna membuka subdomain universitasnya. Resolver memuat tenant aktif dan semua query, berkas, cache, dan log hanya menjangkau tenant tersebut. Satu halaman login dipakai semua peran; setelah login pengguna diarahkan ke panel sesuai perannya.',
        shots: [{ id: 'mt-01', shot: ['guest', '/admin/login'], caption: 'Halaman masuk tenant universitas' }],
      },
      {
        title: 'Subdomain tidak terdaftar atau tenant nonaktif ditolak',
        text: 'Subdomain yang tidak ada di landlord database, atau tenant berstatus nonaktif, tidak diarahkan ke data tenant mana pun (Tabel 4.5: tenant nonaktif tidak dapat diakses).',
        shots: [{ id: 'mt-02', shot: ['guest', 'https://tidakada.sifakueu.test/admin/login'], caption: 'Halaman tenant tidak tersedia' }],
      },
      {
        title: 'Super Admin mengelola daftar tenant',
        text: 'Panel pusat menampilkan seluruh tenant universitas beserta subdomain, basis data, status, dan waktu provisioning. Tenant dapat diaktifkan atau dinonaktifkan dari sini.',
        shots: [
          { id: 'mt-03', shot: ['superadmin', '/admin', { full: true }], caption: 'Dasbor platform Super Admin' },
          { id: 'mt-04', shot: ['superadmin', '/admin/tenants'], caption: 'Daftar tenant universitas' },
        ],
      },
      {
        title: 'Membuat tenant: validasi slug → DB + migrasi → admin & konfigurasi awal → M1–M7 aktif',
        text: 'Super Admin mengisi nama universitas dan slug. Sistem memvalidasi slug (regex ^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$, bukan reserved subdomain, dan unik), membuat tenant dan subdomain, membuat basis data tenant dan menjalankan migrasi, membuat admin tenant beserta konfigurasi awal (fakultas, program studi, kurikulum, dan ambang alert M3 bawaan), lalu mengaktifkan modul M1–M7.',
        shots: [{ id: 'mt-05', shot: ['superadmin', '/admin/tenants/create', { full: true }], caption: 'Form pembuatan tenant: identitas & slug, admin awal, dan konfigurasi awal' }],
      },
    ],
  },
  {
    code: 'M1', name: 'Sidang Sempro dan TA', fig: 'Gambar 4.10', color: '#0E8A7B',
    flowcharts: [['M1.png', 'Gambar 4.10 Flowchart sistem sidang Sempro dan TA (M1)']],
    actors: 'Mahasiswa, Kaprodi, Admin Fakultas, Dosen penguji',
    summary: 'Pendaftaran divalidasi otomatis; sistem merekomendasikan penguji yang tersedia, rumpun ilmunya sejalan, dan belum 10 sidang; Kaprodi menyetujui; dosen dikonfirmasi kesediaannya; sistem memeriksa penetapan dan menyusun jadwal bebas bentrok; hasil sidang memicu berita acara PDF, pembaruan status studi, dan pengarsipan TA ke M7.',
    steps: [
      {
        title: 'Mahasiswa mengirim formulir pendaftaran sidang',
        text: 'Mahasiswa memilih jenis sidang (Sempro/TA), mengunggah berkas, lalu menekan Submit. Kartu pendaftaran menampilkan progres status dan alasan bila ditolak.',
        shots: [
          { id: 'm1-01', shot: ['rina', '/mahasiswa/sidang-registrations'], caption: 'Mahasiswa: kartu pendaftaran sidang dengan progres status' },
          { id: 'm1-02', shot: ['rina', '/mahasiswa/sidang-registrations', { action: 'uploadFiles' }], caption: 'Mahasiswa: unggah kelengkapan berkas sidang' },
        ],
      },
      {
        title: 'Validasi aturan: SKS, IPK, prasyarat, kelengkapan berkas',
        text: 'Saat Submit, sistem memeriksa syarat tenant. Bila tidak terpenuhi, pendaftaran ditolak dan alasannya ditampilkan ke mahasiswa. Bila terpenuhi, pendaftaran disimpan dengan status "menunggu persetujuan rekomendasi penguji" dan sistem langsung menyusun rekomendasi penguji (tersedia, rumpun ilmu sejalan dari profiling M5, dan belum 10 sidang).',
        shots: [],
      },
      {
        title: 'Kaprodi menyetujui (approval) rekomendasi penguji',
        text: 'Kaprodi menerima notifikasi dan membuka daftar rekomendasi. Setiap dosen ditampilkan dengan rumpun ilmu, skor kecocokan, dan jumlah sidang yang sudah diuji (x/10). Kaprodi memilih dua penguji dari daftar tersebut.',
        shots: [{ id: 'm1-03', shot: ['kaprodi', '/pimpinan/sidang-registrations', { action: 'approveExaminers', inRow: 'Budi' }], caption: 'Kaprodi: persetujuan rekomendasi penguji' }],
      },
      {
        title: 'Admin Fakultas atau sistem menghubungi dosen (konfirmasi kesediaan)',
        text: 'Setelah disetujui, sistem mengirim notifikasi konfirmasi ke dosen. Admin Fakultas memantau status setiap penguji dan dapat mencatat jawaban dosen yang dihubungi secara langsung.',
        shots: [{ id: 'm1-04', shot: ['admin', '/admin/sidang-registrations', { action: 'contactExaminer', inRow: 'Budi', phase: 'm1-confirm' }], caption: 'Admin Fakultas: hubungi / catat kesediaan penguji' }],
      },
      {
        title: 'Dosen bersedia?',
        text: 'Dosen menjawab Bersedia atau Tidak Bersedia (wajib menyertakan alasan) dari panelnya. Jika tidak bersedia, Admin Fakultas menindaklanjuti ke Kaprodi.',
        shots: [
          { id: 'm1-05', shot: ['dosen', '/dosen/sidang-assignments', { phase: 'm1-confirm' }], caption: 'Dosen: daftar permintaan konfirmasi kesediaan menguji' },
          { id: 'm1-06', shot: ['dosen', '/dosen/sidang-assignments', { action: 'unwilling', inRow: 'Dr. Dosen FASILKOM', phase: 'm1-confirm' }], caption: 'Dosen: menyatakan tidak bersedia beserta alasan' },
        ],
      },
      {
        title: 'Tidak bersedia → Kaprodi mengubah penguji berdasarkan rekomendasi',
        text: 'Kaprodi memilih pengganti hanya dari daftar rekomendasi (dosen yang menolak dikecualikan). Dosen pengganti otomatis dihubungi kembali. Jalur yang sama dipakai bila pemeriksaan sistem gagal (penguji = pembimbing, jadwal bentrok, atau sudah 10 sidang).',
        shots: [{ id: 'm1-07', shot: ['kaprodi', '/pimpinan/sidang-registrations', { action: 'changeExaminer', inRow: 'Budi', phase: 'm1-change' }], caption: 'Kaprodi: ubah penguji dengan validasi' }],
      },
      {
        title: 'Pemeriksaan penetapan dan alokasi jadwal bebas bentrok',
        text: 'Jika semua penguji bersedia, sistem memeriksa penguji ≠ pembimbing, jadwal tidak berbenturan, dan jumlah sidang < 10, lalu mengalokasikan tanggal, ruang, dan waktu tanpa bentrok. Event "jadwal ditetapkan" masuk antrean dan notifikasi dikirim ke mahasiswa, pembimbing, dan penguji.',
        shots: [{ id: 'm1-08', shot: ['admin', '/admin/sidang-schedules'], caption: 'Admin Fakultas: kalender jadwal sidang' }],
      },
      {
        title: 'Penguji menginput hasil → berita acara PDF, status studi, arsip M7',
        text: 'Penguji menginput nilai dan keputusan (lulus/tidak lulus). Pekerjaan latar belakang membuat berita acara PDF, memperbarui status studi mahasiswa, dan—bila sidang TA lulus—menjadikan dokumen TA final lalu mengarsipkannya ke repositori M7.',
        shots: [
          { id: 'm1-09', shot: ['dosen', '/dosen/sidang-scores/create'], caption: 'Dosen penguji: input nilai dan hasil sidang' },
          { id: 'm1-10', shot: ['admin', '/admin/sidang-minutes'], caption: 'Berita acara sidang yang dibuat otomatis' },
        ],
      },
    ],
  },
  {
    code: 'M2', name: 'Surat Menyurat', fig: 'Gambar 4.11', color: '#0284C7',
    flowcharts: [['M2.png', 'Gambar 4.11 Flowchart sistem surat menyurat (M2)']],
    actors: 'Pemohon (mahasiswa/dosen), pejabat penyetuju (Kaprodi/Dekan), Admin Fakultas',
    summary: 'Pemohon memilih jenis surat dari katalog; sistem mengisi template dengan data pemohon dan membentuk rute persetujuan berjenjang dari konfigurasi tenant. Surat yang tidak disetujui dikembalikan dengan catatan; surat yang disetujui mendapat nomor otomatis unik dan berurutan (dalam transaksi DB), dibuatkan PDF oleh job latar belakang, diarsipkan, dan pemohon diberi notifikasi.',
    steps: [
      {
        title: 'Pemohon memilih jenis surat dan mengisi pengajuan beserta lampiran',
        text: 'Katalog hanya menampilkan jenis surat aktif. Isian dan lampiran wajib mengikuti konfigurasi jenis surat. Saat diajukan, sistem mengisi template dengan data pemohon dan membentuk rute persetujuan.',
        shots: [{ id: 'm2-01', shot: ['mhs', '/mahasiswa/surats/create', { full: true }], caption: 'Mahasiswa: katalog dan pengajuan surat' }],
      },
      {
        title: 'Pejabat memeriksa dan memutuskan',
        text: 'Penyetuju pada jenjang aktif menerima notifikasi. Daftar surat menampilkan status dan jenjang yang sedang menunggu.',
        shots: [{ id: 'm2-02', shot: ['kaprodi', '/pimpinan/surats'], caption: 'Kaprodi: daftar surat menunggu persetujuan' }],
      },
      {
        title: 'Tidak disetujui → status "dikembalikan" dengan catatan perbaikan',
        text: 'Catatan perbaikan wajib diisi dan dikirim ke pemohon. Pemohon memperbaiki lalu mengajukan ulang; rute persetujuan dibentuk ulang.',
        shots: [{ id: 'm2-03', shot: ['kaprodi', '/pimpinan/surats', { action: 'revision' }], caption: 'Kaprodi: kembalikan surat dengan catatan perbaikan' }],
      },
      {
        title: 'Disetujui → nomor otomatis → PDF → arsip & notifikasi',
        text: 'Setelah jenjang terakhir menyetujui, nomor surat dibuat sesuai format tenant di dalam transaksi basis data (unik dan berurutan). Job latar belakang membuat PDF surat, mengarsipkannya, dan memberi tahu pemohon.',
        shots: [
          { id: 'm2-04', shot: ['kaprodi', '/pimpinan/surats', { action: 'approve' }], caption: 'Kaprodi: setujui surat' },
          { id: 'm2-05', shot: ['mhs', '/mahasiswa/surats'], caption: 'Mahasiswa: surat selesai dengan nomor otomatis dan unduhan PDF' },
          { id: 'm2-06', shot: ['admin', '/admin/letter-archives'], caption: 'Admin Fakultas: arsip surat dan jejak audit' },
        ],
      },
    ],
  },
  {
    code: 'M3', name: 'Monitoring dan Alert', fig: 'Gambar 4.12', color: '#D97706',
    flowcharts: [['M3.png', 'Gambar 4.12 Flowchart sistem monitoring dan alert (M3)']],
    actors: 'Mahasiswa, Dosen PA, Kaprodi',
    summary: 'Setiap kali KHS atau data akademik tersimpan, rule engine membandingkan IPK, SKS lulus, dan status sempro dengan ambang tenant. Jika tidak ada pelanggaran hanya dasbor yang diperbarui; jika ada, alert dibuat sesuai tingkat risiko dan Dosen PA diberi notifikasi. Scheduler mengeskalasi alert yang tidak ditindaklanjuti ke Kaprodi (alert tinggi paling lambat 3 hari); alert baru dapat ditutup setelah tindak lanjut dicatat.',
    steps: [
      {
        title: 'Data KHS tersimpan → event evaluasi → rule engine',
        text: 'Contoh: unggahan KRS/KHS di M4 memicu evaluasi. Ambang bawaan: IPK < 2,5; SKS lulus < 50% kurikulum pada semester 6; SKS cukup tetapi belum mendaftar sempro. Mahasiswa melihat status studinya dan peringatan pada dasbor.',
        shots: [
          { id: 'm3-01', shot: ['rina', '/mahasiswa', { full: true }], caption: 'Mahasiswa: dasbor studi dan alert' },
          { id: 'm3-02', shot: ['rina', '/mahasiswa/alerts'], caption: 'Mahasiswa: daftar peringatan studi' },
        ],
      },
      {
        title: 'Melanggar aturan → alert sesuai tingkat risiko, notifikasi ke Dosen PA',
        text: 'Kaprodi dan Dosen PA melihat daftar mahasiswa berisiko beserta indikator yang dilanggar.',
        shots: [{ id: 'm3-03', shot: ['kaprodi', '/pimpinan/monitoring-snapshots'], caption: 'Kaprodi: daftar status studi / mahasiswa berisiko' }],
      },
      {
        title: 'Ditindaklanjuti dalam batas waktu? Tidak → eskalasi otomatis ke Kaprodi',
        text: 'Scheduler memeriksa alert yang lewat batas (tinggi 3 hari, sedang 7 hari, rendah 14 hari) dan mengeskalasikannya ke Kaprodi.',
        shots: [{ id: 'm3-04', shot: ['kaprodi', '/pimpinan/alert-escalations'], caption: 'Kaprodi: eskalasi alert yang masuk' }],
      },
      {
        title: 'Tindak lanjut dicatat; alert ditutup',
        text: 'Tindak lanjut (catatan, jenis tindakan, rencana berikutnya) wajib dicatat sebelum alert dapat ditutup.',
        shots: [{ id: 'm3-05', shot: ['kaprodi', '/pimpinan/alerts', { action: 'followUp' }], caption: 'Kaprodi/Dosen PA: catat tindak lanjut alert' }],
      },
      {
        title: 'Ambang dapat dikonfigurasi per tenant',
        text: 'Aturan dan ambang alert disimpan per tenant dan dapat diubah pimpinan tanpa mengubah kode.',
        shots: [{ id: 'm3-06', shot: ['kaprodi', '/pimpinan/monitoring-rules'], caption: 'Aturan dan ambang alert tenant' }],
      },
    ],
  },
  {
    code: 'M4', name: 'Unggah KRS dan KHS dari SIAKAD', fig: 'Gambar 4.13', color: '#7C3AED',
    flowcharts: [['M4.png', 'Gambar 4.13 Flowchart sistem unggah KRS dan KHS dari SIAKAD (M4)']],
    actors: 'Mahasiswa (pengunggah), Kaprodi/Dekan (pemantau)',
    summary: 'Data KRS/KHS tidak dapat diimpor langsung dari SIAKAD, sehingga mahasiswa mengunduh berkas dari SIAKAD lalu mengunggahnya. Sistem memeriksa jenis dan ukuran berkas, mengekstraksi NIM, semester, mata kuliah, SKS, dan nilai, lalu memvalidasi kesesuaian dengan akun dan kurikulum tenant. Data valid disimpan dan memicu M3 dan M6.',
    steps: [
      {
        title: 'Mahasiswa mengunggah berkas KRS & KHS hasil unduhan SIAKAD',
        text: 'Berkas yang diterima: PDF teks SIAKAD, CSV, TXT, atau XLSX, maksimal 5 MB. Jenis dan ukuran berkas diperiksa sebelum ekstraksi.',
        shots: [
          { id: 'm4-01', shot: ['rina', '/mahasiswa/krs'], caption: 'Mahasiswa: KRS/KHS per semester yang sudah tersimpan' },
          { id: 'm4-02', shot: ['rina', '/mahasiswa/krs', { action: 'uploadSiakad' }], caption: 'Mahasiswa: unggah berkas KRS & KHS dari SIAKAD' },
        ],
      },
      {
        title: 'Ekstraksi dan validasi',
        text: 'NIM harus sesuai akun, setiap mata kuliah harus terdaftar pada kurikulum tenant dengan SKS yang sama, dan total SKS harus sesuai. Bila tidak, berkas ditolak beserta daftar alasannya sehingga mahasiswa dapat mengunggah ulang.',
        shots: [{ id: 'm4-03', shot: ['rina', '/mahasiswa/krs-details'], caption: 'Mahasiswa: hasil ekstraksi mata kuliah, SKS, dan nilai' }],
      },
      {
        title: 'Data disimpan → event "KRS dan KHS tersimpan" memicu M3 dan M6',
        text: 'IPK, SKS lulus, dan semester mahasiswa diperbarui. Pada data demo, unggahan semester 1–6 Rina (Kurikulum SI 2022) otomatis menghasilkan evaluasi M3 dan capaian IK/CPL M6 tanpa langkah manual.',
        shots: [],
      },
    ],
  },
  {
    code: 'M5', name: 'Profiling Dosen dan Rekomendasi Pengajaran', fig: 'Gambar 4.14', color: '#DC2626',
    flowcharts: [['M5.png', 'Gambar 4.14 Flowchart sistem rumpun ilmu dan rekomendasi dosen (M5)']],
    actors: 'Admin Fakultas (impor publikasi), Dosen (profil sendiri), Kaprodi/Dekan (dasbor)',
    summary: 'Publikasi dosen (Google Scholar, SINTA, Scopus) diimpor ke profil dosen. TF-IDF dan cosine similarity mencocokkan teks publikasi dengan daftar rumpun ilmu; rumpun ilmu dosen ditetapkan dan menjadi dasar rekomendasi pengampu (M5), penguji (M1), dan pembimbing (M7). Rekomendasi pengampu per mata kuliah hanya ditampilkan pada dasbor Kaprodi, tanpa pemilihan atau penetapan di dalam SIFAK.',
    steps: [
      {
        title: 'Data publikasi diimpor ke profil dosen',
        text: 'Data dosen pada demo berasal dari "Data Dosen Fasilkom 05 Juni 2026" (63 dosen, NIDN, jabatan, serdos) dan publikasi Google Scholar 2022–2024. Admin Fakultas dapat mengimpor publikasi tambahan dalam format CSV.',
        shots: [
          { id: 'm5-01', shot: ['admin', '/admin/dosen-publikasis'], caption: 'Admin Fakultas: daftar publikasi dosen' },
          { id: 'm5-02', shot: ['admin', '/admin/dosen-publikasis', { action: 'importPublications' }], caption: 'Admin Fakultas: impor publikasi dosen (CSV)' },
        ],
      },
      {
        title: 'TF-IDF + cosine similarity → rumpun ilmu dosen ditetapkan',
        text: 'Rumpun ilmu dosen ditetapkan bila skor kemiripan mencapai ambang dan disimpan pada profil dosen bersama skornya.',
        shots: [{ id: 'm5-03', shot: ['kaprodi', '/pimpinan/dosen-profils'], caption: 'Profil dosen dengan rumpun ilmu hasil profiling' }],
      },
      {
        title: 'Dasbor rumpun ilmu dan statistik dosen',
        text: 'Kaprodi melihat sebaran rumpun ilmu dan statistik dosen.',
        shots: [{ id: 'm5-04', shot: ['kaprodi', '/pimpinan/rumpun-ilmus', { full: true }], caption: 'Kaprodi: dasbor rumpun ilmu dan statistik dosen' }],
      },
      {
        title: 'Rekomendasi dosen pengajar per mata kuliah (hanya dilihat)',
        text: 'Rumpun ilmu dosen dicocokkan dengan rumpun mata kuliah dan ketersediaan dosen diperiksa. Daftar ditampilkan sebagai informasi; tidak ada tombol memilih atau menetapkan pengampu.',
        shots: [{ id: 'm5-05', shot: ['kaprodi', '/pimpinan/rekomendasi-pengampus'], caption: 'Kaprodi: rekomendasi dosen pengajar per mata kuliah' }],
      },
    ],
  },
  {
    code: 'M6', name: 'Profiling Mahasiswa dan Rekomendasi Profil Lulusan', fig: 'Gambar 4.15', color: '#059669',
    flowcharts: [['M6.png', 'Gambar 4.15 Flowchart sistem profiling mahasiswa dan rekomendasi (M6)']],
    actors: 'Mahasiswa, Kaprodi/Dekan',
    summary: 'Penyimpanan KRS/KHS memicu profiling. Sistem memuat RPS mata kuliah pada KRS (CPMK, Sub-CPMK, IK, CPL), menghitung capaian IK dari nilai KHS melalui CPMK, capaian CPL dari IK penyusunnya, dan keahlian dari Sub-CPMK. Jika SKS ditempuh ≥ 50% kurikulum, mahasiswa menginput keahlian yang ingin dicapai dan sistem menampilkan tiga profil lulusan teratas beserta gap CPL. Mahasiswa menentukan pilihannya sendiri.',
    steps: [
      {
        title: 'Capaian IK dari nilai KHS (melalui CPMK)',
        text: 'Kurikulum 2022 memakai RPS dummy (draf), sedangkan Kurikulum OBE 2026 memakai 27 RPS asli dan 43 IK resmi SIAKAD.',
        shots: [{ id: 'm6-01', shot: ['rina', '/mahasiswa/mahasiswa-ik-scores'], caption: 'Mahasiswa: capaian indikator kinerja (IK)' }],
      },
      {
        title: 'Capaian CPL dari IK penyusunnya',
        text: 'Setiap CPL dihitung dari IK yang menyusunnya.',
        shots: [{ id: 'm6-02', shot: ['rina', '/mahasiswa/mahasiswa-cpl-scores'], caption: 'Mahasiswa: capaian CPL' }],
      },
      {
        title: 'SKS ≥ 50% kurikulum? Ya → input keahlian yang ingin dicapai',
        text: 'Jika belum 50%, rekomendasi profil lulusan belum ditampilkan dan sistem menjelaskan alasannya.',
        shots: [{ id: 'm6-03', shot: ['rina', '/mahasiswa/mahasiswa-profiles', { action: 'targetSkills' }], caption: 'Mahasiswa: input keahlian target (syarat 50% SKS)' }],
      },
      {
        title: 'Tiga profil lulusan teratas beserta gap CPL',
        text: 'Profil lulusan ditampilkan sebagai arah karier; keputusan akhir tetap pada mahasiswa.',
        shots: [
          { id: 'm6-04', shot: ['rina', '/mahasiswa/mahasiswa-graduate-profile-scores'], caption: 'Mahasiswa: tiga profil lulusan teratas' },
          { id: 'm6-05', shot: ['rina', '/mahasiswa/student-recommendations'], caption: 'Mahasiswa: rekomendasi arah karier dan gap CPL' },
        ],
      },
      {
        title: 'Dasbor sebaran profil lulusan',
        text: 'Kaprodi dan Dekan memantau sebaran profil lulusan mahasiswa.',
        shots: [{ id: 'm6-06', shot: ['kaprodi', '/pimpinan/mahasiswa-graduate-profile-scores'], caption: 'Kaprodi: sebaran profil lulusan' }],
      },
    ],
  },
  {
    code: 'M7', name: 'Dokumen TA dan Repositori', fig: 'Gambar 4.16', color: '#9333EA',
    flowcharts: [['M7.png', 'Gambar 4.16 Flowchart sistem dokumen TA dan repositori (M7)']],
    actors: 'Mahasiswa, Dosen pembimbing, Admin Fakultas',
    summary: 'Rumpun ilmu judul TA ditentukan dengan TF-IDF dan cosine similarity, lalu dosen dengan rumpun sejalan dan tersedia direkomendasikan. Mahasiswa memilih pembimbing; dosen menyetujui (acc) sebelum konsultasi dibuka. Setiap perubahan bab disimpan sebagai versi baru dan dicatat pada log revisi; dosen memberi komentar dan nilai per bab. Setelah semua bab disetujui dan dokumen valid, job latar belakang mengompilasi PDF/DOCX; setelah lulus sidang dokumen menjadi final dan diarsipkan ke repositori.',
    steps: [
      {
        title: 'Mahasiswa memilih/menginput judul TA; rumpun ilmu judul ditentukan',
        text: 'Kartu TA menampilkan judul, rumpun ilmu hasil TF-IDF, dan status pembimbingan.',
        shots: [{ id: 'm7-01', shot: ['rina', '/mahasiswa/tugas-akhirs'], caption: 'Mahasiswa: judul TA dan status pembimbingan' }],
      },
      {
        title: 'Memilih dosen pembimbing dari daftar rekomendasi',
        text: 'Hanya dosen yang rumpun ilmunya sejalan dan tersedia yang dapat dipilih.',
        shots: [{ id: 'm7-02', shot: ['rina', '/mahasiswa/tugas-akhirs', { action: 'chooseSupervisor' }], caption: 'Mahasiswa: pilih pembimbing dari rekomendasi' }],
      },
      {
        title: 'Dosen menyetujui (acc) pembimbingan?',
        text: 'Jika ditolak, mahasiswa memilih ulang. Jika disetujui, konsultasi skripsi dibuka.',
        shots: [{ id: 'm7-03', shot: ['dosen', '/dosen/tugas-akhirs', { action: 'respondSupervision', inRow: 'Budi' }], caption: 'Dosen: acc / tolak permohonan pembimbingan' }],
      },
      {
        title: 'Mahasiswa menginput daftar isi, daftar pustaka, dan bab 1–5',
        text: 'Editor memakai template bab tenant. Setiap simpan membuat versi baru (versi lama tidak ditimpa) dan tercatat di log revisi.',
        shots: [
          { id: 'm7-04', shot: ['rina', '/mahasiswa/ta-documents', { phase: 'm7-consult' }], caption: 'Mahasiswa: daftar bab TA dan statusnya' },
          { id: 'm7-05', shot: ['rina', '/mahasiswa/ta-documents', { action: 'writeContent', inRow: 'Bab 2', phase: 'm7-consult' }], caption: 'Mahasiswa: editor bab berbasis template' },
        ],
      },
      {
        title: 'Dosen memberi komentar dan menilai per bab',
        text: 'Bab yang belum disetujui dikembalikan untuk direvisi; bab yang disetujui diberi nilai.',
        shots: [
          { id: 'm7-06', shot: ['dosen', '/dosen/ta-documents', { action: 'approve', inRow: 'Bab 1', phase: 'm7-consult' }], caption: 'Dosen: setujui dan nilai bab' },
          { id: 'm7-07', shot: ['dosen', '/dosen/ta-progress-logs', { phase: 'm7-consult' }], caption: 'Dosen: log revisi dokumen TA' },
        ],
      },
      {
        title: 'Validasi kelengkapan → kompilasi PDF/DOCX → siap sidang (M1)',
        text: 'Sistem memeriksa kelengkapan bab dan format daftar pustaka; bila valid, job latar belakang mengompilasi dokumen utuh sesuai template tenant sehingga siap didaftarkan sidang.',
        shots: [{ id: 'm7-08', shot: ['admin', '/admin/tugas-akhirs'], caption: 'Admin Fakultas: progres dokumen TA' }],
      },
      {
        title: 'Setelah lulus sidang: dokumen final dan diarsipkan ke repositori',
        text: 'Repositori dapat dicari dan diakses sesuai hak akses.',
        shots: [{ id: 'm7-09', shot: ['mhs', '/mahasiswa/repository-items'], caption: 'Repositori TA dan pencarian' }],
      },
    ],
  },
];

const extra = [
  { id: 'x-01', shot: ['rina', '/mahasiswa', { mobile: true }], caption: 'Tampilan mobile dasbor mahasiswa' },
];

module.exports = { date, accounts, modules, extra };
