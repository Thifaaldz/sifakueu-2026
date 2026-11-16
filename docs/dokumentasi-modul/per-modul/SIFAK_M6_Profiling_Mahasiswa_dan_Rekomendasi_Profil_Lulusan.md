# Dokumentasi Alur M6 — Profiling Mahasiswa dan Rekomendasi Profil Lulusan

Penjabaran langkah demi langkah alur M6 sesuai Gambar 4.15 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_M6_Profiling_Mahasiswa_dan_Rekomendasi_Profil_Lulusan.pdf](SIFAK_M6_Profiling_Mahasiswa_dan_Rekomendasi_Profil_Lulusan.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Capaian IK dari nilai KHS (melalui CPMK)](#langkah-1) | [M6-01](#m6-01) |
| 2 | [Capaian CPL dari IK penyusunnya](#langkah-2) | [M6-02](#m6-02) |
| 3 | [SKS ≥ 50% kurikulum? Ya → input keahlian yang ingin dicapai](#langkah-3) | [M6-03](#m6-03) |
| 4 | [Tiga profil lulusan teratas beserta gap CPL](#langkah-4) | [M6-04](#m6-04), [M6-05](#m6-05) |
| 5 | [Dasbor sebaran profil lulusan](#langkah-5) | [M6-06](#m6-06) |

> **Aktor:** Mahasiswa, Kaprodi/Dekan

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

## M6 — Profiling Mahasiswa dan Rekomendasi Profil Lulusan

> **Acuan:** Gambar 4.15 · **Aktor:** Mahasiswa, Kaprodi/Dekan

Penyimpanan KRS/KHS memicu profiling. Sistem memuat RPS mata kuliah pada KRS (CPMK, Sub-CPMK, IK, CPL), menghitung capaian IK dari nilai KHS melalui CPMK, capaian CPL dari IK penyusunnya, dan keahlian dari Sub-CPMK. Jika SKS ditempuh ≥ 50% kurikulum, mahasiswa menginput keahlian yang ingin dicapai dan sistem menampilkan tiga profil lulusan teratas beserta gap CPL. Mahasiswa menentukan pilihannya sendiri.

![Gambar 4.15 Flowchart sistem profiling mahasiswa dan rekomendasi (M6)](../flowchart/M6.png)

*Gambar 4.15 Flowchart sistem profiling mahasiswa dan rekomendasi (M6)*

---

<a id="langkah-1"></a>

### Langkah 1. Capaian IK dari nilai KHS (melalui CPMK)

Kurikulum 2022 memakai RPS dummy (draf), sedangkan Kurikulum OBE 2026 memakai 27 RPS asli dan 43 IK resmi SIAKAD.

<a id="m6-01"></a>

![Mahasiswa: capaian indikator kinerja (IK)](../screenshots/m6-01.png)

*M6-01 — Mahasiswa: capaian indikator kinerja (IK)*

---

<a id="langkah-2"></a>

### Langkah 2. Capaian CPL dari IK penyusunnya

Setiap CPL dihitung dari IK yang menyusunnya.

<a id="m6-02"></a>

![Mahasiswa: capaian CPL](../screenshots/m6-02.png)

*M6-02 — Mahasiswa: capaian CPL*

---

<a id="langkah-3"></a>

### Langkah 3. SKS ≥ 50% kurikulum? Ya → input keahlian yang ingin dicapai

Jika belum 50%, rekomendasi profil lulusan belum ditampilkan dan sistem menjelaskan alasannya.

<a id="m6-03"></a>

![Mahasiswa: input keahlian target (syarat 50% SKS)](../screenshots/m6-03.png)

*M6-03 — Mahasiswa: input keahlian target (syarat 50% SKS)*

---

<a id="langkah-4"></a>

### Langkah 4. Tiga profil lulusan teratas beserta gap CPL

Profil lulusan ditampilkan sebagai arah karier; keputusan akhir tetap pada mahasiswa.

<a id="m6-04"></a>

![Mahasiswa: tiga profil lulusan teratas](../screenshots/m6-04.png)

*M6-04 — Mahasiswa: tiga profil lulusan teratas*

<a id="m6-05"></a>

![Mahasiswa: rekomendasi arah karier dan gap CPL](../screenshots/m6-05.png)

*M6-05 — Mahasiswa: rekomendasi arah karier dan gap CPL*

---

<a id="langkah-5"></a>

### Langkah 5. Dasbor sebaran profil lulusan

Kaprodi dan Dekan memantau sebaran profil lulusan mahasiswa.

<a id="m6-06"></a>

![Kaprodi: sebaran profil lulusan](../screenshots/m6-06.png)

*M6-06 — Kaprodi: sebaran profil lulusan*
