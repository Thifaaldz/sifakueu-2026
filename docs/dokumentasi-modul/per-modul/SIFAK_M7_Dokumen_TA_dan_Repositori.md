# Dokumentasi Alur M7 — Dokumen TA dan Repositori

Penjabaran langkah demi langkah alur M7 sesuai Gambar 4.16 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_M7_Dokumen_TA_dan_Repositori.pdf](SIFAK_M7_Dokumen_TA_dan_Repositori.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Mahasiswa memilih/menginput judul TA; rumpun ilmu judul ditentukan](#langkah-1) | [M7-01](#m7-01) |
| 2 | [Memilih dosen pembimbing dari daftar rekomendasi](#langkah-2) | [M7-02](#m7-02) |
| 3 | [Dosen menyetujui (acc) pembimbingan?](#langkah-3) | [M7-03](#m7-03) |
| 4 | [Mahasiswa menginput daftar isi, daftar pustaka, dan bab 1–5](#langkah-4) | [M7-04](#m7-04), [M7-05](#m7-05) |
| 5 | [Dosen memberi komentar dan menilai per bab](#langkah-5) | [M7-06](#m7-06), [M7-07](#m7-07) |
| 6 | [Validasi kelengkapan → kompilasi PDF/DOCX → siap sidang (M1)](#langkah-6) | [M7-08](#m7-08) |
| 7 | [Setelah lulus sidang: dokumen final dan diarsipkan ke repositori](#langkah-7) | [M7-09](#m7-09) |

> **Aktor:** Mahasiswa, Dosen pembimbing, Admin Fakultas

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

## M7 — Dokumen TA dan Repositori

> **Acuan:** Gambar 4.16 · **Aktor:** Mahasiswa, Dosen pembimbing, Admin Fakultas

Rumpun ilmu judul TA ditentukan dengan TF-IDF dan cosine similarity, lalu dosen dengan rumpun sejalan dan tersedia direkomendasikan. Mahasiswa memilih pembimbing; dosen menyetujui (acc) sebelum konsultasi dibuka. Setiap perubahan bab disimpan sebagai versi baru dan dicatat pada log revisi; dosen memberi komentar dan nilai per bab. Setelah semua bab disetujui dan dokumen valid, job latar belakang mengompilasi PDF/DOCX; setelah lulus sidang dokumen menjadi final dan diarsipkan ke repositori.

![Gambar 4.16 Flowchart sistem dokumen TA dan repositori (M7)](../flowchart/M7.png)

*Gambar 4.16 Flowchart sistem dokumen TA dan repositori (M7)*

---

<a id="langkah-1"></a>

### Langkah 1. Mahasiswa memilih/menginput judul TA; rumpun ilmu judul ditentukan

Kartu TA menampilkan judul, rumpun ilmu hasil TF-IDF, dan status pembimbingan.

<a id="m7-01"></a>

![Mahasiswa: judul TA dan status pembimbingan](../screenshots/m7-01.png)

*M7-01 — Mahasiswa: judul TA dan status pembimbingan*

---

<a id="langkah-2"></a>

### Langkah 2. Memilih dosen pembimbing dari daftar rekomendasi

Hanya dosen yang rumpun ilmunya sejalan dan tersedia yang dapat dipilih.

<a id="m7-02"></a>

![Mahasiswa: pilih pembimbing dari rekomendasi](../screenshots/m7-02.png)

*M7-02 — Mahasiswa: pilih pembimbing dari rekomendasi*

---

<a id="langkah-3"></a>

### Langkah 3. Dosen menyetujui (acc) pembimbingan?

Jika ditolak, mahasiswa memilih ulang. Jika disetujui, konsultasi skripsi dibuka.

<a id="m7-03"></a>

![Dosen: acc / tolak permohonan pembimbingan](../screenshots/m7-03.png)

*M7-03 — Dosen: acc / tolak permohonan pembimbingan*

---

<a id="langkah-4"></a>

### Langkah 4. Mahasiswa menginput daftar isi, daftar pustaka, dan bab 1–5

Editor memakai template bab tenant. Setiap simpan membuat versi baru (versi lama tidak ditimpa) dan tercatat di log revisi.

<a id="m7-04"></a>

![Mahasiswa: daftar bab TA dan statusnya](../screenshots/m7-04.png)

*M7-04 — Mahasiswa: daftar bab TA dan statusnya*

<a id="m7-05"></a>

![Mahasiswa: editor bab berbasis template](../screenshots/m7-05.png)

*M7-05 — Mahasiswa: editor bab berbasis template*

---

<a id="langkah-5"></a>

### Langkah 5. Dosen memberi komentar dan menilai per bab

Bab yang belum disetujui dikembalikan untuk direvisi; bab yang disetujui diberi nilai.

<a id="m7-06"></a>

![Dosen: setujui dan nilai bab](../screenshots/m7-06.png)

*M7-06 — Dosen: setujui dan nilai bab*

<a id="m7-07"></a>

![Dosen: log revisi dokumen TA](../screenshots/m7-07.png)

*M7-07 — Dosen: log revisi dokumen TA*

---

<a id="langkah-6"></a>

### Langkah 6. Validasi kelengkapan → kompilasi PDF/DOCX → siap sidang (M1)

Sistem memeriksa kelengkapan bab dan format daftar pustaka; bila valid, job latar belakang mengompilasi dokumen utuh sesuai template tenant sehingga siap didaftarkan sidang.

<a id="m7-08"></a>

![Admin Fakultas: progres dokumen TA](../screenshots/m7-08.png)

*M7-08 — Admin Fakultas: progres dokumen TA*

---

<a id="langkah-7"></a>

### Langkah 7. Setelah lulus sidang: dokumen final dan diarsipkan ke repositori

Repositori dapat dicari dan diakses sesuai hak akses.

<a id="m7-09"></a>

![Repositori TA dan pencarian](../screenshots/m7-09.png)

*M7-09 — Repositori TA dan pencarian*
