# Wireframe Sistem SIFAK — Proposal TA Revisi 50

Wireframe low-fidelity (gaya Balsamiq) untuk subbab 4.1.10 *Wireframe Antarmuka yang Diharapkan*.
Nama berkas diawali nomor gambar di proposal (Gambar 4.25–4.53). Berkas berakhiran huruf
(mis. `4.28a`) adalah **layar tambahan** yang menggambarkan langkah alur baru Revisi 50 dan
belum memiliki nomor gambar sendiri.

Generator: `node scripts/qa/wireframe-revisi50.cjs [filter]` (HTML statis, tidak perlu aplikasi berjalan).
Versi sebelumnya (Revisi 41) diarsipkan di `docs/_arsip/mockup-lama/wireframe_sistem_revisi41/`.

## Perubahan alur Revisi 50 dibanding Revisi 41

| Modul | Revisi 41 | Revisi 50 | Wireframe terdampak |
|---|---|---|---|
| M1 Sidang | Admin Fakultas langsung menetapkan penguji dari rekomendasi | Kaprodi menyetujui (approval) rekomendasi penguji → Admin Fakultas/sistem menghubungi dosen untuk konfirmasi kesediaan → jika tidak bersedia, Kaprodi mengubah penguji; pemeriksaan bukan pembimbing, tidak bentrok, dan **batas 10 sidang** per dosen | 4.28 (kini oleh Kaprodi), 4.28a, 4.28b, 4.28c, 4.29 |
| M4 KRS/KHS | Termasuk peminat mata kuliah & penyusunan jadwal kuliah | Hanya unggah, ekstraksi, dan validasi KRS/KHS dari SIAKAD | Folder `M4_KRS_KHS` (layar peminat & jadwal kuliah dihapus) |
| M5 Profiling Dosen | Admin Fakultas memplot/menetapkan dosen pengampu | Dosen mengelola profil, publikasi, sertifikasi; Kaprodi **hanya melihat** dasbor rumpun ilmu, statistik dosen, dan rekomendasi pengajar per MK | 4.40, 4.40a, 4.40b (plotting dihapus) |
| M6 Profiling Mahasiswa | Rekomendasi langsung tampil | Rekomendasi profil lulusan hanya muncul jika SKS ≥ 50% kurikulum dan setelah mahasiswa menginput keahlian target; tampil gap CPL | 4.41, 4.41a, 4.42 |
| Peran | Admin Fakultas & Admin Prodi terpisah | Admin Fakultas mengurus fakultas sekaligus prodinya; Kaprodi/Dekan/WD akses penuh M1–M7 | Menu sidebar seluruh layar |

## Daftar berkas

| Gambar | Berkas | Peran |
|---|---|---|
| 4.25 | 00_Umum/4.25_Login_Tenant_Universitas_Esa_Unggul.png | Semua |
| 4.26 | 00_Umum/4.26_Halaman_Tenant_Tidak_Tersedia.png | Tamu |
| 4.27 | M1_Sidang/4.27_Mahasiswa_Pendaftaran_Sidang_Validasi_Syarat.png | Mahasiswa |
| 4.28 | M1_Sidang/4.28_Kaprodi_Antrean_Verifikasi_Approval_Rekomendasi_Penguji.png | Kaprodi |
| tambahan | M1_Sidang/4.28a_AdminFakultas_Konfirmasi_Kesediaan_Penguji.png | Admin Fakultas |
| tambahan | M1_Sidang/4.28b_Dosen_Konfirmasi_Kesediaan_Menguji.png | Dosen |
| tambahan | M1_Sidang/4.28c_Kaprodi_Ubah_Penguji_Validasi.png | Kaprodi |
| 4.29 | M1_Sidang/4.29_AdminFakultas_Kalender_Jadwal_Sidang.png | Admin Fakultas |
| 4.30 | M1_Sidang/4.30_Dosen_Input_Hasil_Sidang_Berita_Acara.png | Dosen penguji |
| 4.31 | M2_Surat_Menyurat/4.31_Mahasiswa_Katalog_Pengajuan_Surat.png | Mahasiswa |
| 4.32 | M2_Surat_Menyurat/4.32_Kaprodi_Persetujuan_Surat_Berjenjang.png | Kaprodi |
| tambahan | M2_Surat_Menyurat/4.32a_Kaprodi_Kembalikan_Catatan_Perbaikan.png | Kaprodi |
| 4.33 | M2_Surat_Menyurat/4.33_Surat_PDF_Nomor_Otomatis.png | Mahasiswa |
| tambahan | M2_Surat_Menyurat/4.33a_Halaman_Publik_Verifikasi_QR.png | Publik |
| 4.34 | M2_Surat_Menyurat/4.34_AdminFakultas_Arsip_Surat_Jejak_Audit.png | Admin Fakultas |
| 4.35 | M3_Monitoring_Alert/4.35_Mahasiswa_Dasbor_Studi_Alert.png | Mahasiswa |
| 4.36 | M3_Monitoring_Alert/4.36_Kaprodi_Daftar_Mahasiswa_Berisiko.png | Kaprodi |
| 4.37 | M3_Monitoring_Alert/4.37_Kaprodi_Detail_Alert_Eskalasi_Tindak_Lanjut.png | Kaprodi |
| 4.38 | M4_KRS_KHS/4.38_Mahasiswa_Unggah_KRS_KHS_SIAKAD.png | Mahasiswa |
| 4.39 | M4_KRS_KHS/4.39_Mahasiswa_Hasil_Ekstraksi_Validasi_KRS_KHS.png | Mahasiswa |
| 4.40 | M5_Profiling_Dosen/4.40_Dosen_Profil_Publikasi_Sertifikasi_Bibliometrik.png | Dosen |
| tambahan | M5_Profiling_Dosen/4.40a_Kaprodi_Dasbor_Rumpun_Ilmu_Statistik_Dosen.png | Kaprodi |
| tambahan | M5_Profiling_Dosen/4.40b_Kaprodi_Rekomendasi_Dosen_Pengajar_per_MK.png | Kaprodi |
| tambahan | M5_Profiling_Dosen/4.40c_AdminFakultas_Impor_Publikasi_CSV.png | Admin Fakultas |
| 4.41 | M6_Profiling_Mahasiswa/4.41_Mahasiswa_Skor_CPL_Keahlian_Top3_Profil_Lulusan.png | Mahasiswa |
| tambahan | M6_Profiling_Mahasiswa/4.41a_Mahasiswa_Input_Keahlian_Target_Syarat_50persen.png | Mahasiswa |
| 4.42 | M6_Profiling_Mahasiswa/4.42_Mahasiswa_Rekomendasi_Profil_Lulusan_Karier_Gap_CPL.png | Mahasiswa |
| 4.43 | M6_Profiling_Mahasiswa/4.43_Kaprodi_Dasbor_Sebaran_Profil_Lulusan.png | Kaprodi |
| tambahan | M7_Dokumen_TA_Repositori/4.43a_Mahasiswa_Judul_TA_Rekomendasi_Pembimbing.png | Mahasiswa |
| tambahan | M7_Dokumen_TA_Repositori/4.43b_Dosen_Acc_Pembimbingan.png | Dosen |
| 4.44 | M7_Dokumen_TA_Repositori/4.44_Mahasiswa_Editor_Bab_TA_Komentar.png | Mahasiswa |
| 4.45 | M7_Dokumen_TA_Repositori/4.45_Dosen_Review_Bab_Log_Revisi_Nilai.png | Dosen |
| 4.46 | M7_Dokumen_TA_Repositori/4.46_Mahasiswa_Kompilasi_Dokumen_PDF_DOCX.png | Mahasiswa |
| 4.47 | M7_Dokumen_TA_Repositori/4.47_Repositori_TA_Pencarian.png | Semua |
| 4.48 | M7_Dokumen_TA_Repositori/4.48_AdminFakultas_Progres_Dokumen_TA.png | Admin Fakultas |
| 4.49 | 01_SuperAdmin_Panel_Pusat/4.49_Dasbor_Platform_Super_Admin.png | Super Admin |
| 4.50 | 01_SuperAdmin_Panel_Pusat/4.50_Daftar_Tenant_Universitas.png | Super Admin |
| 4.51 | 01_SuperAdmin_Panel_Pusat/4.51_Buat_Tenant_Validasi_Slug.png | Super Admin |
| 4.52 | 01_SuperAdmin_Panel_Pusat/4.52_Konfigurasi_per_Tenant.png | Super Admin |
| 4.53 | 99_Responsif_Mobile/4.53_Mahasiswa_Mobile_Dasbor.png | Mahasiswa |
