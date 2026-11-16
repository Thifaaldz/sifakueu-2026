// Menyusun PDF penjabaran alur SIFAK M1–M7 (A4) dari scripts/alur/content.cjs dan screenshot asli sistem.
// Jalankan: node scripts/alur/build-pdf.cjs  (setelah python3 scripts/alur/prepare-images.py)
const fs = require('fs');
const path = require('path');
const { launch } = require('../qa/lib.cjs');
const { modules, platform, stats, gaps, date } = require('./content.cjs');

const ROOT = path.resolve(__dirname, '..', '..');
const OUT_DIR = path.join(ROOT, 'docs', 'penjabaran-alur');
const IMG = path.join(OUT_DIR, '.img');
const OUT = path.join(OUT_DIR, 'SIFAK_Penjabaran_Alur_M1-M7.pdf');
const COLOR = { accent1: '#0E8A7B', accent2: '#0284C7', accent3: '#D97706', accent4: '#DC2626', accent5: '#7C3AED', accent6: '#059669' };

const esc = (v) => String(v ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
const img = (file) => 'file://' + path.join(IMG, file.replace(/\.png$/, '.jpg'));
const fig = (f) => (f === 'tambahan' ? 'layar tambahan' : `Gambar ${f}`);
let figNo = 0;

function screens(list) {
  return list.map((s) => `
    <figure>
      <img src="${img(s.file)}" alt="${esc(s.caption)}">
      <figcaption><b>Gambar ${++figNo}.</b> ${esc(s.caption)} <span class="muted">(${fig(s.fig)} proposal)</span></figcaption>
    </figure>`).join('');
}

function dataTable(rows) {
  return `<table class="data"><thead><tr><th>Data</th><th>Isi / format</th><th>Sumber</th><th>Tabel</th><th>Saat ini</th></tr></thead><tbody>${rows.map(([d, isi, src, tbl, now, req]) => `
    <tr><td><b>${esc(d)}</b><br><span class="${req ? 'req' : 'opt'}">${req ? 'wajib' : 'opsional'}</span></td><td>${esc(isi)}</td><td>${esc(src)}</td><td><code>${esc(tbl)}</code></td><td class="${/perlu|ditambah/.test(now) ? 'warn' : ''}"><b>${esc(now)}</b></td></tr>`).join('')}</tbody></table>`;
}

function moduleSection(m, i) {
  const c = COLOR[m.color];
  return `
  <section class="module" style="--c:${c}">
    <header class="mod-head"><span class="badge">${m.code}</span><div><h2>${i + 2}. ${esc(m.name)}</h2><p class="muted">Acuan flowchart ${esc(m.fig)} · Aktor: ${esc(m.actors)}</p></div></header>
    <p class="lead">${esc(m.summary)}</p>
    <h3>${i + 2}.1 Alur langkah demi langkah</h3>
    <ol class="steps">${m.steps.map(([h, b]) => `<li><b>${esc(h)}</b><span>${esc(b)}</span></li>`).join('')}</ol>
    <h3>${i + 2}.2 Tampilan sistem</h3>
    <div class="shots">${screens(m.screens)}</div>
    <h3 class="break-avoid">${i + 2}.3 Data yang diperlukan</h3>
    ${dataTable(m.data)}
  </section>`;
}

const html = `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Penjabaran Alur Sistem SIFAK M1–M7</title>
<style>
  @page { size: A4; margin: 18mm 16mm 18mm 16mm; }
  * { box-sizing: border-box; }
  body { font-family: Calibri, Carlito, 'Segoe UI', Arial, sans-serif; color: #1B2329; font-size: 10.5pt; line-height: 1.45; margin: 0; }
  h1, h2, h3 { font-family: Cambria, Caladea, Georgia, serif; color: #0F2D33; margin: 0; }
  h2 { font-size: 18pt; } h3 { font-size: 12.5pt; margin: 14px 0 8px; }
  .muted { color: #5B6B70; font-size: 9.5pt; }
  .cover { height: 255mm; background: #0F2D33; color: #EEF5F4; padding: 30mm 18mm; display: flex; flex-direction: column; justify-content: flex-end; page-break-after: always; border-radius: 4px; }
  .cover h1 { color: #fff; font-size: 30pt; line-height: 1.15; }
  .cover p { font-size: 12.5pt; margin: 10px 0 0; } .cover .meta { color: #9FC2BD; font-size: 10.5pt; }
  .dots { display: flex; gap: 6px; margin-bottom: auto; } .dots span { width: 30px; height: 30px; border-radius: 50%; color: #fff; font-weight: bold; font-size: 9pt; display: grid; place-items: center; }
  section { page-break-before: always; }
  .mod-head { display: flex; gap: 12px; align-items: center; margin-bottom: 8px; }
  .badge { flex: none; width: 46px; height: 46px; border-radius: 50%; background: var(--c, #0F2D33); color: #fff; font-weight: bold; display: grid; place-items: center; font-size: 13pt; }
  .lead { font-size: 11.5pt; background: #EEF5F4; padding: 10px 12px; border-radius: 6px; }
  ol.steps { list-style: none; counter-reset: s; padding: 0; margin: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
  ol.steps li { counter-increment: s; background: #F6FAF9; border: 1px solid #D5E3E1; border-radius: 6px; padding: 8px 10px 8px 40px; position: relative; break-inside: avoid; }
  ol.steps li::before { content: counter(s); position: absolute; left: 10px; top: 8px; width: 22px; height: 22px; border-radius: 50%; background: var(--c, #0F2D33); color: #fff; font-weight: bold; font-size: 9.5pt; display: grid; place-items: center; }
  ol.steps li b { display: block; color: #0F2D33; } ol.steps li span { font-size: 9.5pt; color: #33444A; }
  figure { margin: 0 0 12px; break-inside: avoid; text-align: center; }
  figure img { max-width: 100%; max-height: 112mm; border: 1px solid #D5E3E1; border-radius: 4px; }
  figcaption { font-size: 9.5pt; margin-top: 4px; }
  table { width: 100%; border-collapse: collapse; font-size: 9pt; }
  th { background: #0F2D33; color: #fff; text-align: left; padding: 5px 6px; } td { border: 1px solid #D5E3E1; padding: 5px 6px; vertical-align: top; }
  tr { break-inside: avoid; } code { font-family: 'Courier New', monospace; font-size: 8pt; }
  .req { color: #DC2626; font-size: 8pt; } .opt { color: #5B6B70; font-size: 8pt; } .warn { color: #B45309; }
  .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
  .card { background: #F6FAF9; border: 1px solid #D5E3E1; border-radius: 6px; padding: 10px; }
  .stat b { display: block; font-family: Cambria, Caladea, serif; font-size: 24pt; color: #0E8A7B; }
  .break-avoid { break-after: avoid; }
  .flow { width: 100%; margin: 8px 0; }
</style></head><body>
<div class="cover">
  <div class="dots">${modules.map((m) => `<span style="background:${COLOR[m.color]}">${m.code}</span>`).join('')}</div>
  <h1>Penjabaran Alur Sistem SIFAK M1–M7</h1>
  <p>Sistem Informasi Fakultas multi-tenant — dari pendaftaran sidang hingga repositori tugas akhir.</p>
  <p class="meta">Disusun dari Proposal TA Revisi 41 (BPMN 4.1.4, flowchart Gambar 4.10–4.17) dan tangkapan layar asli sistem · ${date}</p>
</div>

<section style="page-break-before:auto">
  <h2>1. Pendahuluan</h2>
  <p>Dokumen ini menjabarkan alur tujuh modul SIFAK sesuai flowchart proposal. Setiap modul berisi ringkasan, langkah alur, tangkapan layar <b>asli dari sistem yang berjalan</b> (bukan mockup), dan daftar data yang diperlukan agar modul dapat dipakai. Tangkapan diambil dengan <code>scripts/qa/proposal-shots.cjs</code> pada tenant FASILKOM.</p>
  <h3>1.1 Keterkaitan modul</h3>
  <table><thead><tr><th>Dari</th><th>Ke</th><th>Yang dikirim</th></tr></thead><tbody>
    <tr><td>M4 KRS/KHS</td><td>M3 Monitoring</td><td>Event <code>KrsKhsStored</code>: IPK, SKS lulus → evaluasi risiko</td></tr>
    <tr><td>M4 KRS/KHS</td><td>M6 Profiling</td><td>Nilai per MK → skor CPL dan profil lulusan</td></tr>
    <tr><td>M5 Rumpun Ilmu</td><td>M4 / M1 / M7</td><td>Rekomendasi Top-N pengampu, penguji, dan pembimbing</td></tr>
    <tr><td>M7 Dokumen TA</td><td>M1 Sidang</td><td>Syarat <code>TA_READY</code> dan <code>TA_FINAL_DOCUMENT</code></td></tr>
    <tr><td>M1 Sidang</td><td>M7 / M3</td><td>Lulus sidang TA → dokumen final ke repositori; status sidang ke monitoring</td></tr>
    <tr><td>M2 Surat</td><td>—</td><td>Mandiri: profil pemohon + alur persetujuan tenant</td></tr>
  </tbody></table>
  <h3>1.2 Panel dan aktor</h3>
  <div class="grid">
    <div class="card"><b>Panel Pusat</b><br><span class="muted">Super Admin: tenant & konfigurasi global</span></div>
    <div class="card"><b>Panel Admin</b><br><span class="muted">Admin Fakultas/Prodi: verifikasi, jadwal, data master</span></div>
    <div class="card"><b>Panel Dosen</b><br><span class="muted">Penguji, pembimbing, Dosen PA</span></div>
    <div class="card"><b>Panel Mahasiswa</b><br><span class="muted">Sidang, surat, KRS/KHS, profil, TA (tampilan kartu)</span></div>
    <div class="card"><b>Panel Pimpinan</b><br><span class="muted">Kaprodi, Dekan, WD: persetujuan & dasbor</span></div>
    <div class="card"><b>Rektor / WR</b><br><span class="muted">Dasbor agregat lintas fakultas</span></div>
  </div>
</section>

${modules.map(moduleSection).join('')}

<section style="--c:#0284C7">
  <header class="mod-head"><span class="badge">MT</span><div><h2>9. ${esc(platform.title)}</h2></div></header>
  <p class="lead">${esc(platform.summary)}</p>
  <h3>9.1 Tampilan sistem</h3>
  <div class="shots">${screens(platform.screens)}</div>
  <h3 class="break-avoid">9.2 Data yang diperlukan</h3>
  ${dataTable(platform.data)}
</section>

<section>
  <h2>10. Kesiapan data</h2>
  <p>Jumlah baris di basis data tenant FASILKOM per ${date}:</p>
  <div class="grid">${stats.map(([v, l]) => `<div class="card stat"><b>${v}</b>${esc(l)}</div>`).join('')}</div>
  <h3>10.1 Data yang perlu dilengkapi sebelum uji coba nyata</h3>
  <table><thead><tr><th>Data</th><th>Saat ini</th><th>Tindakan</th></tr></thead><tbody>
    ${gaps.map(([h, now, b]) => `<tr><td><b>${esc(h)}</b></td><td class="warn"><b>${esc(now)}</b></td><td>${esc(b)}</td></tr>`).join('')}
  </tbody></table>
  <p>Templat pengisian (KRS/KHS, publikasi dosen, ruangan, mahasiswa) tersedia di <code>docs/penjabaran-alur/SIFAK_Kebutuhan_Data.xlsx</code> dan folder <code>docs/penjabaran-alur/templat-csv/</code>.</p>
  <h3>10.2 Batasan</h3>
  <ul>
    <li>Ekstraksi PDF hanya untuk PDF teks asli SIAKAD; PDF hasil pindai ditolak dengan pesan agar mengunggah CSV/XLSX.</li>
    <li>QR grafis pada surat membutuhkan <code>chillerlan/php-qrcode</code>; tanpa pustaka itu surat tetap memuat URL verifikasi.</li>
    <li>Kanal surel memakai adaptor placeholder pada <code>NotificationService::send()</code>.</li>
  </ul>
</section>
</body></html>`;

(async () => {
  const htmlPath = path.join(IMG, 'alur.html');
  fs.writeFileSync(htmlPath, html);
  const browser = await launch();
  const page = await browser.newPage();
  await page.goto('file://' + htmlPath, { waitUntil: 'load' });
  await page.pdf({
    path: OUT, format: 'A4', printBackground: true, preferCSSPageSize: true,
    displayHeaderFooter: true, headerTemplate: '<span></span>',
    footerTemplate: '<div style="width:100%;font-size:8px;color:#6B7A80;padding:0 16mm;display:flex;justify-content:space-between;font-family:Arial"><span>SIFAK · Penjabaran Alur M1–M7</span><span><span class="pageNumber"></span> / <span class="totalPages"></span></span></div>',
  });
  await browser.close();
  console.log('saved', OUT, `(${figNo} gambar)`);
})();
