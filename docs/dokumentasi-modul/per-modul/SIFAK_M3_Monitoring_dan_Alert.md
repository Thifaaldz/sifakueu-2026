# Dokumentasi Alur M3 — Monitoring dan Alert

Penjabaran langkah demi langkah alur M3 sesuai Gambar 4.12 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_M3_Monitoring_dan_Alert.pdf](SIFAK_M3_Monitoring_dan_Alert.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Data KHS tersimpan → event evaluasi → rule engine](#langkah-1) | [M3-01](#m3-01), [M3-02](#m3-02) |
| 2 | [Melanggar aturan → alert sesuai tingkat risiko, notifikasi ke Dosen PA](#langkah-2) | [M3-03](#m3-03) |
| 3 | [Ditindaklanjuti dalam batas waktu? Tidak → eskalasi otomatis ke Kaprodi](#langkah-3) | [M3-04](#m3-04) |
| 4 | [Tindak lanjut dicatat; alert ditutup](#langkah-4) | [M3-05](#m3-05) |
| 5 | [Ambang dapat dikonfigurasi per tenant](#langkah-5) | [M3-06](#m3-06) |

> **Aktor:** Mahasiswa, Dosen PA, Kaprodi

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

## M3 — Monitoring dan Alert

> **Acuan:** Gambar 4.12 · **Aktor:** Mahasiswa, Dosen PA, Kaprodi

Setiap kali KHS atau data akademik tersimpan, rule engine membandingkan IPK, SKS lulus, dan status sempro dengan ambang tenant. Jika tidak ada pelanggaran hanya dasbor yang diperbarui; jika ada, alert dibuat sesuai tingkat risiko dan Dosen PA diberi notifikasi. Scheduler mengeskalasi alert yang tidak ditindaklanjuti ke Kaprodi (alert tinggi paling lambat 3 hari); alert baru dapat ditutup setelah tindak lanjut dicatat.

![Gambar 4.12 Flowchart sistem monitoring dan alert (M3)](../flowchart/M3.png)

*Gambar 4.12 Flowchart sistem monitoring dan alert (M3)*

---

<a id="langkah-1"></a>

### Langkah 1. Data KHS tersimpan → event evaluasi → rule engine

Contoh: unggahan KRS/KHS di M4 memicu evaluasi. Ambang bawaan: IPK < 2,5; SKS lulus < 50% kurikulum pada semester 6; SKS cukup tetapi belum mendaftar sempro. Mahasiswa melihat status studinya dan peringatan pada dasbor.

<a id="m3-01"></a>

![Mahasiswa: dasbor studi dan alert](../screenshots/m3-01.png)

*M3-01 — Mahasiswa: dasbor studi dan alert*

<a id="m3-02"></a>

![Mahasiswa: daftar peringatan studi](../screenshots/m3-02.png)

*M3-02 — Mahasiswa: daftar peringatan studi*

---

<a id="langkah-2"></a>

### Langkah 2. Melanggar aturan → alert sesuai tingkat risiko, notifikasi ke Dosen PA

Kaprodi dan Dosen PA melihat daftar mahasiswa berisiko beserta indikator yang dilanggar.

<a id="m3-03"></a>

![Kaprodi: daftar status studi / mahasiswa berisiko](../screenshots/m3-03.png)

*M3-03 — Kaprodi: daftar status studi / mahasiswa berisiko*

---

<a id="langkah-3"></a>

### Langkah 3. Ditindaklanjuti dalam batas waktu? Tidak → eskalasi otomatis ke Kaprodi

Scheduler memeriksa alert yang lewat batas (tinggi 3 hari, sedang 7 hari, rendah 14 hari) dan mengeskalasikannya ke Kaprodi.

<a id="m3-04"></a>

![Kaprodi: eskalasi alert yang masuk](../screenshots/m3-04.png)

*M3-04 — Kaprodi: eskalasi alert yang masuk*

---

<a id="langkah-4"></a>

### Langkah 4. Tindak lanjut dicatat; alert ditutup

Tindak lanjut (catatan, jenis tindakan, rencana berikutnya) wajib dicatat sebelum alert dapat ditutup.

<a id="m3-05"></a>

![Kaprodi/Dosen PA: catat tindak lanjut alert](../screenshots/m3-05.png)

*M3-05 — Kaprodi/Dosen PA: catat tindak lanjut alert*

---

<a id="langkah-5"></a>

### Langkah 5. Ambang dapat dikonfigurasi per tenant

Aturan dan ambang alert disimpan per tenant dan dapat diubah pimpinan tanpa mengubah kode.

<a id="m3-06"></a>

![Aturan dan ambang alert tenant](../screenshots/m3-06.png)

*M3-06 — Aturan dan ambang alert tenant*
