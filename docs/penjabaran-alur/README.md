# Penjabaran Alur SIFAK M1–M7

| Berkas | Isi |
|---|---|
| `SIFAK_Penjabaran_Alur_M1-M7.pptx` | Presentasi 46 slide: peta modul, alur per modul, tangkapan layar sistem, data yang diperlukan |
| `SIFAK_Penjabaran_Alur_M1-M7.pdf` | Dokumen A4 34 halaman dengan isi yang sama (42 gambar asli sistem) |
| `SIFAK_Kebutuhan_Data.xlsx` | Kebutuhan data per modul, data yang perlu dilengkapi, jumlah saat ini, dan templat isian |
| `templat-csv/` | `krs_khs.csv` dan `publikasi.csv` siap diunggah ke sistem; `ruangan.csv` dan `mahasiswa.csv` untuk pengumpulan data master |

Semua berkas dibangun dari satu sumber konten: `scripts/alur/content.cjs`.

```bash
node scripts/qa/proposal-shots.cjs                 # screenshot sistem -> docs/mockup/screenshots_sistem
python3 scripts/alur/prepare-images.py             # PNG -> JPEG ringan di .img/
node scripts/alur/build-pdf.cjs                    # PDF (Chrome headless)
NODE_PATH=<node_modules berisi pptxgenjs> node scripts/alur/build-pptx.cjs
node -e "process.stdout.write(JSON.stringify(require('./scripts/alur/content.cjs')))" > /tmp/content.json
python3 scripts/alur/build-xlsx.py /tmp/content.json   # butuh openpyxl
```

Tangkapan aksi awal alur (unggah berkas, pilih/acc pembimbing, verifikasi penguji) memakai akun QA Rina/Budi;
siapkan state-nya dulu dengan `storage/app/qa_stage_proposal_shots.php` (lihat komentar di berkas itu).
