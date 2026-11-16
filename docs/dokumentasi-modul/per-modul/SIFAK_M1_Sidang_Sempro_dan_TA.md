# Dokumentasi Alur M1 — Sidang Sempro dan TA

Penjabaran langkah demi langkah alur M1 sesuai Gambar 4.10 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_M1_Sidang_Sempro_dan_TA.pdf](SIFAK_M1_Sidang_Sempro_dan_TA.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Mahasiswa mengirim formulir pendaftaran sidang](#langkah-1) | [M1-01](#m1-01), [M1-02](#m1-02) |
| 2 | [Validasi aturan: SKS, IPK, prasyarat, kelengkapan berkas](#langkah-2) | _proses sistem_ |
| 3 | [Kaprodi menyetujui (approval) rekomendasi penguji](#langkah-3) | [M1-03](#m1-03) |
| 4 | [Admin Fakultas atau sistem menghubungi dosen (konfirmasi kesediaan)](#langkah-4) | [M1-04](#m1-04) |
| 5 | [Dosen bersedia?](#langkah-5) | [M1-05](#m1-05), [M1-06](#m1-06) |
| 6 | [Tidak bersedia → Kaprodi mengubah penguji berdasarkan rekomendasi](#langkah-6) | [M1-07](#m1-07) |
| 7 | [Pemeriksaan penetapan dan alokasi jadwal bebas bentrok](#langkah-7) | [M1-08](#m1-08) |
| 8 | [Penguji menginput hasil → berita acara PDF, status studi, arsip M7](#langkah-8) | [M1-09](#m1-09), [M1-10](#m1-10) |

> **Aktor:** Mahasiswa, Kaprodi, Admin Fakultas, Dosen penguji

### Akun demo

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

---

## M1 — Sidang Sempro dan TA

> **Acuan:** Gambar 4.10 · **Aktor:** Mahasiswa, Kaprodi, Admin Fakultas, Dosen penguji

Pendaftaran divalidasi otomatis; sistem merekomendasikan penguji yang tersedia, rumpun ilmunya sejalan, dan belum 10 sidang; Kaprodi menyetujui; dosen dikonfirmasi kesediaannya; sistem memeriksa penetapan dan menyusun jadwal bebas bentrok; hasil sidang memicu berita acara PDF, pembaruan status studi, dan pengarsipan TA ke M7.

![Gambar 4.10 Flowchart sistem sidang Sempro dan TA (M1)](../flowchart/M1.png)

*Gambar 4.10 Flowchart sistem sidang Sempro dan TA (M1)*

---

<a id="langkah-1"></a>

### Langkah 1. Mahasiswa mengirim formulir pendaftaran sidang

Mahasiswa memilih jenis sidang (Sempro/TA), mengunggah berkas, lalu menekan Submit. Kartu pendaftaran menampilkan progres status dan alasan bila ditolak.

<a id="m1-01"></a>

![Mahasiswa: kartu pendaftaran sidang dengan progres status](../screenshots/m1-01.png)

*M1-01 — Mahasiswa: kartu pendaftaran sidang dengan progres status*

<a id="m1-02"></a>

![Mahasiswa: unggah kelengkapan berkas sidang](../screenshots/m1-02.png)

*M1-02 — Mahasiswa: unggah kelengkapan berkas sidang*

---

<a id="langkah-2"></a>

### Langkah 2. Validasi aturan: SKS, IPK, prasyarat, kelengkapan berkas

Saat Submit, sistem memeriksa syarat tenant. Bila tidak terpenuhi, pendaftaran ditolak dan alasannya ditampilkan ke mahasiswa. Bila terpenuhi, pendaftaran disimpan dengan status "menunggu persetujuan rekomendasi penguji" dan sistem langsung menyusun rekomendasi penguji (tersedia, rumpun ilmu sejalan dari profiling M5, dan belum 10 sidang).

_Proses otomatis di sisi sistem (tanpa layar tersendiri)._

---

<a id="langkah-3"></a>

### Langkah 3. Kaprodi menyetujui (approval) rekomendasi penguji

Kaprodi menerima notifikasi dan membuka daftar rekomendasi. Setiap dosen ditampilkan dengan rumpun ilmu, skor kecocokan, dan jumlah sidang yang sudah diuji (x/10). Kaprodi memilih dua penguji dari daftar tersebut.

<a id="m1-03"></a>

![Kaprodi: persetujuan rekomendasi penguji](../screenshots/m1-03.png)

*M1-03 — Kaprodi: persetujuan rekomendasi penguji*

---

<a id="langkah-4"></a>

### Langkah 4. Admin Fakultas atau sistem menghubungi dosen (konfirmasi kesediaan)

Setelah disetujui, sistem mengirim notifikasi konfirmasi ke dosen. Admin Fakultas memantau status setiap penguji dan dapat mencatat jawaban dosen yang dihubungi secara langsung.

<a id="m1-04"></a>

![Admin Fakultas: hubungi / catat kesediaan penguji](../screenshots/m1-04.png)

*M1-04 — Admin Fakultas: hubungi / catat kesediaan penguji*

---

<a id="langkah-5"></a>

### Langkah 5. Dosen bersedia?

Dosen menjawab Bersedia atau Tidak Bersedia (wajib menyertakan alasan) dari panelnya. Jika tidak bersedia, Admin Fakultas menindaklanjuti ke Kaprodi.

<a id="m1-05"></a>

![Dosen: daftar permintaan konfirmasi kesediaan menguji](../screenshots/m1-05.png)

*M1-05 — Dosen: daftar permintaan konfirmasi kesediaan menguji*

<a id="m1-06"></a>

![Dosen: menyatakan tidak bersedia beserta alasan](../screenshots/m1-06.png)

*M1-06 — Dosen: menyatakan tidak bersedia beserta alasan*

---

<a id="langkah-6"></a>

### Langkah 6. Tidak bersedia → Kaprodi mengubah penguji berdasarkan rekomendasi

Kaprodi memilih pengganti hanya dari daftar rekomendasi (dosen yang menolak dikecualikan). Dosen pengganti otomatis dihubungi kembali. Jalur yang sama dipakai bila pemeriksaan sistem gagal (penguji = pembimbing, jadwal bentrok, atau sudah 10 sidang).

<a id="m1-07"></a>

![Kaprodi: ubah penguji dengan validasi](../screenshots/m1-07.png)

*M1-07 — Kaprodi: ubah penguji dengan validasi*

---

<a id="langkah-7"></a>

### Langkah 7. Pemeriksaan penetapan dan alokasi jadwal bebas bentrok

Jika semua penguji bersedia, sistem memeriksa penguji ≠ pembimbing, jadwal tidak berbenturan, dan jumlah sidang < 10, lalu mengalokasikan tanggal, ruang, dan waktu tanpa bentrok. Event "jadwal ditetapkan" masuk antrean dan notifikasi dikirim ke mahasiswa, pembimbing, dan penguji.

<a id="m1-08"></a>

![Admin Fakultas: kalender jadwal sidang](../screenshots/m1-08.png)

*M1-08 — Admin Fakultas: kalender jadwal sidang*

---

<a id="langkah-8"></a>

### Langkah 8. Penguji menginput hasil → berita acara PDF, status studi, arsip M7

Penguji menginput nilai dan keputusan (lulus/tidak lulus). Pekerjaan latar belakang membuat berita acara PDF, memperbarui status studi mahasiswa, dan—bila sidang TA lulus—menjadikan dokumen TA final lalu mengarsipkannya ke repositori M7.

<a id="m1-09"></a>

![Dosen penguji: input nilai dan hasil sidang](../screenshots/m1-09.png)

*M1-09 — Dosen penguji: input nilai dan hasil sidang*

<a id="m1-10"></a>

![Berita acara sidang yang dibuat otomatis](../screenshots/m1-10.png)

*M1-10 — Berita acara sidang yang dibuat otomatis*
