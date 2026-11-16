# Penyesuaian Alur M1–M7 terhadap Proposal TA (Revisi 57)

Acuan: `docs/Proposal_TA_SIFAK_Bab1-5_Revisi57.pdf` — hak akses Tabel 4.1, kebutuhan fungsional Tabel 4.2,
BPMN subbab 4.1.4 (Gambar 4.3–4.9), flowchart subbab 4.1.5 (Gambar 4.10–4.16), aturan bisnis Tabel 4.5, dan ERD
subbab 4.1.8. Parameter alur ada di `src/config/sifak_flow.php`; ambang per tenant tetap disimpan di tabel
konfigurasi tiap modul.

Setelah menarik perubahan ini:

```bash
php artisan migrate && php artisan sifak:tenants:provision-databases   # DB pusat + seluruh DB tenant (+ sinkron permission)
php artisan queue:work                   # job latar belakang (PDF surat, berita acara, kompilasi TA, notifikasi surel)
php artisan schedule:work                # eskalasi alert per jam, evaluasi alert harian, profiling M5 harian
```

Tanpa queue worker, set `SIFAK_SYNC_JOBS=true` agar job berjalan sinkron.

## Ringkasan perubahan Revisi 41/50 → Revisi 57

| Modul | Sebelumnya | Revisi 57 (kini di sistem) |
|---|---|---|
| M1 | Admin Fakultas memverifikasi lalu langsung menetapkan penguji | Sistem memvalidasi syarat dan merekomendasikan penguji (tersedia, rumpun sejalan, **< 10 sidang**) → **Kaprodi menyetujui** → Admin Fakultas/sistem **menghubungi dosen** → tidak bersedia: Admin menindaklanjuti ke Kaprodi → **Kaprodi mengubah penguji** → pemeriksaan (bukan pembimbing, tidak bentrok, < 10 sidang) → jadwal otomatis. Hasil sidang **lulus / tidak lulus** |
| M2 | PDF ber-QR + halaman publik verifikasi | **Tanpa QR code**: surat PDF bernomor otomatis, diarsipkan, notifikasi pemohon |
| M4 | KRS/KHS + peminat MK + plotting + jadwal kuliah | **Hanya** unggah, ekstraksi, validasi, dan penyimpanan KRS/KHS |
| M5 | Admin/Kaprodi menerima/menolak rekomendasi pengampu (plotting) | Kaprodi **hanya melihat** dasbor rumpun ilmu, statistik dosen, dan rekomendasi pengajar per MK; Admin Fakultas mengimpor CSV publikasi |
| M6 | CPMK → CPL | CPMK → **IK** (`pemetaan_cpmk_ik` berbobot) → CPL; `skor_ik_mahasiswa` |
| Hak akses | Admin Fakultas M4 L,S,K; M5 L,S | Admin Fakultas M4 –; M5 K (Tabel 4.1) |

## M1 — Sidang (Gambar 4.3, 4.10)

| Langkah flowchart | Implementasi |
|---|---|
| Mahasiswa mengirim formulir pendaftaran | `SidangRegistrationResource` → **Unggah Berkas** lalu **Submit** |
| Validasi SKS, IPK, prasyarat, kelengkapan berkas (otomatis) | `SidangRequirementService` (`MIN_SKS`, `MIN_IPK`, `PRASYARAT_MK`, `BERKAS_ADMIN`, `PEMBIMBING_VALID`, `TA_READY`, `TA_FINAL_DOCUMENT`) |
| Tidak terpenuhi → ditolak, alasan ditampilkan | `SidangRegistrationService::submit()` → `rejected` + `rejection_reason`, notifikasi |
| Terpenuhi → status menunggu persetujuan rekomendasi penguji | status `awaiting_examiner_approval`; `SidangVerificationService::proposeExaminers()` menyimpan 2 penguji teratas (`sidang_assignments.status = recommended`) dan memberi tahu Kaprodi |
| Rekomendasi: tersedia, rumpun sejalan (M5), belum 10 sidang | `SidangRecommendationService::examiners()` → `AdvisorRecommendationService` + `examCount()` (`sifak_flow.m1.max_exams_per_dosen = 10`); pembimbing dan dosen yang pernah menolak dikeluarkan |
| Kaprodi menyetujui (approval) rekomendasi | aksi **Setujui Rekomendasi Penguji** (izin `approve_examiner_recommendation`) → `approveRecommendation()`; penguji wajib dari daftar rekomendasi |
| Admin Fakultas atau sistem menghubungi dosen | sistem langsung mengirim notifikasi (`contact(bySystem)`); Admin: aksi **Hubungi / Catat Kesediaan** (izin `confirm_examiner_availability`) |
| Dosen menjawab kesediaan | panel dosen → **Konfirmasi Kesediaan Menguji** (`SidangAssignmentResource`: **Bersedia** / **Tidak Bersedia**) → `respond()` |
| Tidak bersedia → Admin menindaklanjuti ke Kaprodi | status `examiner_declined` → aksi **Tindak Lanjut ke Kaprodi** → `examiner_change_required` |
| Kaprodi mengubah penguji berdasarkan rekomendasi; dosen pengganti dihubungi | aksi **Ubah Penguji** (izin `change_sidang_examiner`) → `changeExaminer()` → `awaiting_examiner_confirmation` |
| Semua bersedia → periksa bukan pembimbing, tidak bentrok, < 10 sidang | `finalizeAssignment()` → `assignmentProblems()`; gagal → `examiner_change_required` + `examiner_note`, kembali ke Kaprodi |
| Alokasi jadwal bebas bentrok + notifikasi | `SidangScheduleService::autoSchedule()` → `scheduled`, notifikasi mahasiswa, pembimbing, penguji |
| Penguji menginput hasil (lulus / tidak lulus) | `SidangScoringService::submitScores()`; setelah semua penguji → `finalizeResult()` (`lulus` bila ≥ `sifak_m1.score.pass_threshold`, selain itu `tidak_lulus`) |
| Job: berita acara PDF, status studi | `ProcessSidangResultJob` → `SidangOutcomeService` + `SidangDocumentService` |
| Dokumen TA diarsipkan ke M7 | Sidang TA lulus → `TaFinalizationService::finalizeAfterDefense()` |

Kolom `sidang_assignments` (penguji_sidang): `approval_status`, `approved_by/at`, `willingness_status`,
`contacted_by/at`, `responded_at`, `response_note`, `recommendation_score/reason`. Batas 10 sidang dihitung dari
penugasan penguji yang disetujui Kaprodi pada semester pendaftaran (`SIFAK_MAX_EXAMS_SCOPE=all` untuk seluruh periode).

## M2 — Surat (Gambar 4.4, 4.11)

| Langkah | Implementasi |
|---|---|
| Pemohon memilih jenis surat, mengisi pengajuan + lampiran | `SuratResource` (form dinamis per jenis) |
| Sistem mengisi template dengan data pemohon | `LetterWorkflowService::submit()` → `rendered_content` |
| Rute persetujuan berjenjang dari konfigurasi tenant | `ensureApprovalRows()` (Approval Flow/Step tenant), `WAITING_APPROVAL` |
| Tidak disetujui → dikembalikan + catatan perbaikan | **Kembalikan** → `requestRevision()` → `REVISION_REQUIRED` |
| Disetujui → nomor otomatis dalam transaksi (unik, berurutan) | `approve()` → `completeApproved()` → `generateNumber()` (`lockForUpdate`) |
| Job: surat PDF | `GenerateLetterDocumentJob` → `generateDocument()` (`SimplePdf`, **tanpa QR**; rute `/verify/letter` dihapus) |
| Diarsipkan; notifikasi ke pemohon | `produceAndArchive()` → `archive()` + notifikasi |

## M3 — Monitoring dan Alert (Gambar 4.5, 4.12)

| Langkah | Implementasi |
|---|---|
| Data KHS/akademik tersimpan → event evaluasi | `KrsKhsStored` → `HandleKrsKhsStored` |
| Rule engine (IPK < 2,5; SKS lulus < 50% pada semester 6; belum sempro padahal SKS cukup) | `MonitoringEvaluationService` + `MonitoringRule` per tenant |
| Tidak melanggar → dasbor diperbarui | `MonitoringSnapshot` |
| Alert sesuai tingkat risiko + notifikasi dosen | `MonitoringAlertService` |
| Scheduler eskalasi ke Kaprodi (risiko tinggi ≤ 3 hari) | `sifak:shared:scheduler escalate-alerts` |
| Tindak lanjut dicatat sebelum alert ditutup | `followUp(..., close: true)` |

## M4 — KRS dan KHS (Gambar 4.6, 4.13)

| Langkah | Implementasi |
|---|---|
| Mahasiswa mengunggah KRS & KHS dari SIAKAD | `ListKrs` → **Unggah KRS & KHS (SIAKAD)** |
| Periksa jenis & ukuran berkas | `KrsKhsUploadService::checkFile()` |
| Ekstraksi NIM, semester, MK, SKS, nilai | `KrsKhsExtractor` (CSV/TXT/XLSX dan PDF teks) |
| Validasi NIM = akun, MK terdaftar di kurikulum tenant, total SKS | `validateData()`; ditolak disertai alasan → unggah ulang |
| Simpan KRS & nilai | `Krs` (`source = siakad_upload`), `KrsDetail`; IPK/SKS lulus diperbarui |
| Event memicu M3 dan M6 | `KrsKhsStored` → pemantauan studi + profiling mahasiswa (langkah peminat MK dihapus) |

Menu peminat MK, kelas, plotting dosen, dan jadwal kuliah tidak lagi tersedia di panel mana pun; tabelnya
dibiarkan agar data lama tidak hilang.

## M5 — Rumpun Ilmu dan Rekomendasi Dosen (Gambar 4.7, 4.14)

| Langkah | Implementasi |
|---|---|
| Publikasi diimpor (Google Scholar, SINTA, Scopus) | **Impor CSV Publikasi** (izin `import_dosen_publication`: Admin Fakultas, pimpinan) → `DosenPublicationImportService` |
| TF-IDF + cosine mencocokkan publikasi dengan rumpun ilmu | `RumpunIlmuService::classify()` (`TextSimilarity`) |
| Rumpun ditetapkan & disimpan pada profil dosen | `determineForDosen()`; juga `sifak:m5:recalculate` |
| Dasar rekomendasi pengampu (M5), penguji (M1), pembimbing (M7) | `DosenRecommendationService`, `AdvisorRecommendationService` |
| Dasbor rumpun ilmu & statistik dosen bagi Kaprodi | `RumpunIlmuResource` (jumlah dosen, MK, publikasi, rata-rata skor rumpun per rumpun) |
| Rekomendasi pengajar per MK, hanya dilihat | `RekomendasiPengampuResource`: tanpa buat/ubah/hapus/terima/tolak; tombol **Perbarui Rekomendasi** hanya menyusun ulang daftar |

## M6 — Profiling Mahasiswa (Gambar 4.8, 4.15)

| Langkah | Implementasi |
|---|---|
| KRS & KHS tersimpan → profiling | `HandleKrsKhsStored` → `StudentProfileService::recalculate()` |
| Memuat RPS (CPMK, Sub-CPMK, IK, CPL) | `cpmks`, `sub_cpmks`, `indikator_kinerjas`, `cpmk_ik` (pemetaan_cpmk_ik berbobot) |
| Capaian IK dari nilai KHS melalui CPMK | `mahasiswa_ik_scores` (skor_ik_mahasiswa) |
| Capaian CPL dari IK yang menyusunnya | `mahasiswa_cpl_scores` (rata-rata berbobot IK); MK tanpa RPS memakai pemetaan MK–CPL |
| Keahlian dari Sub-CPMK | `summary_payload.keahlian` |
| SKS ditempuh ≥ 50% kurikulum? | `eligibility()`; belum → rekomendasi profil lulusan tidak ditampilkan |
| Mahasiswa menginput keahlian yang ingin dicapai | **Keahlian Target** → `setTargetSkills()` |
| Tiga profil lulusan teratas + gap CPL | `top_profiles = 3`, `competency_gaps` |
| Mahasiswa memutuskan pilihannya | `StudentRecommendationResource` → **Pilih** |

Dataset RPS belum memuat IK resmi per CPL. Migrasi dan seeder membuat satu IK bawaan per CPL
(`<kode CPL>.IK1`) dan menurunkan pemetaan CPMK → CPL menjadi CPMK → IK, sehingga perhitungan berjalan.
IK resmi prodi dan bobotnya diisi melalui menu **Data Master → Indikator Kinerja (IK) & Pemetaan CPMK**.

## M7 — Dokumen TA dan Repositori (Gambar 4.9, 4.16)

| Langkah | Implementasi |
|---|---|
| Mahasiswa memilih/menginput judul | **Judul & Rumpun** → `TaSupervisionService::setTitle()` |
| TF-IDF + cosine: rumpun ilmu judul | `RumpunIlmuService::determineForTugasAkhir()` |
| Rekomendasi pembimbing rumpun sejalan & tersedia | `recommendSupervisors()` |
| Mahasiswa memilih; dosen acc, tidak → pilih ulang | `chooseSupervisor()` → `respond()` |
| Input daftar isi, daftar pustaka, bab 1–5 (template) | `TaDocumentResource` → **Tulis / Revisi Isi** |
| Setiap perubahan = versi baru + log revisi | `ta_document_versions`, `ta_progress_logs` |
| Komentar & nilai per bab; belum disetujui → revisi | **Approve** / **Minta Revisi** |
| Seluruh bab disetujui → validasi + kompilasi PDF/DOCX | `TaFinalizationService::finalize()` → `CompileTaDocumentJob` |
| Lulus sidang → final & repositori | `finalizeAfterDefense()` |

## Hak akses (Tabel 4.1)

| Aktor | M1 | M2 | M3 | M4 | M5 | M6 | M7 |
|---|---|---|---|---|---|---|---|
| Mahasiswa | L, B | L, B | L | L, B | – | L, B | L, B |
| Dosen | L, B (kesediaan menguji, nilai) | – | L, B | – | L, K | – | L, B, S |
| Admin Fakultas | L, S, K (hubungi penguji, tindak lanjut, jadwal) | L, K | L, M | – | K (impor CSV) | L, M | L, M |
| Kaprodi, Dekan, WD | Penuh (approval & ubah penguji) | Penuh | Penuh | Penuh | Penuh (hanya lihat rekomendasi) | Penuh | Penuh |

- Menu per peran: `src/app/Support/Access/RoleFeatureRegistry.php`; izin aksi: `AccessControl::permissionsForRole()`.
  Admin Prodi memakai hak yang sama dengan Admin Fakultas (proposal menggabungkan keduanya).
- Halaman "Modul & Hak Akses" (`ActorModuleRegistry`) menampilkan matriks di atas.

## Batasan yang perlu diketahui

- Rekomendasi penguji/pembimbing hanya memuat dosen dengan kecocokan rumpun ≥ 0,35. Bila rumpun ilmu dosen dan judul
  TA belum terbentuk (publikasi belum diimpor), daftar rekomendasi bisa kosong sehingga Kaprodi belum dapat menyetujui.
- Ekstraksi PDF hanya untuk PDF teks asli SIAKAD; PDF hasil pindai ditolak dengan pesan agar mengunggah CSV/XLSX.
- Kanal surel memakai adaptor placeholder yang sudah ada di `NotificationService::send()`.
- Wireframe di `docs/mockup/wireframe_sistem/` tidak diperbarui untuk Revisi 57.
