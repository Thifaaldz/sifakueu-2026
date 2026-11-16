// Menyusun manual guide PDF — satu file per modul — dari hasil skrip mt, m1..m7 dan login-pages.
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { outDir, shotDir, dataDir, accounts, launch, display } = require('./lib.cjs');

const pdfDir = path.join(outDir, 'pdf');
const jpgDir = path.join(outDir, 'tmp', 'jpg');
fs.mkdirSync(pdfDir, { recursive: true });
fs.mkdirSync(jpgDir, { recursive: true });

const MODULES = ['mt', 'm1', 'm2', 'm3', 'm4', 'm5', 'm6', 'm7'];
const SLUG = { mt: 'MT_Platform_Multi_Tenant', m1: 'M1_Sidang_Sempro_TA', m2: 'M2_Surat_Menyurat', m3: 'M3_Monitoring_Alert', m4: 'M4_KRS_Penjadwalan', m5: 'M5_Profiling_Dosen', m6: 'M6_Profiling_Mahasiswa', m7: 'M7_Dokumen_TA_Repositori' };
const ROLE_LABEL = Object.fromEntries(Object.entries(accounts).map(([k, a]) => [k, a.name]));
ROLE_LABEL.publik = 'Publik (tanpa login)';
const PANEL_NAME = { admin: 'Panel Admin', dosen: 'Panel Dosen', mahasiswa: 'Panel Mahasiswa', pimpinan: 'Panel Pimpinan' };
const LOGIN_PANEL = { 'central-admin': ['superadmin'], 'tenant-admin': ['admin_fakultas', 'admin_prodi', 'admin_teknik'], 'tenant-dosen': ['dosen'], 'tenant-mahasiswa': ['mahasiswa', 'mahasiswa_demo', 'mahasiswa_demo2'], 'tenant-pimpinan': ['kaprodi', 'dekan', 'wd', 'kbk', 'lpm', 'baak', 'kalab'] };
const today = '13 Oktober 2026';
// Label cadangan untuk field dialog yang tidak terbaca labelnya.
const FIELD_LABEL = { note: 'Note (catatan)', summary: 'Ringkasan revisi', justification: 'Justifikasi', reason: 'Alasan', to_role: 'Eskalasi ke', action_type: 'Jenis tindak lanjut', penawaran_mata_kuliah_id: 'Mata kuliah' };

const esc = (v) => String(v ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');

// PNG -> JPEG (lebar maks 1800px) agar PDF tetap tajam tapi ukurannya wajar.
function convertImages() {
  const py = `
import sys, os, json
from PIL import Image
src, dst = sys.argv[1], sys.argv[2]
dims = {}
for name in sorted(os.listdir(src)):
    if not name.endswith('.png'): continue
    out = os.path.join(dst, name[:-4] + '.jpg')
    if not (os.path.exists(out) and os.path.getmtime(out) >= os.path.getmtime(os.path.join(src, name))):
        im = Image.open(os.path.join(src, name)).convert('RGB')
        if im.width > 1800:
            im = im.resize((1800, round(im.height * 1800 / im.width)), Image.LANCZOS)
        im.save(out, 'JPEG', quality=84, optimize=True, progressive=True)
    with Image.open(out) as im:
        dims[name] = [im.width, im.height]
json.dump(dims, open(os.path.join(dst, 'dims.json'), 'w'))
`;
  execFileSync('python3', ['-I', '-c', py, shotDir, jpgDir], { stdio: 'inherit' });
}

let DIMS = {};
const isTall = (png) => { const d = DIMS[png]; return d && d[1] / d[0] > 0.7; };
const img = (png) => `file://${path.join(jpgDir, png.replace(/\.png$/, '.jpg'))}`;

const css = `
@page { size: A4; margin: 14mm 13mm 16mm; }
* { box-sizing: border-box; }
:root { --ink:#0f172a; --muted:#475569; --line:#dbe3ee; --brand:#0f766e; --brand2:#0369a1; --soft:#f1f7f9; }
body { margin:0; font-family: "Inter","Segoe UI",system-ui,sans-serif; color:var(--ink); font-size:10.5pt; line-height:1.5; }
h1 { font-size:22pt; margin:0 0 6pt; line-height:1.15; }
h2 { font-size:15pt; margin:14pt 0 6pt; color:var(--brand); }
h3 { font-size:12pt; margin:10pt 0 4pt; }
p { margin:0 0 6pt; }
code { background:#eef2f7; padding:0 3pt; border-radius:2pt; font-size:9pt; }
.page-break { break-before: page; }
.cover { height: 255mm; display:flex; flex-direction:column; justify-content:center; padding: 0 8mm; background: linear-gradient(160deg,#ecfeff 0%,#f8fafc 55%,#eef2ff 100%); border-radius:6mm; }
.cover .eyebrow { color:var(--brand2); font-weight:800; letter-spacing:.12em; text-transform:uppercase; font-size:10pt; }
.cover h1 { font-size:30pt; margin:6pt 0 10pt; }
.cover .sub { font-size:12.5pt; color:var(--muted); max-width:160mm; }
.cover .meta { margin-top:16mm; display:grid; grid-template-columns: 1fr 1fr; gap:4mm; max-width:165mm; }
.cover .meta div { background:#fff; border:1px solid var(--line); border-radius:3mm; padding:3mm 4mm; font-size:9.5pt; }
.cover .meta b { display:block; color:var(--muted); font-size:8pt; text-transform:uppercase; letter-spacing:.06em; }
table { width:100%; border-collapse:collapse; font-size:9pt; margin:4pt 0 8pt; }
th, td { border:1px solid var(--line); padding:4pt 5pt; vertical-align:top; text-align:left; }
th { background:var(--soft); font-weight:700; }
tr { break-inside: avoid; }
.badge { display:inline-block; padding:1pt 6pt; border-radius:8pt; font-size:8pt; font-weight:700; white-space:nowrap; }
.role { background:#e0f2fe; color:#075985; }
.box { border:1px solid var(--line); background:var(--soft); border-radius:3mm; padding:3mm 4mm; margin:4pt 0 8pt; }
.warn { border-color:#fcd34d; background:#fffbeb; }
.mod-head { border-left:5px solid var(--brand); padding-left:4mm; margin-bottom:6pt; }
.mod-head .code { color:var(--brand2); font-weight:800; font-size:11pt; letter-spacing:.06em; }
.part { break-before: page; background:var(--brand); color:#fff; border-radius:3mm; padding:3mm 4mm; margin-bottom:4mm; }
.part b { font-size:12.5pt; } .part div { font-size:9.5pt; opacity:.9; }
.step { break-inside: avoid; border:1px solid var(--line); border-radius:3mm; padding:3mm 3.5mm; margin:0 0 4mm; }
.step-h { display:flex; gap:3mm; align-items:baseline; flex-wrap:wrap; }
.step-n { background:var(--brand); color:#fff; border-radius:3mm; min-width:9mm; padding:0 2mm; height:7mm; display:inline-flex; align-items:center; justify-content:center; font-weight:800; font-size:9pt; }
.step-t { font-weight:700; font-size:10.5pt; }
.step-d { font-size:9.5pt; margin:2pt 0 3pt; }
.step .url { font-size:8pt; color:var(--muted); margin:0 0 3pt; word-break:break-all; }
.step .notif { font-size:9pt; border-left:3px solid #16a34a; background:#f0fdf4; padding:2pt 5pt; margin:0 0 4pt; }
.step .fields { margin:2pt 0 4pt; }
.step img, .shot { width:100%; max-height:112mm; object-fit:contain; object-position:left top; border:1px solid #cbd5e1; border-radius:2mm; display:block; }
.step.tall img { max-height:200mm; }
.toc li { margin:2pt 0; }
ol, ul { margin:2pt 0 6pt 14pt; padding:0; }
.small { font-size:8.5pt; color:var(--muted); }
.grid2 { display:grid; grid-template-columns: 1fr 1fr; gap:4mm; }
.grid2 .step img { max-height:60mm; }
`;

function cover(m) {
  return `<section class="cover">
    <div class="eyebrow">SIFAK — Manual Guide · Modul ${esc(m.code)}</div>
    <h1>${esc(m.title)}</h1>
    <div class="sub">${esc(m.purpose)}</div>
    <div class="meta">
      <div><b>Alamat login</b>${m.id === 'mt' ? 'https://sifakueu.test/admin (Super Admin)' : 'https://ueu.sifakueu.test/&lt;panel&gt;/login'}</div>
      <div><b>Versi manual</b>3.0 — ${today}</div>
      <div><b>Pengguna modul</b>${esc(m.actors.join(', '))}</div>
      <div><b>Jumlah langkah</b>${m.steps.length} langkah, semuanya dengan screenshot</div>
    </div>
  </section>`;
}

function toc(m, parts) {
  return `<section class="page-break"><h2 style="margin-top:0">Daftar Isi</h2><ol class="toc">
    <li>Tentang modul ini</li>
    <li>Di mana login? (alamat, akun, cara login & logout)</li>
    <li>Langkah demi langkah
      <ol>${parts.map((p) => `<li>${esc(p.label)} — langkah ${p.steps[0].n}–${p.steps[p.steps.length - 1].n}</li>`).join('')}</ol>
    </li>
    <li>Masalah yang sering terjadi</li></ol>
    <div class="box"><b>Cara membaca manual:</b> setiap langkah memiliki nomor, judul, akun yang mengerjakan (label biru), penjelasan apa yang harus dilakukan, dan screenshot. <b>Kotak merah</b> pada screenshot menandai tombol/menu yang harus diklik. Bila langkah berisi isian form, nilai yang diisi ditampilkan pada tabel <i>Field / Isian / Cara</i>. Notifikasi yang muncul setelah tombol diklik ditampilkan pada kotak hijau.</div>
  </section>`;
}

function about(m) {
  return `<section class="page-break"><div class="mod-head"><div class="code">1. TENTANG MODUL</div><h1>${esc(m.code)} — ${esc(m.title)}</h1></div>
    <p>${esc(m.purpose)}</p>
    <h3>Siapa yang memakai modul ini</h3>
    <table><tr><th>Akun / Role</th><th>Panel</th><th>Peran dalam alur</th></tr>
    ${m.roles.map((k) => `<tr><td>${esc(ROLE_LABEL[k])}</td><td>${esc(PANEL_NAME[accounts[k].panel])}</td><td>${esc(m.steps.filter((s) => s.role === k).length)} langkah</td></tr>`).join('')}
    </table>
    <h3>Contoh kasus yang dipraktikkan di manual ini</h3>
    <div class="box">${esc(m.testCase)}</div>
  </section>`;
}

function loginSection(m, loginData) {
  const roleRows = m.roles.map((k) => {
    const a = accounts[k];
    return `<tr><td><b>${esc(a.name)}</b></td><td>${esc(PANEL_NAME[a.panel])}</td><td>${esc(display(`${a.base}/${a.panel}/login`))}</td><td>${esc(a.email)}</td><td>${esc(a.password || 'password')}</td></tr>`;
  }).join('');
  const panelsUsed = loginData.panels.filter((p) => LOGIN_PANEL[p.id].some((k) => m.roles.includes(k)));
  const shots = panelsUsed.map((p) => `<div class="step"><div class="step-h"><span class="step-t">${esc(p.title)}</span></div>
      <div class="url">${esc(p.url)}</div>
      <p class="small">Dipakai oleh: ${esc(LOGIN_PANEL[p.id].filter((k) => accounts[k] && (!accounts[k].qaOnly || m.roles.includes(k))).map((k) => ROLE_LABEL[k]).join(', '))}</p>
      <img src="${img(p.file)}"></div>`).join('');
  const isCentral = m.roles.includes('superadmin');
  return `<section class="page-break"><div class="mod-head"><div class="code">2. DI MANA LOGIN?</div><h1>Alamat & Akun Login</h1></div>
    <p>SIFAK adalah aplikasi web multi-fakultas (multi-tenant). Tidak ada aplikasi yang perlu dipasang: cukup buka <b>browser</b> (Chrome/Firefox/Edge) dan ketik alamat login sesuai jenis akun Anda.</p>
    <table><tr><th style="width:24%">Jenis akun</th><th>Alamat (URL) login</th></tr>
      <tr><td><b>Super Admin</b> (pengelola platform)</td><td><code>https://sifakueu.test/admin</code> — domain pusat, tanpa nama fakultas.</td></tr>
      <tr><td><b>Admin Universitas, Admin Fakultas / TU, Admin Prodi</b></td><td><code>https://ueu.sifakueu.test/admin</code></td></tr>
      <tr><td><b>Dosen</b> (PA, pembimbing, penguji)</td><td><code>https://ueu.sifakueu.test/dosen</code></td></tr>
      <tr><td><b>Mahasiswa</b></td><td><code>https://ueu.sifakueu.test/mahasiswa</code></td></tr>
      <tr><td><b>Pimpinan</b> (Kaprodi, Dekan, WD, KBK, LPM, BAAK, Kepala Lab)</td><td><code>https://ueu.sifakueu.test/pimpinan</code></td></tr>
    </table>
    <p class="small">Bagian depan alamat adalah <b>slug universitas</b> (tenant): Universitas Esa Unggul memakai <code>ueu.sifakueu.test</code>; universitas lain memakai slug-nya sendiri. Fakultas (mis. FASILKOM) dan prodi (Teknik Informatika, Sistem Informasi) berada di dalam tenant yang sama dan datanya dipisah sesuai unit akun. Bagian belakang (<code>/admin</code>, <code>/dosen</code>, <code>/mahasiswa</code>, <code>/pimpinan</code>) adalah panel sesuai peran. Login di panel yang salah akan ditolak walaupun email & password benar.</p>
    <h3>Akun yang dipakai pada modul ini</h3>
    <table><tr><th>Akun</th><th>Panel</th><th>URL login</th><th>Email</th><th>Password</th></tr>${roleRows}</table>
    <p class="small">Akun di atas adalah akun contoh hasil seeder lingkungan lokal${isCentral ? '' : ' (Rina/Budi Demo QA dibuat oleh <code>php artisan db:seed --class=QaDemoSeeder</code>)'}. Di lingkungan produksi gunakan akun masing-masing.</p>
    <h3>Cara login</h3>
    <ol>
      <li>Buka browser, ketik alamat login sesuai tabel di atas pada address bar, lalu tekan Enter.</li>
      <li>Isi <b>Alamat email</b> dan <b>Kata sandi</b>. Centang <i>Ingat saya</i> bila memakai komputer pribadi.</li>
      <li>Klik tombol <b>Masuk</b>. Bila berhasil, Anda masuk ke <b>Beranda</b> panel; menu modul ada di sidebar kiri.</li>
      <li>Untuk keluar: klik <b>avatar</b> di pojok kanan atas lalu pilih <b>${esc(loginData.logout?.label || 'Keluar')}</b>.</li>
    </ol>
    <p class="small">Screenshot login lengkap untuk setiap akun juga ada di langkah-langkah modul (langkah "Buka halaman login …", "Isi email & password …", dan "Beranda … setelah login").</p>
    <h3>Tampilan halaman login yang dipakai modul ini</h3>
    ${shots}
    <div class="grid2">
      ${loginData.error ? `<div class="step"><div class="step-t">Jika email / password salah</div><p class="small">Muncul pesan merah "Kredensial yang diberikan tidak dapat ditemukan." Periksa kembali email, password, dan pastikan panel (URL) sudah benar.</p><img src="${img(loginData.error.file)}"></div>` : ''}
      ${loginData.logout ? `<div class="step"><div class="step-t">Cara logout</div><p class="small">Klik avatar di pojok kanan atas, lalu klik "${esc(loginData.logout.label)}" (kotak merah).</p><img src="${img(loginData.logout.file)}"></div>` : ''}
    </div>
  </section>`;
}

// Kelompokkan langkah berurutan per akun agar alur antar-role jelas.
function partsOf(m) {
  const parts = [];
  for (const s of m.steps) {
    const last = parts[parts.length - 1];
    if (!last || last.role !== s.role) parts.push({ role: s.role, steps: [s] });
    else last.steps.push(s);
  }
  parts.forEach((p, i) => { p.label = `Bagian ${String.fromCharCode(65 + i)}: ${ROLE_LABEL[p.role] || p.role}`; });
  return parts;
}

function stepHtml(s) {
  const tall = isTall(s.file) ? ' tall' : '';
  const fields = s.fields?.length ? `<table class="fields"><tr><th style="width:32%">Field</th><th>Isian</th><th style="width:14%">Cara</th></tr>${s.fields.map((f) => `<tr><td>${esc(FIELD_LABEL[f[0]] || f[0])}</td><td>${esc(f[1])}</td><td>${esc(f[2])}</td></tr>`).join('')}</table>` : '';
  const notif = s.notif?.length ? `<div class="notif"><b>Notifikasi yang muncul:</b> ${s.notif.map(esc).join(' · ')}</div>` : '';
  return `<div class="step${tall}"><div class="step-h"><span class="step-n">${s.n}</span><span class="step-t">${esc(s.title)}</span><span class="badge role">${esc(ROLE_LABEL[s.role] || s.role || '')}</span></div>
    <div class="step-d">${esc(s.desc)}</div>
    <div class="url">Halaman: ${esc(s.url)}</div>
    ${fields}${notif}<img src="${img(s.file)}"></div>`;
}

function stepsSection(m, parts) {
  return `<section class="page-break"><div class="mod-head"><div class="code">3. LANGKAH DEMI LANGKAH</div><h1>Menjalankan ${esc(m.code)} dari awal sampai selesai</h1></div>
    <p>Alur dibagi per akun. Setiap kali berganti akun, login dengan akun tersebut (lihat bab 2) atau gunakan browser/tab penyamaran terpisah agar beberapa akun dapat terbuka bersamaan.</p>
    <table><tr><th>Bagian</th><th>Akun</th><th>Langkah</th><th>Isi</th></tr>
    ${parts.map((p) => `<tr><td>${esc(p.label.split(':')[0])}</td><td>${esc(ROLE_LABEL[p.role] || p.role)}</td><td>${p.steps[0].n}–${p.steps[p.steps.length - 1].n}</td><td>${esc(p.steps.filter((s) => !s.login && !/^Beralih|^Buka menu|^Dialog|^Hasil|^Form/.test(s.title)).slice(0, 3).map((s) => s.title).join('; '))}</td></tr>`).join('')}
    </table></section>
    ${parts.map((p) => `<div class="part"><b>${esc(p.label)}</b><div>Langkah ${p.steps[0].n}–${p.steps[p.steps.length - 1].n} · login di ${esc(display(`${accounts[p.role]?.base || ''}/${accounts[p.role]?.panel || ''}`))}</div></div>${p.steps.map(stepHtml).join('')}`).join('')}`;
}

function troubleshooting() {
  return `<section class="page-break"><div class="mod-head"><div class="code">4. MASALAH YANG SERING TERJADI</div><h1>Troubleshooting</h1></div>
    <table><tr><th style="width:34%">Gejala</th><th>Penyebab & solusi</th></tr>
      <tr><td>Browser menampilkan <code>DNS_PROBE_FINISHED_NXDOMAIN</code></td><td>Domain lokal belum terdaftar. Jalankan <code>./scripts/sifak-local-setup.sh</code> (atau tambahkan <code>127.0.0.1 sifakueu.test</code> dan <code>127.0.0.1 ueu.sifakueu.test</code> ke <code>/etc/hosts</code>), lalu buka ulang browser.</td></tr>
      <tr><td>"Kredensial yang diberikan tidak dapat ditemukan."</td><td>Email/password salah atau login di panel yang salah (mis. akun mahasiswa di <code>/admin</code>). Cek tabel akun pada bab 2.</td></tr>
      <tr><td>"Terlalu banyak percobaan login"</td><td>Batas 5 kali percobaan per menit. Tunggu sekitar 1 menit lalu coba lagi.</td></tr>
      <tr><td>Peringatan sertifikat / "Your connection is not private"</td><td>Sertifikat lokal belum dipercaya browser. Jalankan <code>./scripts/sifak-local-setup.sh</code> (membuat sertifikat mkcert) lalu restart browser.</td></tr>
      <tr><td>Menu yang disebut di manual tidak muncul di sidebar</td><td>Menu tampil sesuai hak akses role. Pastikan login dengan akun yang tertera pada label biru setiap langkah.</td></tr>
      <tr><td>Halaman 403 "Tenant sedang tidak aktif"</td><td>Tenant fakultas dinonaktifkan oleh Super Admin. Minta Super Admin mengaktifkan kembali (Modul MT).</td></tr>
      <tr><td>Tombol aksi pada baris tabel tidak ada</td><td>Tombol hanya muncul pada status tertentu (mis. "Submit" hanya untuk status draft). Ikuti urutan langkah pada manual.</td></tr>
    </table>
    <h3>Menjalankan aplikasi secara lokal</h3>
    <ol><li><code>docker compose up -d --build</code></li><li><code>./scripts/sifak-local-setup.sh</code> (SSL lokal + /etc/hosts)</li><li>Data contoh manual: <code>docker compose exec php php artisan db:seed --class=QaDemoSeeder</code></li></ol>
  </section>`;
}

function html(body, title) {
  return `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>${esc(title)}</title><style>${css}</style></head><body>${body}</body></html>`;
}

async function print(browser, content, file, title) {
  const page = await browser.newPage();
  const tmpHtml = path.join(outDir, 'tmp', `${path.basename(file, '.pdf')}.html`);
  fs.writeFileSync(tmpHtml, html(content, title));
  await page.goto(`file://${tmpHtml}`, { waitUntil: 'load', timeout: 300000 });
  await page.waitForTimeout(500);
  await page.pdf({
    path: file,
    format: 'A4',
    printBackground: true,
    displayHeaderFooter: true,
    headerTemplate: `<div style="font-size:7pt;color:#64748b;width:100%;padding:0 13mm;display:flex;justify-content:space-between"><span>SIFAK — ${esc(title)}</span><span>${today}</span></div>`,
    footerTemplate: '<div style="font-size:7pt;color:#64748b;width:100%;text-align:center">Halaman <span class="pageNumber"></span> / <span class="totalPages"></span></div>',
    margin: { top: '14mm', bottom: '16mm', left: '13mm', right: '13mm' },
  });
  await page.close();
  fs.unlinkSync(tmpHtml);
  console.log(`PDF: ${path.relative(process.cwd(), file)} (${(fs.statSync(file).size / 1048576).toFixed(1)} MB)`);
}

(async () => {
  convertImages();
  DIMS = JSON.parse(fs.readFileSync(path.join(jpgDir, 'dims.json'), 'utf8'));
  const loginData = JSON.parse(fs.readFileSync(path.join(dataDir, 'login.json'), 'utf8'));
  const only = process.argv.slice(2);
  const browser = await launch();
  try {
    for (const id of only.length ? only : MODULES) {
      const m = JSON.parse(fs.readFileSync(path.join(dataDir, `${id}.json`), 'utf8'));
      if (m.issues.length) console.warn(`PERINGATAN ${id}: ${m.issues.length} masalah saat menjalankan alur`, m.issues);
      const parts = partsOf(m);
      const body = cover(m) + toc(m, parts) + about(m) + loginSection(m, loginData) + stepsSection(m, parts) + troubleshooting();
      await print(browser, body, path.join(pdfDir, `SIFAK_Manual_${SLUG[id]}.pdf`), `Manual ${m.code} — ${m.title}`);
    }
  } finally {
    await browser.close();
  }
})();
