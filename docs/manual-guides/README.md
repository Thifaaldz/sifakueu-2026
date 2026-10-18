# Manual Guide SIFAK (v3 — 13 Oktober 2026)

Satu PDF per modul. Setiap PDF berisi:

1. **Tentang modul** — tujuan, akun yang terlibat, contoh kasus.
2. **Di mana login?** — alamat login per jenis akun, akun contoh (email & password), cara login/logout, screenshot halaman login, contoh pesan bila password salah.
3. **Langkah demi langkah** — dikelompokkan per akun; *setiap* langkah punya screenshot (login, buka menu, buka form, isi form, klik tombol, dialog konfirmasi, dan hasilnya). Kotak merah menandai tombol/menu yang diklik, tabel *Field / Isian / Cara* menunjukkan nilai yang diisi, kotak hijau menunjukkan notifikasi yang muncul.
4. **Troubleshooting**.

| Modul | PDF |
|---|---|
| MT Platform Multi-Tenant (Super Admin) | `pdf/SIFAK_Manual_MT_Platform_Multi_Tenant.pdf` |
| M1 Sidang Sempro & TA | `pdf/SIFAK_Manual_M1_Sidang_Sempro_TA.pdf` |
| M2 Surat Menyurat | `pdf/SIFAK_Manual_M2_Surat_Menyurat.pdf` |
| M3 Monitoring & Alert | `pdf/SIFAK_Manual_M3_Monitoring_Alert.pdf` |
| M4 KRS & Penjadwalan | `pdf/SIFAK_Manual_M4_KRS_Penjadwalan.pdf` |
| M5 Profiling Dosen | `pdf/SIFAK_Manual_M5_Profiling_Dosen.pdf` |
| M6 Profiling Mahasiswa | `pdf/SIFAK_Manual_M6_Profiling_Mahasiswa.pdf` |
| M7 Dokumen TA & Repositori | `pdf/SIFAK_Manual_M7_Dokumen_TA_Repositori.pdf` |

## Di mana login?

| Akun | URL login |
|---|---|
| Super Admin | https://sifakueu.test/admin |
| Admin Fakultas / TU, Admin Prodi | https://fasilkom.sifakueu.test/admin |
| Dosen | https://fasilkom.sifakueu.test/dosen |
| Mahasiswa | https://fasilkom.sifakueu.test/mahasiswa |
| Pimpinan (Kaprodi, Dekan, WD, KBK, LPM, BAAK, Kepala Lab) | https://fasilkom.sifakueu.test/pimpinan |

Password semua akun contoh: `password`.

## Regenerate

Aplikasi harus berjalan. Seluruh alur dijalankan otomatis lewat browser (Chrome headless) lalu PDF disusun ulang:

```bash
./scripts/qa/run-all.sh          # reset data uji, jalankan mt + m1..m7, susun PDF
node scripts/qa/login-pages.cjs  # screenshot halaman login per panel & cara logout
node scripts/qa/build-pdf.cjs    # hanya menyusun ulang PDF (bisa: build-pdf.cjs m1 m2)
```

Bila Nginx SIFAK berjalan di port selain 443 (mis. port 443 dipakai proyek lain), set `SIFAK_PORT=8443`. URL di manual tetap ditulis tanpa port.

File: `screenshots/` (PNG per langkah), `data/` (JSON langkah per modul), `pdf/` (hasil).
