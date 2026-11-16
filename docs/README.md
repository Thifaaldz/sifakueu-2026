# Indeks Dokumen SIFAK

Peta isi folder `docs/`: mana yang menjadi acuan, mana hasil generate, dan mana arsip.

## 1. Acuan utama (baca ini dulu)

| Dokumen | Kegunaan |
|---|---|
| `Proposal_TA_SIFAK_Bab1-5_Revisi61.pdf` | Proposal TA terbaru. Ini sumber kebenaran alur M1–M7 (flowchart Gambar 4.10–4.18, wireframe Gambar 4.25–4.63) |
| `ALUR_M1_M7_SESUAI_PROPOSAL.md` | Ringkasan alur M1–M7 yang diselaraskan dengan proposal |
| `PRD_SIFAK_v2.1_MultiTenant.md` | Product Requirements Document v2.1 |
| `SIFAK_BRD_BPMN_SLR_v2.1_MultiTenant.md` / `.pdf` | Business Requirements, BPMN, dan SLR (isi md dan pdf sama) |
| `AKUN_SEEDER_LOGIN.md` | Akun hasil seeder beserta URL login per peran |
| `QA_ROADMAP_ALUR_MODUL_SIFAK.md` | Roadmap QA per modul |
| `Kurikulum 2022 - Sistem Informasi.pdf` | Referensi kurikulum Prodi SI |

## 2. Spesifikasi detail per modul (`task/`)

| Folder | Isi |
|---|---|
| `task/multi-tenant/` | PRD Multi-Tenant detail v1.1 |
| `task/masterdata/` | Spesifikasi master data |
| `task/akses-role/` | Aktor & hak akses, beserta catatan implementasinya |
| `task/shared-services/` | Layanan bersama (notifikasi, scheduler, dll.) |
| `task/modul1/` … `task/modul7/` | Spesifikasi detail M1–M7 |

## 3. Manual pengguna (`manual-guides/`)

- `pdf/`: manual per modul (MT, M1–M7), panduan generate M5, dan penjabaran kode & file. **Ini berkas yang dibagikan ke pengguna.**
- `screenshots/`, `data/`: bahan mentah yang dibuat oleh `scripts/qa/*.cjs`. Jangan diedit manual.
- `tmp/`: cache build PDF (diabaikan git).

Cara regenerasi: `scripts/qa/run-all.sh`, lalu `node scripts/qa/build-pdf.cjs`.

## 4. Penjabaran alur (`penjabaran-alur/`)

PPTX/PDF penjabaran alur M1–M7, `SIFAK_Kebutuhan_Data.xlsx`, dan `templat-csv/` untuk unggah data. Semuanya dibangun dari `scripts/alur/` (lihat README di folder tersebut). `.img/` adalah cache JPEG.

### Dokumentasi alur per modul (`dokumentasi-modul/`)

Alur MT dan M1–M7 sesuai flowchart Proposal Revisi 61 (Gambar 4.10–4.18). Setiap langkah disertai screenshot sistem berjalan.

- `README.md`: versi Markdown, bisa dibaca langsung di Git.
- `SIFAK_Dokumentasi_Alur_Modul_M1-M7.pdf`: versi cetak A4.
- `per-modul/`: satu dokumen per modul (MT, M1–M7), masing-masing `.md` dan `.pdf`, berisi ringkasan langkah lalu uraian langkah demi langkah beserta screenshot.
- `flowchart/`: flowchart asli yang diekstrak dari PDF proposal. `screenshots/`: hasil `scripts/dokumentasi/shots.cjs`.

Cara regenerasi: lihat bagian *Membuat ulang dokumen ini* di `dokumentasi-modul/README.md`. Teks dan daftar screenshot ada di `scripts/dokumentasi/content.cjs`.

## 5. Gambar antarmuka untuk proposal (`mockup/`)

| Folder / berkas | Asal |
|---|---|
| `screenshots_sistem/` | `scripts/qa/proposal-shots.cjs` (sistem asli). Sumber wireframe Bab 4 (Gambar 4.25–4.63) dan penjabaran alur |
| `wireframe_sistem/` | `scripts/qa/proposal-wireframes.cjs`: wireframe dari halaman asli |
| `SIFAK_Wireframe_Sistem.zip` | Zip dari `wireframe_sistem/` |

## 6. Lain-lain

| Folder | Isi |
|---|---|
| `dashboard/` | Screenshot dasbor per peran (referensi visual) |
| `seeder RPS 2026/` | Unduhan Drive RPS, modul, dan soal (±1,1 GB, diabaikan git). Sumber `scripts/rps/parse_rps_2026.py` untuk `src/database/seeders/data/kurikulum_si_2026.json` |

## 7. Arsip (`_arsip/`), tidak dipakai lagi

| Folder | Isi |
|---|---|
| `mockup-lama/` | Generator mockup Python (`generator/`, `html_wireframe/`, `out_wireframe/`), `wireframe_sistem_lama/`, dan zip mockup/wireframe lama. Sudah digantikan screenshot sistem asli |
| `proposal-lama/` | Proposal Revisi22 (.docx) dan `potongan-bab/` (PDF per bab, 13 Okt) |
| `screenshots-qa-awal/` | Screenshot login & dasbor QA awal. Sudah dicakup `manual-guides/screenshots` |
