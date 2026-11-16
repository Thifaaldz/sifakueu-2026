# Dokumentasi Alur MT — Multi-Tenant & Pembuatan Tenant

Penjabaran langkah demi langkah alur MT sesuai Gambar 4.17 dan 4.18 Proposal TA SIFAK Revisi 61, Bab 4, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.

16 November 2026 · Versi cetak: [SIFAK_MT_Multi_Tenant_dan_Pembuatan_Tenant.pdf](SIFAK_MT_Multi_Tenant_dan_Pembuatan_Tenant.pdf) · Dokumen gabungan: [README](../README.md)

## Ringkasan langkah

| No. | Langkah | Screenshot |
|---|---|---|
| 1 | [Masuk melalui subdomain universitas](#langkah-1) | [MT-01](#mt-01) |
| 2 | [Subdomain tidak terdaftar atau tenant nonaktif ditolak](#langkah-2) | [MT-02](#mt-02) |
| 3 | [Super Admin mengelola daftar tenant](#langkah-3) | [MT-03](#mt-03), [MT-04](#mt-04) |
| 4 | [Membuat tenant: validasi slug → DB + migrasi → admin & konfigurasi awal → M1–M7 aktif](#langkah-4) | [MT-05](#mt-05) |

> **Aktor:** Super Admin (panel pusat), pengguna tenant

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

## MT — Multi-Tenant & Pembuatan Tenant

> **Acuan:** Gambar 4.17 dan 4.18 · **Aktor:** Super Admin (panel pusat), pengguna tenant

Setiap universitas adalah satu tenant dengan basis data sendiri. Tenant resolver membaca subdomain, mencarinya di landlord database, lalu mengalihkan koneksi ke basis data tenant. Super Admin hanya mengelola tenant di panel pusat dan tidak mengakses data akademik tenant.

![Gambar 4.17 Arsitektur multi-tenant SIFAK per universitas](../flowchart/MT-arsitektur.png)

*Gambar 4.17 Arsitektur multi-tenant SIFAK per universitas*

![Gambar 4.18 Alur pembuatan tenant universitas](../flowchart/MT-pembuatan-tenant.png)

*Gambar 4.18 Alur pembuatan tenant universitas*

---

<a id="langkah-1"></a>

### Langkah 1. Masuk melalui subdomain universitas

Pengguna membuka subdomain universitasnya. Resolver memuat tenant aktif dan semua query, berkas, cache, dan log hanya menjangkau tenant tersebut. Satu halaman login dipakai semua peran; setelah login pengguna diarahkan ke panel sesuai perannya.

<a id="mt-01"></a>

![Halaman masuk tenant universitas](../screenshots/mt-01.png)

*MT-01 — Halaman masuk tenant universitas*

---

<a id="langkah-2"></a>

### Langkah 2. Subdomain tidak terdaftar atau tenant nonaktif ditolak

Subdomain yang tidak ada di landlord database, atau tenant berstatus nonaktif, tidak diarahkan ke data tenant mana pun (Tabel 4.5: tenant nonaktif tidak dapat diakses).

<a id="mt-02"></a>

![Halaman tenant tidak tersedia](../screenshots/mt-02.png)

*MT-02 — Halaman tenant tidak tersedia*

---

<a id="langkah-3"></a>

### Langkah 3. Super Admin mengelola daftar tenant

Panel pusat menampilkan seluruh tenant universitas beserta subdomain, basis data, status, dan waktu provisioning. Tenant dapat diaktifkan atau dinonaktifkan dari sini.

<a id="mt-03"></a>

![Dasbor platform Super Admin](../screenshots/mt-03.png)

*MT-03 — Dasbor platform Super Admin*

<a id="mt-04"></a>

![Daftar tenant universitas](../screenshots/mt-04.png)

*MT-04 — Daftar tenant universitas*

---

<a id="langkah-4"></a>

### Langkah 4. Membuat tenant: validasi slug → DB + migrasi → admin & konfigurasi awal → M1–M7 aktif

Super Admin mengisi nama universitas dan slug. Sistem memvalidasi slug (regex ^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$, bukan reserved subdomain, dan unik), membuat tenant dan subdomain, membuat basis data tenant dan menjalankan migrasi, membuat admin tenant beserta konfigurasi awal (fakultas, program studi, kurikulum, dan ambang alert M3 bawaan), lalu mengaktifkan modul M1–M7.

<a id="mt-05"></a>

![Form pembuatan tenant: identitas & slug, admin awal, dan konfigurasi awal](../screenshots/mt-05.png)

*MT-05 — Form pembuatan tenant: identitas & slug, admin awal, dan konfigurasi awal*
