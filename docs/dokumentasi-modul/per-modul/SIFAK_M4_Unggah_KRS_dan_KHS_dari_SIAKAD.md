# Dokumentasi Alur M4 — Unggah KRS dan KHS dari SIAKAD

Penjabaran langkah demi langkah alur M4 sesuai Gambar 4.13 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_M4_Unggah_KRS_dan_KHS_dari_SIAKAD.pdf](SIFAK_M4_Unggah_KRS_dan_KHS_dari_SIAKAD.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Mahasiswa mengunggah berkas KRS & KHS hasil unduhan SIAKAD](#langkah-1) | [M4-01](#m4-01), [M4-02](#m4-02) |
| 2 | [Ekstraksi dan validasi](#langkah-2) | [M4-03](#m4-03) |
| 3 | [Data disimpan → event "KRS dan KHS tersimpan" memicu M3 dan M6](#langkah-3) | _proses sistem_ |

> **Aktor:** Mahasiswa (pengunggah), Kaprodi/Dekan (pemantau)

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

## M4 — Unggah KRS dan KHS dari SIAKAD

> **Acuan:** Gambar 4.13 · **Aktor:** Mahasiswa (pengunggah), Kaprodi/Dekan (pemantau)

Data KRS/KHS tidak dapat diimpor langsung dari SIAKAD, sehingga mahasiswa mengunduh berkas dari SIAKAD lalu mengunggahnya. Sistem memeriksa jenis dan ukuran berkas, mengekstraksi NIM, semester, mata kuliah, SKS, dan nilai, lalu memvalidasi kesesuaian dengan akun dan kurikulum tenant. Data valid disimpan dan memicu M3 dan M6.

![Gambar 4.13 Flowchart sistem unggah KRS dan KHS dari SIAKAD (M4)](../flowchart/M4.png)

*Gambar 4.13 Flowchart sistem unggah KRS dan KHS dari SIAKAD (M4)*

---

<a id="langkah-1"></a>

### Langkah 1. Mahasiswa mengunggah berkas KRS & KHS hasil unduhan SIAKAD

Berkas yang diterima: PDF teks SIAKAD, CSV, TXT, atau XLSX, maksimal 5 MB. Jenis dan ukuran berkas diperiksa sebelum ekstraksi.

<a id="m4-01"></a>

![Mahasiswa: KRS/KHS per semester yang sudah tersimpan](../screenshots/m4-01.png)

*M4-01 — Mahasiswa: KRS/KHS per semester yang sudah tersimpan*

<a id="m4-02"></a>

![Mahasiswa: unggah berkas KRS & KHS dari SIAKAD](../screenshots/m4-02.png)

*M4-02 — Mahasiswa: unggah berkas KRS & KHS dari SIAKAD*

---

<a id="langkah-2"></a>

### Langkah 2. Ekstraksi dan validasi

NIM harus sesuai akun, setiap mata kuliah harus terdaftar pada kurikulum tenant dengan SKS yang sama, dan total SKS harus sesuai. Bila tidak, berkas ditolak beserta daftar alasannya sehingga mahasiswa dapat mengunggah ulang.

<a id="m4-03"></a>

![Mahasiswa: hasil ekstraksi mata kuliah, SKS, dan nilai](../screenshots/m4-03.png)

*M4-03 — Mahasiswa: hasil ekstraksi mata kuliah, SKS, dan nilai*

---

<a id="langkah-3"></a>

### Langkah 3. Data disimpan → event "KRS dan KHS tersimpan" memicu M3 dan M6

IPK, SKS lulus, dan semester mahasiswa diperbarui. Pada data demo, unggahan semester 1–6 Rina (Kurikulum SI 2022) otomatis menghasilkan evaluasi M3 dan capaian IK/CPL M6 tanpa langkah manual.

_Proses otomatis di sisi sistem (tanpa layar tersendiri)._
