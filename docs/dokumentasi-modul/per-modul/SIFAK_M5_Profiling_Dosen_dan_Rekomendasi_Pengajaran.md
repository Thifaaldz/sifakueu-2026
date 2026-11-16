# Dokumentasi Alur M5 — Profiling Dosen dan Rekomendasi Pengajaran

Penjabaran langkah demi langkah alur M5 sesuai Gambar 4.14 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_M5_Profiling_Dosen_dan_Rekomendasi_Pengajaran.pdf](SIFAK_M5_Profiling_Dosen_dan_Rekomendasi_Pengajaran.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Data publikasi diimpor ke profil dosen](#langkah-1) | [M5-01](#m5-01), [M5-02](#m5-02) |
| 2 | [TF-IDF + cosine similarity → rumpun ilmu dosen ditetapkan](#langkah-2) | [M5-03](#m5-03) |
| 3 | [Dasbor rumpun ilmu dan statistik dosen](#langkah-3) | [M5-04](#m5-04) |
| 4 | [Rekomendasi dosen pengajar per mata kuliah (hanya dilihat)](#langkah-4) | [M5-05](#m5-05) |

> **Aktor:** Admin Fakultas (impor publikasi), Dosen (profil sendiri), Kaprodi/Dekan (dasbor)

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

## M5 — Profiling Dosen dan Rekomendasi Pengajaran

> **Acuan:** Gambar 4.14 · **Aktor:** Admin Fakultas (impor publikasi), Dosen (profil sendiri), Kaprodi/Dekan (dasbor)

Publikasi dosen (Google Scholar, SINTA, Scopus) diimpor ke profil dosen. TF-IDF dan cosine similarity mencocokkan teks publikasi dengan daftar rumpun ilmu; rumpun ilmu dosen ditetapkan dan menjadi dasar rekomendasi pengampu (M5), penguji (M1), dan pembimbing (M7). Rekomendasi pengampu per mata kuliah hanya ditampilkan pada dasbor Kaprodi, tanpa pemilihan atau penetapan di dalam SIFAK.

![Gambar 4.14 Flowchart sistem rumpun ilmu dan rekomendasi dosen (M5)](../flowchart/M5.png)

*Gambar 4.14 Flowchart sistem rumpun ilmu dan rekomendasi dosen (M5)*

---

<a id="langkah-1"></a>

### Langkah 1. Data publikasi diimpor ke profil dosen

Data dosen pada demo berasal dari "Data Dosen Fasilkom 05 Juni 2026" (63 dosen, NIDN, jabatan, serdos) dan publikasi Google Scholar 2022–2024. Admin Fakultas dapat mengimpor publikasi tambahan dalam format CSV.

<a id="m5-01"></a>

![Admin Fakultas: daftar publikasi dosen](../screenshots/m5-01.png)

*M5-01 — Admin Fakultas: daftar publikasi dosen*

<a id="m5-02"></a>

![Admin Fakultas: impor publikasi dosen (CSV)](../screenshots/m5-02.png)

*M5-02 — Admin Fakultas: impor publikasi dosen (CSV)*

---

<a id="langkah-2"></a>

### Langkah 2. TF-IDF + cosine similarity → rumpun ilmu dosen ditetapkan

Rumpun ilmu dosen ditetapkan bila skor kemiripan mencapai ambang dan disimpan pada profil dosen bersama skornya.

<a id="m5-03"></a>

![Profil dosen dengan rumpun ilmu hasil profiling](../screenshots/m5-03.png)

*M5-03 — Profil dosen dengan rumpun ilmu hasil profiling*

---

<a id="langkah-3"></a>

### Langkah 3. Dasbor rumpun ilmu dan statistik dosen

Kaprodi melihat sebaran rumpun ilmu dan statistik dosen.

<a id="m5-04"></a>

![Kaprodi: dasbor rumpun ilmu dan statistik dosen](../screenshots/m5-04.png)

*M5-04 — Kaprodi: dasbor rumpun ilmu dan statistik dosen*

---

<a id="langkah-4"></a>

### Langkah 4. Rekomendasi dosen pengajar per mata kuliah (hanya dilihat)

Rumpun ilmu dosen dicocokkan dengan rumpun mata kuliah dan ketersediaan dosen diperiksa. Daftar ditampilkan sebagai informasi; tidak ada tombol memilih atau menetapkan pengampu.

<a id="m5-05"></a>

![Kaprodi: rekomendasi dosen pengajar per mata kuliah](../screenshots/m5-05.png)

*M5-05 — Kaprodi: rekomendasi dosen pengajar per mata kuliah*
