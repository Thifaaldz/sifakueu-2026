// Menyusun Dokumentasi Alur Modul SIFAK dari content.cjs + screenshot + flowchart proposal.
//   node scripts/dokumentasi/build.cjs
// Hasil:
//   docs/dokumentasi-modul/README.md                              (Markdown, gambar relatif)
//   docs/dokumentasi-modul/SIFAK_Dokumentasi_Alur_Modul_M1-M7.pdf (A4, gabungan)
//   docs/dokumentasi-modul/per-modul/SIFAK_<kode>_<nama>.md|.pdf    (satu dokumen per modul)
const fs = require('fs');
const os = require('os');
const path = require('path');
const { execFileSync } = require('child_process');
const { launch, root } = require('../qa/lib.cjs');
const { date, accounts, modules, extra } = require('./content.cjs');

const DOC = path.join(root, 'docs', 'dokumentasi-modul');
const SHOTS = path.join(DOC, 'screenshots');
const FLOW = path.join(DOC, 'flowchart');
const PDF = path.join(DOC, 'SIFAK_Dokumentasi_Alur_Modul_M1-M7.pdf');
const TITLE = 'Dokumentasi Alur Modul SIFAK (M1–M7)';
const SOURCE = 'Proposal TA SIFAK Revisi 61, Bab 4 (Gambar 4.10–4.18)';
const PER = path.join(DOC, 'per-modul');
const slug = (m) => `SIFAK_${m.code}_${m.name.replace(/&/g, 'dan').replace(/[^A-Za-z0-9]+/g, '_').replace(/^_|_$/g, '')}`;
const modTitle = (m) => `Dokumentasi Alur ${m.code} — ${m.name}`;

const esc = (v) => String(v ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
const shotsOf = (m) => m.steps.flatMap((s) => s.shots);
const missing = [...modules.flatMap(shotsOf), ...extra].filter((s) => !fs.existsSync(path.join(SHOTS, `${s.id}.png`))).map((s) => s.id);

// ---------- Markdown ----------
function moduleMd(m, pre, h) {
  const L = [`**Acuan:** ${m.fig} · **Aktor:** ${m.actors}`, '', m.summary, ''];
  for (const [file, cap] of m.flowcharts) L.push(`![${cap}](${pre}flowchart/${file})`, `*${cap}*`, '');
  L.push(`${h} Langkah alur`, '');
  m.steps.forEach((s, i) => {
    L.push(`${h}# Langkah ${i + 1}. ${s.title}`, '', s.text, '');
    if (!s.shots.length) L.push('_Proses otomatis di sisi sistem (tanpa layar tersendiri)._', '');
    for (const sh of s.shots) L.push(`![${sh.caption}](${pre}screenshots/${sh.id}.png)`, `*${sh.id.toUpperCase()} — ${sh.caption}*`, '');
  });
  return L;
}

function moduleMarkdown(m) {
  // Struktur sama dengan PDF per modul: judul → ringkasan langkah → aktor & akun → flowchart → uraian langkah.
  const shotLink = (sh) => `[${sh.id.toUpperCase()}](#${sh.id})`;
  const L = [`# ${modTitle(m)}`, ''];
  L.push(`Penjabaran langkah demi langkah alur ${m.code} sesuai ${m.fig} ${SOURCE.replace(/ \(.*\)$/, '')}, disertai tangkapan layar sistem berjalan pada tenant demo **fasilkom.sifakueu.test**.`, '');
  L.push(`${date} · Versi cetak: [${slug(m)}.pdf](${slug(m)}.pdf) · Dokumen gabungan: [README](../README.md)`, '');
  L.push('## Ringkasan langkah', '', '| No. | Langkah | Screenshot |', '|---|---|---|');
  m.steps.forEach((s, i) => L.push(`| ${i + 1} | [${s.title.replaceAll('|', '\\|')}](#langkah-${i + 1}) | ${s.shots.length ? s.shots.map(shotLink).join(', ') : '_proses sistem_'} |`));
  L.push('', `> **Aktor:** ${m.actors}`, '');
  L.push('### Akun demo', '', 'Semua akun memakai kata sandi `password`.', '', '| Peran | Email | Panel |', '|---|---|---|');
  for (const [name, mail, panel] of Object.values(accounts)) L.push(`| ${name} | \`${mail}\` | ${panel} |`);
  L.push('', '---', '', `## ${m.code} — ${m.name}`, '');
  L.push(`> **Acuan:** ${m.fig} · **Aktor:** ${m.actors}`, '', m.summary, '');
  for (const [file, cap] of m.flowcharts) L.push(`![${cap}](../flowchart/${file})`, '', `*${cap}*`, '');
  m.steps.forEach((s, i) => {
    L.push('---', '', `<a id="langkah-${i + 1}"></a>`, '', `### Langkah ${i + 1}. ${s.title}`, '', s.text, '');
    if (!s.shots.length) L.push('_Proses otomatis di sisi sistem (tanpa layar tersendiri)._', '');
    for (const sh of s.shots) L.push(`<a id="${sh.id}"></a>`, '', `![${sh.caption}](../screenshots/${sh.id}.png)`, '', `*${sh.id.toUpperCase()} — ${sh.caption}*`, '');
  });
  return L.join('\n');
}

function markdown() {
  const L = [];
  L.push(`# ${TITLE}`, '');
  L.push(`Dokumen ini menjabarkan alur setiap modul SIFAK sesuai flowchart ${SOURCE}, beserta tangkapan layar sistem yang berjalan pada tenant demo **fasilkom.sifakueu.test**. Diperbarui ${date}.`, '');
  L.push('Versi cetak: [SIFAK_Dokumentasi_Alur_Modul_M1-M7.pdf](SIFAK_Dokumentasi_Alur_Modul_M1-M7.pdf)', '');
  L.push('## Daftar isi', '');
  for (const m of modules) L.push(`- [${m.code} — ${m.name}](#${m.code.toLowerCase()}) (${m.fig})`);
  L.push('- [Akun demo](#akun-demo)', '- [Membuat ulang dokumen ini](#membuat-ulang-dokumen-ini)', '');
  for (const m of modules) {
    L.push(`<a id="${m.code.toLowerCase()}"></a>`, '', `## ${m.code} — ${m.name}`, '');
    L.push(`Dokumen terpisah: [Markdown](per-modul/${slug(m)}.md) · [PDF](per-modul/${slug(m)}.pdf)`, '');
    L.push(...moduleMd(m, '', '###'));
  }
  L.push('## Tampilan mobile', '');
  for (const sh of extra) L.push(`<img src="screenshots/${sh.id}.png" alt="${sh.caption}" width="300">`, '', `*${sh.caption}*`, '');
  L.push('<a id="akun-demo"></a>', '', '## Akun demo', '', 'Semua akun memakai kata sandi `password`.', '');
  L.push('| Peran | Email | Panel |', '|---|---|---|');
  for (const [name, mail, panel] of Object.values(accounts)) L.push(`| ${name} | \`${mail}\` | ${panel} |`);
  L.push('');
  L.push('<a id="membuat-ulang-dokumen-ini"></a>', '', '## Membuat ulang dokumen ini', '');
  L.push('Isi teks dan daftar screenshot ada di satu sumber: `scripts/dokumentasi/content.cjs`.', '');
  L.push('```bash', '# 1. Siapkan state demo per fase lalu ambil screenshot', 'docker compose cp scripts/dokumentasi/stage.php php:/tmp/stage.php');
  L.push('for ph in base m1-confirm m1-change m7-consult; do', '  docker compose exec -T -e STAGE=$ph php php artisan tinker --execute "require \'/tmp/stage.php\';"', '  node scripts/dokumentasi/shots.cjs $ph', 'done', '');
  L.push('# 2. Susun README.md dan PDF', 'node scripts/dokumentasi/build.cjs', '```', '');
  L.push('Flowchart di folder `flowchart/` diekstrak langsung dari PDF proposal (`pdfimages`), bukan digambar ulang.', '');
  return L.join('\n');
}

// ---------- PDF ----------
function toJpegs(tmp) {
  const py = `
import sys, os
from PIL import Image
for src, dst in zip(sys.argv[1::2], sys.argv[2::2]):
    im = Image.open(src).convert('RGB')
    if im.width > 1700:
        im = im.resize((1700, round(im.height * 1700 / im.width)), Image.LANCZOS)
    im.save(dst, 'JPEG', quality=82, optimize=True, progressive=True)
`;
  const args = [];
  const map = {};
  const add = (key, src) => {
    if (!fs.existsSync(src)) return;
    const dst = path.join(tmp, key.replace(/[\\/]/g, '_') + '.jpg');
    args.push(src, dst);
    map[key] = dst;
  };
  for (const m of modules) for (const [f] of m.flowcharts) add(`flowchart/${f}`, path.join(FLOW, f));
  for (const sh of [...modules.flatMap(shotsOf), ...extra]) add(`screenshots/${sh.id}`, path.join(SHOTS, `${sh.id}.png`));
  execFileSync('python3', ['-c', py, ...args], { stdio: 'inherit' });
  return map;
}

function html(img, one = null) {
  const fig = (key, cap, cls = '') => (img[key]
    ? `<figure class="${cls}"><img src="file://${img[key]}"><figcaption>${esc(cap)}</figcaption></figure>`
    : `<p class="missing">[Screenshot belum tersedia: ${esc(cap)}]</p>`);
  const css = `
    @page { size: A4; }
    * { box-sizing: border-box; }
    body { font-family: 'Inter','Segoe UI',Arial,sans-serif; color:#0f172a; font-size:10pt; line-height:1.5; margin:0; }
    h1 { font-size:22pt; margin:0 0 4mm; } h2 { font-size:16pt; margin:0 0 2mm; }
    h3 { font-size:11.5pt; margin:5mm 0 1.5mm; break-after:avoid; }
    .cover { height:250mm; display:flex; flex-direction:column; justify-content:center; break-after:page; }
    .cover .band { height:4mm; width:60mm; background:#0E8A7B; margin-bottom:8mm; border-radius:2mm; }
    .muted { color:#475569; }
    table { width:100%; border-collapse:collapse; font-size:9pt; margin:3mm 0; }
    th,td { border:1px solid #cbd5e1; padding:1.5mm 2mm; text-align:left; vertical-align:top; } th { background:#f1f5f9; }
    .module { break-before:page; }
    .tag { display:inline-block; color:#fff; border-radius:1.5mm; padding:0.5mm 2.5mm; font-weight:700; font-size:10pt; margin-bottom:2mm; }
    .meta { font-size:9pt; color:#334155; background:#f8fafc; border-left:3px solid var(--c); padding:2mm 3mm; margin:2mm 0 3mm; }
    .step { break-inside:auto; }
    .keep { break-inside:avoid; }
    .num { display:inline-block; width:6mm; height:6mm; border-radius:3mm; background:var(--c); color:#fff; text-align:center; line-height:6mm; font-size:8.5pt; margin-right:2mm; }
    figure { margin:2mm 0 4mm; break-inside:avoid; text-align:center; }
    figure img { max-width:100%; max-height:205mm; border:1px solid #e2e8f0; border-radius:1.5mm; }
    figure.flow img { max-height:225mm; border:none; }
    figure.flow:last-of-type { break-after:page; }
    figure.mobile img { max-width:70mm; }
    figcaption { font-size:8.5pt; color:#475569; margin-top:1mm; font-style:italic; }
    .auto { font-size:9pt; color:#64748b; font-style:italic; }
    .missing { color:#b91c1c; font-size:9pt; }
    ol.toc { padding-left:5mm; } ol.toc li { margin:1mm 0; }
  `;
  const P = [];
  const section = (m) => {
    P.push(`<section class="module" style="--c:${m.color}"><span class="tag" style="background:${m.color}">${m.code}</span><h2>${esc(m.name)}</h2>`);
    P.push(`<div class="meta"><b>Acuan:</b> ${esc(m.fig)} &nbsp;·&nbsp; <b>Aktor:</b> ${esc(m.actors)}</div><p>${esc(m.summary)}</p>`);
    for (const [f, cap] of m.flowcharts) P.push(fig(`flowchart/${f}`, cap, 'flow'));
    m.steps.forEach((s, i) => {
      // Judul + teks + screenshot pertama disatukan agar judul tidak tertinggal di dasar halaman.
      P.push(`<div class="step"><div class="keep"><h3><span class="num">${i + 1}</span>Langkah ${i + 1}. ${esc(s.title)}</h3><p>${esc(s.text)}</p>`);
      if (!s.shots.length) P.push('<p class="auto">Proses otomatis di sisi sistem (tanpa layar tersendiri).</p>');
      s.shots.forEach((sh, j) => {
        P.push(fig(`screenshots/${sh.id}`, `${sh.id.toUpperCase()} — ${sh.caption}`));
        if (j === 0) P.push('</div>');
      });
      if (!s.shots.length) P.push('</div>');
      P.push('</div>');
    });
    P.push('</section>');
  };
  const accountTable = () => {
    P.push('<h2 style="margin-top:6mm">Akun demo</h2><p>Semua akun memakai kata sandi <code>password</code>.</p><table><tr><th>Peran</th><th>Email</th><th>Panel</th></tr>');
    for (const [n, mail, panel] of Object.values(accounts)) P.push(`<tr><td>${esc(n)}</td><td>${esc(mail)}</td><td>${esc(panel)}</td></tr>`);
    P.push('</table>');
  };
  if (one) {
    P.push(`<section class="cover"><div class="band" style="background:${one.color}"></div><h1>${esc(modTitle(one))}</h1>`);
    P.push(`<p class="muted">Penjabaran langkah demi langkah alur ${esc(one.code)} sesuai ${esc(one.fig)} ${esc(SOURCE.replace(/ \(.*\)$/, ''))}, disertai tangkapan layar sistem berjalan pada tenant demo fasilkom.sifakueu.test.</p>`);
    P.push(`<p class="muted">${esc(date)}</p></section>`);
    P.push(`<section style="--c:${one.color}"><h2>Ringkasan langkah</h2><table><tr><th>No.</th><th>Langkah</th><th>Screenshot</th></tr>`);
    one.steps.forEach((s, i) => P.push(`<tr><td>${i + 1}</td><td>${esc(s.title)}</td><td>${s.shots.length ? s.shots.map((x) => x.id.toUpperCase()).join(', ') : '<i>proses sistem</i>'}</td></tr>`));
    P.push(`</table><div class="meta"><b>Aktor:</b> ${esc(one.actors)}</div>`);
    accountTable();
    P.push('</section>');
    section(one);
  } else {
    P.push(`<section class="cover"><div class="band"></div><h1>${esc(TITLE)}</h1>`);
    P.push(`<p class="muted">Penjabaran alur sistem per modul sesuai flowchart ${esc(SOURCE)}, disertai tangkapan layar sistem berjalan pada tenant demo fasilkom.sifakueu.test.</p>`);
    P.push(`<p class="muted">${esc(date)}</p></section>`);
    P.push('<section><h2>Daftar isi</h2><ol class="toc">');
    for (const m of modules) P.push(`<li><b>${m.code}</b> — ${esc(m.name)} <span class="muted">(${esc(m.fig)})</span></li>`);
    P.push('<li>Tampilan mobile dan akun demo</li></ol>');
    P.push('<h2 style="margin-top:8mm">Cara membaca</h2><p>Setiap modul diawali flowchart asli dari proposal, lalu langkah-langkahnya dijabarkan berurutan mengikuti flowchart. Setiap langkah disertai tangkapan layar dari peran yang menjalankannya. Langkah yang sepenuhnya otomatis (tanpa layar) ditandai sebagai proses sistem.</p>');
    P.push('<table><tr><th>Kode</th><th>Modul</th><th>Aktor</th></tr>');
    for (const m of modules) P.push(`<tr><td><b>${m.code}</b></td><td>${esc(m.name)}</td><td>${esc(m.actors)}</td></tr>`);
    P.push('</table></section>');
    for (const m of modules) section(m);
    P.push('<section class="module" style="--c:#0f172a"><h2>Tampilan mobile</h2>');
    for (const sh of extra) P.push(fig(`screenshots/${sh.id}`, sh.caption, 'mobile'));
    accountTable();
    P.push('</section>');
  }
  return `<!doctype html><html lang="id"><head><meta charset="utf-8"><style>${css}</style></head><body>${P.join('\n')}</body></html>`;
}

async function renderPdf(browser, img, tmp, htmlStr, out, title) {
  const file = path.join(tmp, 'doc.html');
  fs.writeFileSync(file, htmlStr);
  const page = await browser.newPage();
  await page.goto(`file://${file}`, { waitUntil: 'load', timeout: 300000 });
  await page.pdf({
    path: out,
    format: 'A4',
    printBackground: true,
    displayHeaderFooter: true,
    headerTemplate: `<div style="font-size:7pt;color:#64748b;width:100%;padding:0 14mm;display:flex;justify-content:space-between"><span>SIFAK — ${esc(title)}</span><span>${esc(date)}</span></div>`,
    footerTemplate: '<div style="font-size:7pt;color:#64748b;width:100%;text-align:center">Halaman <span class="pageNumber"></span> / <span class="totalPages"></span></div>',
    margin: { top: '15mm', bottom: '16mm', left: '14mm', right: '14mm' },
  });
  await page.close();
  console.log('PDF:', path.relative(root, out), (fs.statSync(out).size / 1048576).toFixed(1) + ' MB');
}

(async () => {
  fs.writeFileSync(path.join(DOC, 'README.md'), markdown());
  console.log('README.md ditulis');
  fs.mkdirSync(PER, { recursive: true });
  for (const m of modules) fs.writeFileSync(path.join(PER, `${slug(m)}.md`), moduleMarkdown(m));
  console.log(`per-modul/*.md ditulis (${modules.length})`);

  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'sifak-dok-'));
  const img = toJpegs(tmp);
  const browser = await launch();
  await renderPdf(browser, img, tmp, html(img), PDF, TITLE);
  for (const m of modules) await renderPdf(browser, img, tmp, html(img, m), path.join(PER, `${slug(m)}.pdf`), modTitle(m));
  await browser.close();
  fs.rmSync(tmp, { recursive: true, force: true });
  if (missing.length) console.log('Screenshot belum ada:', missing.join(', '));
})();
