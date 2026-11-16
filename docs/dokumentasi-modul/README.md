# Dokumentasi Alur Modul SIFAK (M1–M7)

Dokumen ini menjabarkan alur setiap modul SIFAK sesuai flowchart Proposal TA SIFAK Revisi 61, Bab 4 (Gambar 4.10–4.18), beserta tangkapan layar sistem yang berjalan pada tenant demo **fasilkom.sifakueu.test**. Diperbarui 16 November 2026.

Versi cetak: [SIFAK_Dokumentasi_Alur_Modul_M1-M7.pdf](SIFAK_Dokumentasi_Alur_Modul_M1-M7.pdf)

## Daftar isi

- [MT — Multi-Tenant & Pembuatan Tenant](#mt) (Gambar 4.17 dan 4.18)
- [M1 — Sidang Sempro dan TA](#m1) (Gambar 4.10)
- [M2 — Surat Menyurat](#m2) (Gambar 4.11)
- [M3 — Monitoring dan Alert](#m3) (Gambar 4.12)
- [M4 — Unggah KRS dan KHS dari SIAKAD](#m4) (Gambar 4.13)
- [M5 — Profiling Dosen dan Rekomendasi Pengajaran](#m5) (Gambar 4.14)
- [M6 — Profiling Mahasiswa dan Rekomendasi Profil Lulusan](#m6) (Gambar 4.15)
- [M7 — Dokumen TA dan Repositori](#m7) (Gambar 4.16)
- [Akun demo](#akun-demo)
- [Membuat ulang dokumen ini](#membuat-ulang-dokumen-ini)

<a id="mt"></a>

## MT — Multi-Tenant & Pembuatan Tenant

Dokumen terpisah: [Markdown](per-modul/SIFAK_MT_Multi_Tenant_dan_Pembuatan_Tenant.md) · [PDF](per-modul/SIFAK_MT_Multi_Tenant_dan_Pembuatan_Tenant.pdf)

**Acuan:** Gambar 4.17 dan 4.18 · **Aktor:** Super Admin (panel pusat), pengguna tenant

Setiap universitas adalah satu tenant dengan basis data sendiri. Tenant resolver membaca subdomain, mencarinya di landlord database, lalu mengalihkan koneksi ke basis data tenant. Super Admin hanya mengelola tenant di panel pusat dan tidak mengakses data akademik tenant.

![Gambar 4.17 Arsitektur multi-tenant SIFAK per universitas](flowchart/MT-arsitektur.png)
*Gambar 4.17 Arsitektur multi-tenant SIFAK per universitas*

![Gambar 4.18 Alur pembuatan tenant universitas](flowchart/MT-pembuatan-tenant.png)
*Gambar 4.18 Alur pembuatan tenant universitas*

### Langkah alur

#### Langkah 1. Masuk melalui subdomain universitas

Pengguna membuka subdomain universitasnya. Resolver memuat tenant aktif dan semua query, berkas, cache, dan log hanya menjangkau tenant tersebut. Satu halaman login dipakai semua peran; setelah login pengguna diarahkan ke panel sesuai perannya.

![Halaman masuk tenant universitas](screenshots/mt-01.png)
*MT-01 — Halaman masuk tenant universitas*

#### Langkah 2. Subdomain tidak terdaftar atau tenant nonaktif ditolak

Subdomain yang tidak ada di landlord database, atau tenant berstatus nonaktif, tidak diarahkan ke data tenant mana pun (Tabel 4.5: tenant nonaktif tidak dapat diakses).

![Halaman tenant tidak tersedia](screenshots/mt-02.png)
*MT-02 — Halaman tenant tidak tersedia*

#### Langkah 3. Super Admin mengelola daftar tenant

Panel pusat menampilkan seluruh tenant universitas beserta subdomain, basis data, status, dan waktu provisioning. Tenant dapat diaktifkan atau dinonaktifkan dari sini.

![Dasbor platform Super Admin](screenshots/mt-03.png)
*MT-03 — Dasbor platform Super Admin*

![Daftar tenant universitas](screenshots/mt-04.png)
*MT-04 — Daftar tenant universitas*

#### Langkah 4. Membuat tenant: validasi slug → DB + migrasi → admin & konfigurasi awal → M1–M7 aktif

Super Admin mengisi nama universitas dan slug. Sistem memvalidasi slug (regex ^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$, bukan reserved subdomain, dan unik), membuat tenant dan subdomain, membuat basis data tenant dan menjalankan migrasi, membuat admin tenant beserta konfigurasi awal (fakultas, program studi, kurikulum, dan ambang alert M3 bawaan), lalu mengaktifkan modul M1–M7.

![Form pembuatan tenant: identitas & slug, admin awal, dan konfigurasi awal](screenshots/mt-05.png)
*MT-05 — Form pembuatan tenant: identitas & slug, admin awal, dan konfigurasi awal*

<a id="m1"></a>

## M1 — Sidang Sempro dan TA

Dokumen terpisah: [Markdown](per-modul/SIFAK_M1_Sidang_Sempro_dan_TA.md) · [PDF](per-modul/SIFAK_M1_Sidang_Sempro_dan_TA.pdf)

**Acuan:** Gambar 4.10 · **Aktor:** Mahasiswa, Kaprodi, Admin Fakultas, Dosen penguji

Pendaftaran divalidasi otomatis; sistem merekomendasikan penguji yang tersedia, rumpun ilmunya sejalan, dan belum 10 sidang; Kaprodi menyetujui; dosen dikonfirmasi kesediaannya; sistem memeriksa penetapan dan menyusun jadwal bebas bentrok; hasil sidang memicu berita acara PDF, pembaruan status studi, dan pengarsipan TA ke M7.

![Gambar 4.10 Flowchart sistem sidang Sempro dan TA (M1)](flowchart/M1.png)
*Gambar 4.10 Flowchart sistem sidang Sempro dan TA (M1)*

### Langkah alur

#### Langkah 1. Mahasiswa mengirim formulir pendaftaran sidang

Mahasiswa memilih jenis sidang (Sempro/TA), mengunggah berkas, lalu menekan Submit. Kartu pendaftaran menampilkan progres status dan alasan bila ditolak.

![Mahasiswa: kartu pendaftaran sidang dengan progres status](screenshots/m1-01.png)
*M1-01 — Mahasiswa: kartu pendaftaran sidang dengan progres status*

![Mahasiswa: unggah kelengkapan berkas sidang](screenshots/m1-02.png)
*M1-02 — Mahasiswa: unggah kelengkapan berkas sidang*

#### Langkah 2. Validasi aturan: SKS, IPK, prasyarat, kelengkapan berkas

Saat Submit, sistem memeriksa syarat tenant. Bila tidak terpenuhi, pendaftaran ditolak dan alasannya ditampilkan ke mahasiswa. Bila terpenuhi, pendaftaran disimpan dengan status "menunggu persetujuan rekomendasi penguji" dan sistem langsung menyusun rekomendasi penguji (tersedia, rumpun ilmu sejalan dari profiling M5, dan belum 10 sidang).

_Proses otomatis di sisi sistem (tanpa layar tersendiri)._

#### Langkah 3. Kaprodi menyetujui (approval) rekomendasi penguji

Kaprodi menerima notifikasi dan membuka daftar rekomendasi. Setiap dosen ditampilkan dengan rumpun ilmu, skor kecocokan, dan jumlah sidang yang sudah diuji (x/10). Kaprodi memilih dua penguji dari daftar tersebut.

![Kaprodi: persetujuan rekomendasi penguji](screenshots/m1-03.png)
*M1-03 — Kaprodi: persetujuan rekomendasi penguji*

#### Langkah 4. Admin Fakultas atau sistem menghubungi dosen (konfirmasi kesediaan)

Setelah disetujui, sistem mengirim notifikasi konfirmasi ke dosen. Admin Fakultas memantau status setiap penguji dan dapat mencatat jawaban dosen yang dihubungi secara langsung.

![Admin Fakultas: hubungi / catat kesediaan penguji](screenshots/m1-04.png)
*M1-04 — Admin Fakultas: hubungi / catat kesediaan penguji*

#### Langkah 5. Dosen bersedia?

Dosen menjawab Bersedia atau Tidak Bersedia (wajib menyertakan alasan) dari panelnya. Jika tidak bersedia, Admin Fakultas menindaklanjuti ke Kaprodi.

![Dosen: daftar permintaan konfirmasi kesediaan menguji](screenshots/m1-05.png)
*M1-05 — Dosen: daftar permintaan konfirmasi kesediaan menguji*

![Dosen: menyatakan tidak bersedia beserta alasan](screenshots/m1-06.png)
*M1-06 — Dosen: menyatakan tidak bersedia beserta alasan*

#### Langkah 6. Tidak bersedia → Kaprodi mengubah penguji berdasarkan rekomendasi

Kaprodi memilih pengganti hanya dari daftar rekomendasi (dosen yang menolak dikecualikan). Dosen pengganti otomatis dihubungi kembali. Jalur yang sama dipakai bila pemeriksaan sistem gagal (penguji = pembimbing, jadwal bentrok, atau sudah 10 sidang).

![Kaprodi: ubah penguji dengan validasi](screenshots/m1-07.png)
*M1-07 — Kaprodi: ubah penguji dengan validasi*

#### Langkah 7. Pemeriksaan penetapan dan alokasi jadwal bebas bentrok

Jika semua penguji bersedia, sistem memeriksa penguji ≠ pembimbing, jadwal tidak berbenturan, dan jumlah sidang < 10, lalu mengalokasikan tanggal, ruang, dan waktu tanpa bentrok. Event "jadwal ditetapkan" masuk antrean dan notifikasi dikirim ke mahasiswa, pembimbing, dan penguji.

![Admin Fakultas: kalender jadwal sidang](screenshots/m1-08.png)
*M1-08 — Admin Fakultas: kalender jadwal sidang*

#### Langkah 8. Penguji menginput hasil → berita acara PDF, status studi, arsip M7

Penguji menginput nilai dan keputusan (lulus/tidak lulus). Pekerjaan latar belakang membuat berita acara PDF, memperbarui status studi mahasiswa, dan—bila sidang TA lulus—menjadikan dokumen TA final lalu mengarsipkannya ke repositori M7.

![Dosen penguji: input nilai dan hasil sidang](screenshots/m1-09.png)
*M1-09 — Dosen penguji: input nilai dan hasil sidang*

![Berita acara sidang yang dibuat otomatis](screenshots/m1-10.png)
*M1-10 — Berita acara sidang yang dibuat otomatis*

<a id="m2"></a>

## M2 — Surat Menyurat

Dokumen terpisah: [Markdown](per-modul/SIFAK_M2_Surat_Menyurat.md) · [PDF](per-modul/SIFAK_M2_Surat_Menyurat.pdf)

**Acuan:** Gambar 4.11 · **Aktor:** Pemohon (mahasiswa/dosen), pejabat penyetuju (Kaprodi/Dekan), Admin Fakultas

Pemohon memilih jenis surat dari katalog; sistem mengisi template dengan data pemohon dan membentuk rute persetujuan berjenjang dari konfigurasi tenant. Surat yang tidak disetujui dikembalikan dengan catatan; surat yang disetujui mendapat nomor otomatis unik dan berurutan (dalam transaksi DB), dibuatkan PDF oleh job latar belakang, diarsipkan, dan pemohon diberi notifikasi.

![Gambar 4.11 Flowchart sistem surat menyurat (M2)](flowchart/M2.png)
*Gambar 4.11 Flowchart sistem surat menyurat (M2)*

### Langkah alur

#### Langkah 1. Pemohon memilih jenis surat dan mengisi pengajuan beserta lampiran

Katalog hanya menampilkan jenis surat aktif. Isian dan lampiran wajib mengikuti konfigurasi jenis surat. Saat diajukan, sistem mengisi template dengan data pemohon dan membentuk rute persetujuan.

![Mahasiswa: katalog dan pengajuan surat](screenshots/m2-01.png)
*M2-01 — Mahasiswa: katalog dan pengajuan surat*

#### Langkah 2. Pejabat memeriksa dan memutuskan

Penyetuju pada jenjang aktif menerima notifikasi. Daftar surat menampilkan status dan jenjang yang sedang menunggu.

![Kaprodi: daftar surat menunggu persetujuan](screenshots/m2-02.png)
*M2-02 — Kaprodi: daftar surat menunggu persetujuan*

#### Langkah 3. Tidak disetujui → status "dikembalikan" dengan catatan perbaikan

Catatan perbaikan wajib diisi dan dikirim ke pemohon. Pemohon memperbaiki lalu mengajukan ulang; rute persetujuan dibentuk ulang.

![Kaprodi: kembalikan surat dengan catatan perbaikan](screenshots/m2-03.png)
*M2-03 — Kaprodi: kembalikan surat dengan catatan perbaikan*

#### Langkah 4. Disetujui → nomor otomatis → PDF → arsip & notifikasi

Setelah jenjang terakhir menyetujui, nomor surat dibuat sesuai format tenant di dalam transaksi basis data (unik dan berurutan). Job latar belakang membuat PDF surat, mengarsipkannya, dan memberi tahu pemohon.

![Kaprodi: setujui surat](screenshots/m2-04.png)
*M2-04 — Kaprodi: setujui surat*

![Mahasiswa: surat selesai dengan nomor otomatis dan unduhan PDF](screenshots/m2-05.png)
*M2-05 — Mahasiswa: surat selesai dengan nomor otomatis dan unduhan PDF*

![Admin Fakultas: arsip surat dan jejak audit](screenshots/m2-06.png)
*M2-06 — Admin Fakultas: arsip surat dan jejak audit*

<a id="m3"></a>

## M3 — Monitoring dan Alert

Dokumen terpisah: [Markdown](per-modul/SIFAK_M3_Monitoring_dan_Alert.md) · [PDF](per-modul/SIFAK_M3_Monitoring_dan_Alert.pdf)

**Acuan:** Gambar 4.12 · **Aktor:** Mahasiswa, Dosen PA, Kaprodi

Setiap kali KHS atau data akademik tersimpan, rule engine membandingkan IPK, SKS lulus, dan status sempro dengan ambang tenant. Jika tidak ada pelanggaran hanya dasbor yang diperbarui; jika ada, alert dibuat sesuai tingkat risiko dan Dosen PA diberi notifikasi. Scheduler mengeskalasi alert yang tidak ditindaklanjuti ke Kaprodi (alert tinggi paling lambat 3 hari); alert baru dapat ditutup setelah tindak lanjut dicatat.

![Gambar 4.12 Flowchart sistem monitoring dan alert (M3)](flowchart/M3.png)
*Gambar 4.12 Flowchart sistem monitoring dan alert (M3)*

### Langkah alur

#### Langkah 1. Data KHS tersimpan → event evaluasi → rule engine

Contoh: unggahan KRS/KHS di M4 memicu evaluasi. Ambang bawaan: IPK < 2,5; SKS lulus < 50% kurikulum pada semester 6; SKS cukup tetapi belum mendaftar sempro. Mahasiswa melihat status studinya dan peringatan pada dasbor.

![Mahasiswa: dasbor studi dan alert](screenshots/m3-01.png)
*M3-01 — Mahasiswa: dasbor studi dan alert*

![Mahasiswa: daftar peringatan studi](screenshots/m3-02.png)
*M3-02 — Mahasiswa: daftar peringatan studi*

#### Langkah 2. Melanggar aturan → alert sesuai tingkat risiko, notifikasi ke Dosen PA

Kaprodi dan Dosen PA melihat daftar mahasiswa berisiko beserta indikator yang dilanggar.

![Kaprodi: daftar status studi / mahasiswa berisiko](screenshots/m3-03.png)
*M3-03 — Kaprodi: daftar status studi / mahasiswa berisiko*

#### Langkah 3. Ditindaklanjuti dalam batas waktu? Tidak → eskalasi otomatis ke Kaprodi

Scheduler memeriksa alert yang lewat batas (tinggi 3 hari, sedang 7 hari, rendah 14 hari) dan mengeskalasikannya ke Kaprodi.

![Kaprodi: eskalasi alert yang masuk](screenshots/m3-04.png)
*M3-04 — Kaprodi: eskalasi alert yang masuk*

#### Langkah 4. Tindak lanjut dicatat; alert ditutup

Tindak lanjut (catatan, jenis tindakan, rencana berikutnya) wajib dicatat sebelum alert dapat ditutup.

![Kaprodi/Dosen PA: catat tindak lanjut alert](screenshots/m3-05.png)
*M3-05 — Kaprodi/Dosen PA: catat tindak lanjut alert*

#### Langkah 5. Ambang dapat dikonfigurasi per tenant

Aturan dan ambang alert disimpan per tenant dan dapat diubah pimpinan tanpa mengubah kode.

![Aturan dan ambang alert tenant](screenshots/m3-06.png)
*M3-06 — Aturan dan ambang alert tenant*

<a id="m4"></a>

## M4 — Unggah KRS dan KHS dari SIAKAD

Dokumen terpisah: [Markdown](per-modul/SIFAK_M4_Unggah_KRS_dan_KHS_dari_SIAKAD.md) · [PDF](per-modul/SIFAK_M4_Unggah_KRS_dan_KHS_dari_SIAKAD.pdf)

**Acuan:** Gambar 4.13 · **Aktor:** Mahasiswa (pengunggah), Kaprodi/Dekan (pemantau)

Data KRS/KHS tidak dapat diimpor langsung dari SIAKAD, sehingga mahasiswa mengunduh berkas dari SIAKAD lalu mengunggahnya. Sistem memeriksa jenis dan ukuran berkas, mengekstraksi NIM, semester, mata kuliah, SKS, dan nilai, lalu memvalidasi kesesuaian dengan akun dan kurikulum tenant. Data valid disimpan dan memicu M3 dan M6.

![Gambar 4.13 Flowchart sistem unggah KRS dan KHS dari SIAKAD (M4)](flowchart/M4.png)
*Gambar 4.13 Flowchart sistem unggah KRS dan KHS dari SIAKAD (M4)*

### Langkah alur

#### Langkah 1. Mahasiswa mengunggah berkas KRS & KHS hasil unduhan SIAKAD

Berkas yang diterima: PDF teks SIAKAD, CSV, TXT, atau XLSX, maksimal 5 MB. Jenis dan ukuran berkas diperiksa sebelum ekstraksi.

![Mahasiswa: KRS/KHS per semester yang sudah tersimpan](screenshots/m4-01.png)
*M4-01 — Mahasiswa: KRS/KHS per semester yang sudah tersimpan*

![Mahasiswa: unggah berkas KRS & KHS dari SIAKAD](screenshots/m4-02.png)
*M4-02 — Mahasiswa: unggah berkas KRS & KHS dari SIAKAD*

#### Langkah 2. Ekstraksi dan validasi

NIM harus sesuai akun, setiap mata kuliah harus terdaftar pada kurikulum tenant dengan SKS yang sama, dan total SKS harus sesuai. Bila tidak, berkas ditolak beserta daftar alasannya sehingga mahasiswa dapat mengunggah ulang.

![Mahasiswa: hasil ekstraksi mata kuliah, SKS, dan nilai](screenshots/m4-03.png)
*M4-03 — Mahasiswa: hasil ekstraksi mata kuliah, SKS, dan nilai*

#### Langkah 3. Data disimpan → event "KRS dan KHS tersimpan" memicu M3 dan M6

IPK, SKS lulus, dan semester mahasiswa diperbarui. Pada data demo, unggahan semester 1–6 Rina (Kurikulum SI 2022) otomatis menghasilkan evaluasi M3 dan capaian IK/CPL M6 tanpa langkah manual.

_Proses otomatis di sisi sistem (tanpa layar tersendiri)._

<a id="m5"></a>

## M5 — Profiling Dosen dan Rekomendasi Pengajaran

Dokumen terpisah: [Markdown](per-modul/SIFAK_M5_Profiling_Dosen_dan_Rekomendasi_Pengajaran.md) · [PDF](per-modul/SIFAK_M5_Profiling_Dosen_dan_Rekomendasi_Pengajaran.pdf)

**Acuan:** Gambar 4.14 · **Aktor:** Admin Fakultas (impor publikasi), Dosen (profil sendiri), Kaprodi/Dekan (dasbor)

Publikasi dosen (Google Scholar, SINTA, Scopus) diimpor ke profil dosen. TF-IDF dan cosine similarity mencocokkan teks publikasi dengan daftar rumpun ilmu; rumpun ilmu dosen ditetapkan dan menjadi dasar rekomendasi pengampu (M5), penguji (M1), dan pembimbing (M7). Rekomendasi pengampu per mata kuliah hanya ditampilkan pada dasbor Kaprodi, tanpa pemilihan atau penetapan di dalam SIFAK.

![Gambar 4.14 Flowchart sistem rumpun ilmu dan rekomendasi dosen (M5)](flowchart/M5.png)
*Gambar 4.14 Flowchart sistem rumpun ilmu dan rekomendasi dosen (M5)*

### Langkah alur

#### Langkah 1. Data publikasi diimpor ke profil dosen

Data dosen pada demo berasal dari "Data Dosen Fasilkom 05 Juni 2026" (63 dosen, NIDN, jabatan, serdos) dan publikasi Google Scholar 2022–2024. Admin Fakultas dapat mengimpor publikasi tambahan dalam format CSV.

![Admin Fakultas: daftar publikasi dosen](screenshots/m5-01.png)
*M5-01 — Admin Fakultas: daftar publikasi dosen*

![Admin Fakultas: impor publikasi dosen (CSV)](screenshots/m5-02.png)
*M5-02 — Admin Fakultas: impor publikasi dosen (CSV)*

#### Langkah 2. TF-IDF + cosine similarity → rumpun ilmu dosen ditetapkan

Rumpun ilmu dosen ditetapkan bila skor kemiripan mencapai ambang dan disimpan pada profil dosen bersama skornya.

![Profil dosen dengan rumpun ilmu hasil profiling](screenshots/m5-03.png)
*M5-03 — Profil dosen dengan rumpun ilmu hasil profiling*

#### Langkah 3. Dasbor rumpun ilmu dan statistik dosen

Kaprodi melihat sebaran rumpun ilmu dan statistik dosen.

![Kaprodi: dasbor rumpun ilmu dan statistik dosen](screenshots/m5-04.png)
*M5-04 — Kaprodi: dasbor rumpun ilmu dan statistik dosen*

#### Langkah 4. Rekomendasi dosen pengajar per mata kuliah (hanya dilihat)

Rumpun ilmu dosen dicocokkan dengan rumpun mata kuliah dan ketersediaan dosen diperiksa. Daftar ditampilkan sebagai informasi; tidak ada tombol memilih atau menetapkan pengampu.

![Kaprodi: rekomendasi dosen pengajar per mata kuliah](screenshots/m5-05.png)
*M5-05 — Kaprodi: rekomendasi dosen pengajar per mata kuliah*

<a id="m6"></a>

## M6 — Profiling Mahasiswa dan Rekomendasi Profil Lulusan

Dokumen terpisah: [Markdown](per-modul/SIFAK_M6_Profiling_Mahasiswa_dan_Rekomendasi_Profil_Lulusan.md) · [PDF](per-modul/SIFAK_M6_Profiling_Mahasiswa_dan_Rekomendasi_Profil_Lulusan.pdf)

**Acuan:** Gambar 4.15 · **Aktor:** Mahasiswa, Kaprodi/Dekan

Penyimpanan KRS/KHS memicu profiling. Sistem memuat RPS mata kuliah pada KRS (CPMK, Sub-CPMK, IK, CPL), menghitung capaian IK dari nilai KHS melalui CPMK, capaian CPL dari IK penyusunnya, dan keahlian dari Sub-CPMK. Jika SKS ditempuh ≥ 50% kurikulum, mahasiswa menginput keahlian yang ingin dicapai dan sistem menampilkan tiga profil lulusan teratas beserta gap CPL. Mahasiswa menentukan pilihannya sendiri.

![Gambar 4.15 Flowchart sistem profiling mahasiswa dan rekomendasi (M6)](flowchart/M6.png)
*Gambar 4.15 Flowchart sistem profiling mahasiswa dan rekomendasi (M6)*

### Langkah alur

#### Langkah 1. Capaian IK dari nilai KHS (melalui CPMK)

Kurikulum 2022 memakai RPS dummy (draf), sedangkan Kurikulum OBE 2026 memakai 27 RPS asli dan 43 IK resmi SIAKAD.

![Mahasiswa: capaian indikator kinerja (IK)](screenshots/m6-01.png)
*M6-01 — Mahasiswa: capaian indikator kinerja (IK)*

#### Langkah 2. Capaian CPL dari IK penyusunnya

Setiap CPL dihitung dari IK yang menyusunnya.

![Mahasiswa: capaian CPL](screenshots/m6-02.png)
*M6-02 — Mahasiswa: capaian CPL*

#### Langkah 3. SKS ≥ 50% kurikulum? Ya → input keahlian yang ingin dicapai

Jika belum 50%, rekomendasi profil lulusan belum ditampilkan dan sistem menjelaskan alasannya.

![Mahasiswa: input keahlian target (syarat 50% SKS)](screenshots/m6-03.png)
*M6-03 — Mahasiswa: input keahlian target (syarat 50% SKS)*

#### Langkah 4. Tiga profil lulusan teratas beserta gap CPL

Profil lulusan ditampilkan sebagai arah karier; keputusan akhir tetap pada mahasiswa.

![Mahasiswa: tiga profil lulusan teratas](screenshots/m6-04.png)
*M6-04 — Mahasiswa: tiga profil lulusan teratas*

![Mahasiswa: rekomendasi arah karier dan gap CPL](screenshots/m6-05.png)
*M6-05 — Mahasiswa: rekomendasi arah karier dan gap CPL*

#### Langkah 5. Dasbor sebaran profil lulusan

Kaprodi dan Dekan memantau sebaran profil lulusan mahasiswa.

![Kaprodi: sebaran profil lulusan](screenshots/m6-06.png)
*M6-06 — Kaprodi: sebaran profil lulusan*

<a id="m7"></a>

## M7 — Dokumen TA dan Repositori

Dokumen terpisah: [Markdown](per-modul/SIFAK_M7_Dokumen_TA_dan_Repositori.md) · [PDF](per-modul/SIFAK_M7_Dokumen_TA_dan_Repositori.pdf)

**Acuan:** Gambar 4.16 · **Aktor:** Mahasiswa, Dosen pembimbing, Admin Fakultas

Rumpun ilmu judul TA ditentukan dengan TF-IDF dan cosine similarity, lalu dosen dengan rumpun sejalan dan tersedia direkomendasikan. Mahasiswa memilih pembimbing; dosen menyetujui (acc) sebelum konsultasi dibuka. Setiap perubahan bab disimpan sebagai versi baru dan dicatat pada log revisi; dosen memberi komentar dan nilai per bab. Setelah semua bab disetujui dan dokumen valid, job latar belakang mengompilasi PDF/DOCX; setelah lulus sidang dokumen menjadi final dan diarsipkan ke repositori.

![Gambar 4.16 Flowchart sistem dokumen TA dan repositori (M7)](flowchart/M7.png)
*Gambar 4.16 Flowchart sistem dokumen TA dan repositori (M7)*

### Langkah alur

#### Langkah 1. Mahasiswa memilih/menginput judul TA; rumpun ilmu judul ditentukan

Kartu TA menampilkan judul, rumpun ilmu hasil TF-IDF, dan status pembimbingan.

![Mahasiswa: judul TA dan status pembimbingan](screenshots/m7-01.png)
*M7-01 — Mahasiswa: judul TA dan status pembimbingan*

#### Langkah 2. Memilih dosen pembimbing dari daftar rekomendasi

Hanya dosen yang rumpun ilmunya sejalan dan tersedia yang dapat dipilih.

![Mahasiswa: pilih pembimbing dari rekomendasi](screenshots/m7-02.png)
*M7-02 — Mahasiswa: pilih pembimbing dari rekomendasi*

#### Langkah 3. Dosen menyetujui (acc) pembimbingan?

Jika ditolak, mahasiswa memilih ulang. Jika disetujui, konsultasi skripsi dibuka.

![Dosen: acc / tolak permohonan pembimbingan](screenshots/m7-03.png)
*M7-03 — Dosen: acc / tolak permohonan pembimbingan*

#### Langkah 4. Mahasiswa menginput daftar isi, daftar pustaka, dan bab 1–5

Editor memakai template bab tenant. Setiap simpan membuat versi baru (versi lama tidak ditimpa) dan tercatat di log revisi.

![Mahasiswa: daftar bab TA dan statusnya](screenshots/m7-04.png)
*M7-04 — Mahasiswa: daftar bab TA dan statusnya*

![Mahasiswa: editor bab berbasis template](screenshots/m7-05.png)
*M7-05 — Mahasiswa: editor bab berbasis template*

#### Langkah 5. Dosen memberi komentar dan menilai per bab

Bab yang belum disetujui dikembalikan untuk direvisi; bab yang disetujui diberi nilai.

![Dosen: setujui dan nilai bab](screenshots/m7-06.png)
*M7-06 — Dosen: setujui dan nilai bab*

![Dosen: log revisi dokumen TA](screenshots/m7-07.png)
*M7-07 — Dosen: log revisi dokumen TA*

#### Langkah 6. Validasi kelengkapan → kompilasi PDF/DOCX → siap sidang (M1)

Sistem memeriksa kelengkapan bab dan format daftar pustaka; bila valid, job latar belakang mengompilasi dokumen utuh sesuai template tenant sehingga siap didaftarkan sidang.

![Admin Fakultas: progres dokumen TA](screenshots/m7-08.png)
*M7-08 — Admin Fakultas: progres dokumen TA*

#### Langkah 7. Setelah lulus sidang: dokumen final dan diarsipkan ke repositori

Repositori dapat dicari dan diakses sesuai hak akses.

![Repositori TA dan pencarian](screenshots/m7-09.png)
*M7-09 — Repositori TA dan pencarian*

## Tampilan mobile

<img src="screenshots/x-01.png" alt="Tampilan mobile dasbor mahasiswa" width="300">

*Tampilan mobile dasbor mahasiswa*

<a id="akun-demo"></a>

## Akun demo

Semua akun memakai kata sandi `password`.

| Peran | Email | Panel |
|---|---|---|
| Super Admin | `admin@admin.com` | Panel pusat |
| Admin Fakultas | `admin.fasilkom@sifak.local` | Panel Admin |
| Kaprodi | `kaprodi.fasilkom@sifak.local` | Panel Pimpinan |
| Dosen (PA, pembimbing, penguji) | `dosen.fasilkom@sifak.local` | Panel Dosen |
| Mahasiswa | `mahasiswa.fasilkom@sifak.local` | Panel Mahasiswa |
| Mahasiswa demo (Rina, prodi SI) | `mahasiswa.demo@sifak.local` | Panel Mahasiswa |
| Mahasiswa demo (Budi) | `mahasiswa.demo2@sifak.local` | Panel Mahasiswa |

<a id="membuat-ulang-dokumen-ini"></a>

## Membuat ulang dokumen ini

Isi teks dan daftar screenshot ada di satu sumber: `scripts/dokumentasi/content.cjs`.

```bash
# 1. Siapkan state demo per fase lalu ambil screenshot
docker compose cp scripts/dokumentasi/stage.php php:/tmp/stage.php
for ph in base m1-confirm m1-change m7-consult; do
  docker compose exec -T -e STAGE=$ph php php artisan tinker --execute "require '/tmp/stage.php';"
  node scripts/dokumentasi/shots.cjs $ph
done

# 2. Susun README.md dan PDF
node scripts/dokumentasi/build.cjs
```

Flowchart di folder `flowchart/` diekstrak langsung dari PDF proposal (`pdfimages`), bukan digambar ulang.
