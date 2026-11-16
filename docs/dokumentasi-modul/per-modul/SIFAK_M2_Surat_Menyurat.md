# Dokumentasi Alur M2 — Surat Menyurat

Penjabaran langkah demi langkah alur M2 sesuai Gambar 4.11 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_M2_Surat_Menyurat.pdf](SIFAK_M2_Surat_Menyurat.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Pemohon memilih jenis surat dan mengisi pengajuan beserta lampiran](#langkah-1) | [M2-01](#m2-01) |
| 2 | [Pejabat memeriksa dan memutuskan](#langkah-2) | [M2-02](#m2-02) |
| 3 | [Tidak disetujui → status "dikembalikan" dengan catatan perbaikan](#langkah-3) | [M2-03](#m2-03) |
| 4 | [Disetujui → nomor otomatis → PDF → arsip & notifikasi](#langkah-4) | [M2-04](#m2-04), [M2-05](#m2-05), [M2-06](#m2-06) |

> **Aktor:** Pemohon (mahasiswa/dosen), pejabat penyetuju (Kaprodi/Dekan), Admin Fakultas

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

## M2 — Surat Menyurat

> **Acuan:** Gambar 4.11 · **Aktor:** Pemohon (mahasiswa/dosen), pejabat penyetuju (Kaprodi/Dekan), Admin Fakultas

Pemohon memilih jenis surat dari katalog; sistem mengisi template dengan data pemohon dan membentuk rute persetujuan berjenjang dari konfigurasi tenant. Surat yang tidak disetujui dikembalikan dengan catatan; surat yang disetujui mendapat nomor otomatis unik dan berurutan (dalam transaksi DB), dibuatkan PDF oleh job latar belakang, diarsipkan, dan pemohon diberi notifikasi.

![Gambar 4.11 Flowchart sistem surat menyurat (M2)](../flowchart/M2.png)

*Gambar 4.11 Flowchart sistem surat menyurat (M2)*

---

<a id="langkah-1"></a>

### Langkah 1. Pemohon memilih jenis surat dan mengisi pengajuan beserta lampiran

Katalog hanya menampilkan jenis surat aktif. Isian dan lampiran wajib mengikuti konfigurasi jenis surat. Saat diajukan, sistem mengisi template dengan data pemohon dan membentuk rute persetujuan.

<a id="m2-01"></a>

![Mahasiswa: katalog dan pengajuan surat](../screenshots/m2-01.png)

*M2-01 — Mahasiswa: katalog dan pengajuan surat*

---

<a id="langkah-2"></a>

### Langkah 2. Pejabat memeriksa dan memutuskan

Penyetuju pada jenjang aktif menerima notifikasi. Daftar surat menampilkan status dan jenjang yang sedang menunggu.

<a id="m2-02"></a>

![Kaprodi: daftar surat menunggu persetujuan](../screenshots/m2-02.png)

*M2-02 — Kaprodi: daftar surat menunggu persetujuan*

---

<a id="langkah-3"></a>

### Langkah 3. Tidak disetujui → status "dikembalikan" dengan catatan perbaikan

Catatan perbaikan wajib diisi dan dikirim ke pemohon. Pemohon memperbaiki lalu mengajukan ulang; rute persetujuan dibentuk ulang.

<a id="m2-03"></a>

![Kaprodi: kembalikan surat dengan catatan perbaikan](../screenshots/m2-03.png)

*M2-03 — Kaprodi: kembalikan surat dengan catatan perbaikan*

---

<a id="langkah-4"></a>

### Langkah 4. Disetujui → nomor otomatis → PDF → arsip & notifikasi

Setelah jenjang terakhir menyetujui, nomor surat dibuat sesuai format tenant di dalam transaksi basis data (unik dan berurutan). Job latar belakang membuat PDF surat, mengarsipkannya, dan memberi tahu pemohon.

<a id="m2-04"></a>

![Kaprodi: setujui surat](../screenshots/m2-04.png)

*M2-04 — Kaprodi: setujui surat*

<a id="m2-05"></a>

![Mahasiswa: surat selesai dengan nomor otomatis dan unduhan PDF](../screenshots/m2-05.png)

*M2-05 — Mahasiswa: surat selesai dengan nomor otomatis dan unduhan PDF*

<a id="m2-06"></a>

![Admin Fakultas: arsip surat dan jejak audit](../screenshots/m2-06.png)

*M2-06 — Admin Fakultas: arsip surat dan jejak audit*
