// Menyusun PPT penjabaran alur SIFAK M1–M7 dari scripts/alur/content.cjs dan screenshot sistem.
// Jalankan: NODE_PATH=<folder node_modules berisi pptxgenjs> node scripts/alur/build-pptx.cjs
// Prasyarat: JPEG di docs/penjabaran-alur/.img (dibuat oleh scripts/alur/prepare-images.py).
const path = require('path');
const fs = require('fs');
const pptxgen = require('pptxgenjs');
const { modules, platform, stats, gaps, date } = require('./content.cjs');

const ROOT = path.resolve(__dirname, '..', '..');
const OUT_DIR = path.join(ROOT, 'docs', 'penjabaran-alur');
const IMG = path.join(OUT_DIR, '.img');
const DIMS = JSON.parse(fs.readFileSync(path.join(IMG, 'dims.json'), 'utf8'));
const OUT = path.join(OUT_DIR, 'SIFAK_Penjabaran_Alur_M1-M7.pptx');
const applyThemePath = process.env.APPLY_THEME;

const THEME = {
  name: 'SIFAK',
  headFontFace: 'Cambria',
  bodyFontFace: 'Calibri',
  colors: {
    dk1: '1B2329', lt1: 'FFFFFF', dk2: '0F2D33', lt2: 'EEF5F4',
    accent1: '0E8A7B', accent2: '0284C7', accent3: 'D97706', accent4: 'DC2626', accent5: '7C3AED', accent6: '059669',
    hlink: '0284C7', folHlink: '7C3AED',
  },
};
const HEX = THEME.colors;

const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE'; // 13.333 x 7.5
pres.title = 'Penjabaran Alur Sistem SIFAK M1–M7';
pres.author = 'Thifaaldz';
pres.theme = { headFontFace: THEME.headFontFace, bodyFontFace: THEME.bodyFontFace };
const C = pres.SchemeColor;
const W = 13.333;
const MX = 0.6;

// ---------- Layouts ----------
pres.defineSlideMaster({
  title: 'JUDUL_GELAP',
  background: { color: C.text2 },
  objects: [
    { placeholder: { options: { name: 'title', type: 'title', x: MX, y: 2.2, w: 12.1, h: 1.9, fontSize: 40, bold: true, color: C.background1, valign: 'bottom', align: 'left', margin: 0 }, text: '' } },
    { placeholder: { options: { name: 'body', type: 'body', x: MX, y: 4.35, w: 10.5, h: 1.4, fontSize: 18, color: C.background2, valign: 'top', margin: 0 }, text: '' } },
  ],
});
pres.defineSlideMaster({
  title: 'KONTEN',
  background: { color: C.background1 },
  margin: [0.5, MX, 0.7, MX],
  objects: [
    { placeholder: { options: { name: 'title', type: 'title', x: MX, y: 0.35, w: 11.4, h: 0.85, fontSize: 30, bold: true, color: C.text2, valign: 'middle', align: 'left', margin: 0 }, text: '' } },
    { text: { text: 'SIFAK · Penjabaran Alur M1–M7', options: { x: MX, y: 7.0, w: 6, h: 0.3, fontSize: 10, color: '6B7A80', margin: 0 } } },
  ],
  slideNumber: { x: 12.2, y: 7.0, w: 0.55, h: 0.3, fontSize: 10, color: '6B7A80', align: 'right' },
});
pres.defineSlideMaster({
  title: 'MODUL',
  background: { color: C.background1 },
  objects: [
    { rect: { x: 0, y: 0, w: 4.4, h: 7.5, fill: { color: C.text2 } } },
    { placeholder: { options: { name: 'title', type: 'title', x: MX, y: 2.05, w: 3.4, h: 1.5, fontSize: 30, bold: true, color: C.background1, valign: 'top', margin: 0 }, text: '' } },
    { placeholder: { options: { name: 'body', type: 'body', x: MX, y: 3.75, w: 3.4, h: 3.0, fontSize: 14, color: C.background2, valign: 'top', margin: 0 }, text: '' } },
  ],
  slideNumber: { x: 12.2, y: 7.0, w: 0.55, h: 0.3, fontSize: 10, color: '6B7A80', align: 'right' },
});

let n = 0;
const id = (p) => `${p}-${++n}`;
const tb = (o) => ({ isTextBox: true, margin: 0, ...o, objectName: o.objectName || id('teks') });

// ---------- Helpers ----------
function screenshot(slide, file, x, y, maxW, maxH) {
  const rel = file;
  const [iw, ih] = DIMS[rel];
  const r = Math.min(maxW / iw, maxH / ih);
  const w = iw * r, h = ih * r;
  const ix = x + (maxW - w) / 2, iy = y;
  slide.addShape(pres.shapes.RECTANGLE, {
    x: ix - 0.04, y: iy - 0.04, w: w + 0.08, h: h + 0.08, fill: { color: C.background2 }, line: { color: 'D5E3E1', width: 0.75 },
    shadow: { type: 'outer', color: '0F2D33', opacity: 0.18, blur: 8, offset: 2, angle: 90 }, objectName: id('bingkai'),
  });
  slide.addImage({ path: path.join(IMG, rel.replace(/\.png$/, '.jpg')), x: ix, y: iy, w, h, altText: path.basename(rel, '.png').replaceAll('_', ' '), objectName: id('screenshot') });
  return { x: ix, y: iy, w, h };
}

function numberDot(slide, num, x, y, color, size = 0.42) {
  slide.addShape(pres.shapes.OVAL, { x, y, w: size, h: size, fill: { color }, line: { color, width: 0 }, objectName: id('nomor') });
  slide.addText(String(num), tb({ x, y, w: size, h: size, fontSize: 14, bold: true, color: C.background1, align: 'center', valign: 'middle' }));
}

const figLabel = (fig) => (fig === 'tambahan' ? 'Layar tambahan' : `Gambar ${fig}`);

// ---------- 1. Judul ----------
pres.addSection({ title: 'Pembuka' });
let s = pres.addSlide({ masterName: 'JUDUL_GELAP', sectionTitle: 'Pembuka' });
s.addText('Penjabaran Alur Sistem SIFAK M1–M7', { placeholder: 'title' });
s.addText([
  { text: 'Sistem Informasi Fakultas multi-tenant — dari pendaftaran sidang hingga repositori TA', options: { breakLine: true } },
  { text: `Disusun dari Proposal TA Revisi 41 dan tangkapan layar asli sistem · ${date}`, options: { fontSize: 14, color: '9FC2BD' } },
], { placeholder: 'body' });
modules.forEach((m, i) => {
  s.addShape(pres.shapes.OVAL, { x: MX + i * 0.62, y: 1.2, w: 0.48, h: 0.48, fill: { color: C[m.color] }, line: { color: C[m.color], width: 0 }, objectName: id('modul-dot') });
  s.addText(m.code, tb({ x: MX + i * 0.62, y: 1.2, w: 0.48, h: 0.48, fontSize: 12, bold: true, color: C.background1, align: 'center', valign: 'middle' }));
});
s.addNotes('Presentasi ini menjabarkan alur tujuh modul SIFAK sesuai flowchart proposal (Gambar 4.10–4.17), memakai tangkapan layar asli sistem, dan merinci data yang diperlukan tiap modul.');

// ---------- 2. Peta modul ----------
s = pres.addSlide({ masterName: 'KONTEN', sectionTitle: 'Pembuka' });
s.addText('Tujuh modul menutup siklus akademik fakultas', { placeholder: 'title' });
const cards = [...modules.map((m) => ({ code: m.code, name: m.name, color: C[m.color], text: m.actors })), { code: 'MT', name: 'Platform Multi-Tenant', color: C.text2, text: 'Super Admin, Admin tenant, Rektor/WR' }];
cards.forEach((c, i) => {
  const col = i % 4, row = Math.floor(i / 4);
  const x = MX + col * 3.08, y = 1.5 + row * 2.65, w = 2.8, h = 2.35;
  s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h, rectRadius: 0.12, fill: { color: C.background2 }, line: { color: 'D5E3E1', width: 0.75 }, objectName: id('kartu') });
  s.addShape(pres.shapes.OVAL, { x: x + 0.25, y: y + 0.25, w: 0.62, h: 0.62, fill: { color: c.color }, line: { color: c.color, width: 0 }, objectName: id('kode') });
  s.addText(c.code, tb({ x: x + 0.25, y: y + 0.25, w: 0.62, h: 0.62, fontSize: 15, bold: true, color: C.background1, align: 'center', valign: 'middle' }));
  s.addText(c.name, tb({ x: x + 0.25, y: y + 1.0, w: w - 0.5, h: 0.6, fontSize: 16, bold: true, color: C.text2, valign: 'top', fontFace: THEME.headFontFace }));
  s.addText(c.text, tb({ x: x + 0.25, y: y + 1.6, w: w - 0.5, h: 0.6, fontSize: 11, color: '4A5A60', valign: 'top' }));
});
s.addNotes('Setiap kartu adalah satu modul; baris kedua kartu menunjukkan aktor yang terlibat.');

// ---------- 3. Keterkaitan modul ----------
s = pres.addSlide({ masterName: 'KONTEN', sectionTitle: 'Pembuka' });
s.addText('KHS dan rumpun ilmu menggerakkan modul lain', { placeholder: 'title' });
const node = {
  M4: { x: 0.6, y: 3.35 }, M3: { x: 5.37, y: 1.6 }, M6: { x: 5.37, y: 5.1 },
  M5: { x: 5.37, y: 3.35 }, M1: { x: 10.13, y: 1.6 }, M7: { x: 10.13, y: 5.1 }, M2: { x: 0.6, y: 5.3 },
};
const NW = 2.6, NH = 1.0;
const mod = Object.fromEntries(modules.map((m) => [m.code, m]));
const edges = [
  ['M4', 'M3', 'KHS → evaluasi risiko'], ['M4', 'M6', 'nilai → skor CPL'], ['M5', 'M4', 'Top-N pengampu'],
  ['M5', 'M1', 'rekomendasi penguji'], ['M5', 'M7', 'rekomendasi pembimbing'], ['M7', 'M1', 'TA siap sidang'], ['M1', 'M3', 'status sidang'],
];
const center = (k) => ({ cx: node[k].x + NW / 2, cy: node[k].y + NH / 2 });
function anchor(from, to) {
  const a = center(from), b = center(to);
  const dx = b.cx - a.cx, dy = b.cy - a.cy;
  const pt = (c, sx, sy) => {
    if (Math.abs(dx) * NH > Math.abs(dy) * NW) return { x: c.cx + sx * NW / 2, y: c.cy + (sx * NW / 2) * (dy / dx) };
    return { x: c.cx + (sy * NH / 2) * (dx / dy), y: c.cy + sy * NH / 2 };
  };
  return [pt(a, Math.sign(dx), Math.sign(dy)), pt(b, -Math.sign(dx), -Math.sign(dy))];
}
edges.forEach(([f, t, label]) => {
  const [p, q] = anchor(f, t);
  s.addShape(pres.shapes.LINE, {
    x: Math.min(p.x, q.x), y: Math.min(p.y, q.y), w: Math.max(Math.abs(q.x - p.x), 0.001), h: Math.max(Math.abs(q.y - p.y), 0.001),
    flipH: q.x < p.x, flipV: q.y < p.y, line: { color: '8AA3A8', width: 1.5, endArrowType: 'triangle' }, objectName: id('panah'),
  });
  const lx = (p.x + q.x) / 2, ly = (p.y + q.y) / 2;
  s.addText(label, tb({ x: lx - 0.85, y: ly - 0.16, w: 1.7, h: 0.32, fontSize: 11, color: '4A5A60', align: 'center', valign: 'middle', fill: { color: C.background1 } }));
});
Object.entries(node).forEach(([k, p]) => {
  const m = mod[k];
  s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: p.x, y: p.y, w: NW, h: NH, rectRadius: 0.1, fill: { color: C[m.color] }, line: { color: C[m.color], width: 0 }, objectName: id('node') });
  s.addText([
    { text: m.code, options: { fontSize: 13, bold: true, breakLine: true } },
    { text: m.name, options: { fontSize: 12 } },
  ], tb({ x: p.x + 0.15, y: p.y, w: NW - 0.3, h: NH, color: C.background1, align: 'center', valign: 'middle' }));
});
s.addText('M2 berjalan mandiri: memakai profil pemohon dan alur persetujuan tenant.', tb({ x: 0.6, y: 6.4, w: 4.6, h: 0.45, fontSize: 11, italic: true, color: '4A5A60' }));
s.addNotes('Event KrsKhsStored dari M4 memicu M3 (monitoring), peminat MK, dan M6 (profiling). Rumpun ilmu M5 menjadi dasar rekomendasi pengampu (M4), penguji (M1), dan pembimbing (M7). Dokumen TA siap (M7) menjadi syarat sidang (M1); hasil sidang TA mengarsipkan dokumen ke repositori M7.');

// ---------- Per modul ----------
function moduleSlides(m) {
  const sec = `${m.code} ${m.name}`;
  pres.addSection({ title: sec });
  const color = C[m.color];

  // a. ringkasan + langkah
  s = pres.addSlide({ masterName: 'MODUL', sectionTitle: sec });
  s.addShape(pres.shapes.OVAL, { x: MX, y: 0.75, w: 1.0, h: 1.0, fill: { color }, line: { color, width: 0 }, objectName: id('kode') });
  s.addText(m.code, tb({ x: MX, y: 0.75, w: 1.0, h: 1.0, fontSize: 24, bold: true, color: C.background1, align: 'center', valign: 'middle' }));
  s.addText(m.name, { placeholder: 'title' });
  s.addText([
    { text: m.summary, options: { breakLine: true } },
    { text: ' ', options: { breakLine: true, fontSize: 8 } },
    { text: `Aktor: ${m.actors}`, options: { fontSize: 12, color: '9FC2BD', breakLine: true } },
    { text: `Acuan: flowchart ${m.fig}`, options: { fontSize: 12, color: '9FC2BD' } },
  ], { placeholder: 'body' });
  m.steps.forEach(([head, body], i) => {
    const col = i % 2, row = Math.floor(i / 2);
    const x = 4.95 + col * 4.05, y = 0.75 + row * 2.05, w = 3.75, h = 1.8;
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h, rectRadius: 0.1, fill: { color: C.background2 }, line: { color: 'D5E3E1', width: 0.75 }, objectName: id('langkah') });
    numberDot(s, i + 1, x + 0.22, y + 0.22, color);
    s.addText(head, tb({ x: x + 0.8, y: y + 0.2, w: w - 1.0, h: 0.46, fontSize: 15, bold: true, color: C.text2, valign: 'middle' }));
    s.addText(body, tb({ x: x + 0.22, y: y + 0.8, w: w - 0.44, h: h - 0.95, fontSize: 12, color: '33444A', valign: 'top' }));
  });
  s.addNotes(`${m.code} ${m.name}: ${m.steps.map(([h, b], i) => `${i + 1}) ${h} — ${b}`).join(' ')}`);

  screenSlides(m.code, m.screens, sec);
  dataSlide(`${m.code} · Data yang diperlukan`, m.data, sec, color);
}

function screenSlides(label, screens, sec) {
  const tall = (sh) => DIMS[sh.file][1] / DIMS[sh.file][0] > 0.8;
  const groups = [];
  for (const sh of screens) {
    const last = groups[groups.length - 1];
    if (!tall(sh) && last && last.length === 1 && !tall(last[0])) last.push(sh);
    else groups.push([sh]);
  }
  let i = 0;
  for (const [gi, pair] of groups.entries()) {
    const page = `${gi + 1}/${groups.length}`;
    s = pres.addSlide({ masterName: 'KONTEN', sectionTitle: sec });
    s.addText([{ text: `${label} · Tampilan sistem ` }, { text: page, options: { color: '6B7A80', bold: false, fontSize: 20 } }], { placeholder: 'title' });
    if (pair.length === 2) {
      pair.forEach((sh, j) => {
        const x = MX + j * 6.2;
        const box = screenshot(s, sh.file, x, 1.95, 5.85, 4.6);
        numberDot(s, i + j + 1, x, box.y + box.h + 0.25, C.text2, 0.36);
        s.addText([
          { text: sh.caption, options: { bold: true, color: C.text2, breakLine: true } },
          { text: figLabel(sh.fig), options: { fontSize: 11, color: '6B7A80' } },
        ], tb({ x: x + 0.5, y: box.y + box.h + 0.17, w: 5.35, h: 0.62, fontSize: 13, valign: 'top' }));
      });
    } else {
      const sh = pair[0];
      const box = screenshot(s, sh.file, MX, 1.45, 8.6, 5.35);
      const tx = box.x + box.w + 0.5;
      numberDot(s, i + 1, tx, 1.55, C.text2, 0.42);
      s.addText(sh.caption, tb({ x: tx, y: 2.15, w: W - MX - tx, h: 1.4, fontSize: 18, bold: true, color: C.text2, valign: 'top', fontFace: THEME.headFontFace }));
      s.addText(figLabel(sh.fig), tb({ x: tx, y: 3.6, w: W - MX - tx, h: 0.4, fontSize: 12, color: '6B7A80' }));
    }
    i += pair.length;
    s.addNotes(pair.map((sh) => `${sh.caption} (${figLabel(sh.fig)}) — docs/mockup/screenshots_sistem/${sh.file}`).join('\n'));
  }
}

function dataSlide(title, rows, sec, color) {
  s = pres.addSlide({ masterName: 'KONTEN', sectionTitle: sec });
  s.addText(title, { placeholder: 'title' });
  const head = ['Data', 'Isi / format', 'Sumber', 'Tabel', 'Saat ini'].map((t) => ({ text: t, options: { bold: true, color: C.background1, fill: { color: C.text2 } } }));
  const body = rows.map(([d, isi, src, tbl, now, req]) => [
    { text: [{ text: d, options: { bold: true, breakLine: true } }, { text: req ? 'wajib' : 'opsional', options: { fontSize: 9, color: req ? HEX.accent4 : '6B7A80' } }] },
    { text: isi }, { text: src }, { text: tbl, options: { fontFace: 'Courier New', fontSize: 10 } },
    { text: now, options: { bold: true, color: /perlu|ditambah/.test(now) ? HEX.accent3 : HEX.dk2 } },
  ]);
  s.addTable([head, ...body], {
    x: MX, y: 1.45, w: W - 2 * MX, colW: [2.35, 4.6, 1.95, 1.9, 1.33],
    fontSize: 12, color: '22313A', valign: 'middle', margin: [0.06, 0.1, 0.06, 0.1],
    border: { type: 'solid', color: 'D5E3E1', pt: 0.75 }, fill: { color: C.background1 }, rowH: 0.62, objectName: id('tabel-data'),
  });
  s.addNotes(rows.map(([d, isi, src, tbl, now, req]) => `${d} (${req ? 'wajib' : 'opsional'}): ${isi}. Sumber ${src}; tabel ${tbl}; saat ini ${now}.`).join('\n'));
}

modules.forEach(moduleSlides);

// ---------- Platform ----------
const psec = 'Platform Multi-Tenant';
pres.addSection({ title: psec });
s = pres.addSlide({ masterName: 'MODUL', sectionTitle: psec });
s.addShape(pres.shapes.OVAL, { x: MX, y: 0.75, w: 1.0, h: 1.0, fill: { color: C.accent2 }, line: { color: C.accent2, width: 0 }, objectName: id('kode') });
s.addText('MT', tb({ x: MX, y: 0.75, w: 1.0, h: 1.0, fontSize: 24, bold: true, color: C.background1, align: 'center', valign: 'middle' }));
s.addText(platform.title, { placeholder: 'title' });
s.addText(platform.summary, { placeholder: 'body' });
const panels = [
  ['Panel Pusat', 'Super Admin: tenant, paket, konfigurasi global'], ['Panel Admin', 'Admin Fakultas/Prodi: verifikasi, jadwal, data master'],
  ['Panel Dosen', 'Penguji, pembimbing, Dosen PA: nilai, acc, tindak lanjut'], ['Panel Mahasiswa', 'Pendaftaran, surat, KRS/KHS, profil, TA'],
  ['Panel Pimpinan', 'Kaprodi, Dekan, WD: persetujuan & dasbor'], ['Rektor / WR', 'Dasbor agregat lintas fakultas'],
];
panels.forEach(([h, b], i) => {
  const col = i % 2, row = Math.floor(i / 2);
  const x = 4.95 + col * 4.05, y = 0.75 + row * 2.05, w = 3.75, hh = 1.8;
  s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h: hh, rectRadius: 0.1, fill: { color: C.background2 }, line: { color: 'D5E3E1', width: 0.75 }, objectName: id('panel') });
  numberDot(s, i + 1, x + 0.22, y + 0.22, C.accent2);
  s.addText(h, tb({ x: x + 0.8, y: y + 0.2, w: w - 1.0, h: 0.46, fontSize: 15, bold: true, color: C.text2, valign: 'middle' }));
  s.addText(b, tb({ x: x + 0.22, y: y + 0.8, w: w - 0.44, h: hh - 0.95, fontSize: 12, color: '33444A', valign: 'top' }));
});
const pshots = platform.screens.filter((x) => !/02_Halaman_Tenant|04_Konfigurasi/.test(x.file));
screenSlides('Platform', pshots, psec);
dataSlide('Platform · Data yang diperlukan', platform.data, psec, C.accent2);

// ---------- Penutup ----------
const csec = 'Kesiapan Data';
pres.addSection({ title: csec });
s = pres.addSlide({ masterName: 'KONTEN', sectionTitle: csec });
s.addText('Data kurikulum dan dosen sudah siap dipakai', { placeholder: 'title' });
stats.forEach(([v, l], i) => {
  const col = i % 3, row = Math.floor(i / 3);
  const x = MX + col * 4.1, y = 1.6 + row * 2.55;
  s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w: 3.8, h: 2.25, rectRadius: 0.12, fill: { color: C.background2 }, line: { color: 'D5E3E1', width: 0.75 }, objectName: id('stat') });
  s.addText(v, tb({ x: x + 0.3, y: y + 0.25, w: 3.2, h: 1.15, fontSize: 60, bold: true, color: C.accent1, fontFace: THEME.headFontFace, valign: 'middle' }));
  s.addText(l, tb({ x: x + 0.3, y: y + 1.45, w: 3.2, h: 0.5, fontSize: 16, color: C.text2 }));
});
s.addNotes('Jumlah baris di basis data tenant FASILKOM pada 2 November 2026: data dosen dan publikasi (M5) serta kurikulum, RPS, CPMK, dan CPL (M6) sudah terisi dari seeder Kurikulum SI 2022 dan RPS 2026.');

s = pres.addSlide({ masterName: 'KONTEN', sectionTitle: csec });
s.addText('Empat data perlu dilengkapi sebelum uji coba nyata', { placeholder: 'title' });
gaps.forEach(([h, now, b], i) => {
  const x = MX + (i % 2) * 6.15, y = 1.55 + Math.floor(i / 2) * 2.6, w = 5.9, hh = 2.3;
  s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h: hh, rectRadius: 0.12, fill: { color: C.background2 }, line: { color: 'D5E3E1', width: 0.75 }, objectName: id('gap') });
  numberDot(s, i + 1, x + 0.3, y + 0.3, C.accent3, 0.5);
  s.addText(h, tb({ x: x + 1.0, y: y + 0.3, w: 3.0, h: 0.5, fontSize: 20, bold: true, color: C.text2, valign: 'middle', fontFace: THEME.headFontFace }));
  s.addText(`saat ini: ${now}`, tb({ x: x + 3.9, y: y + 0.3, w: 1.75, h: 0.5, fontSize: 12, bold: true, color: C.accent3, align: 'right', valign: 'middle' }));
  s.addText(b, tb({ x: x + 0.3, y: y + 1.0, w: w - 0.6, h: 1.1, fontSize: 14, color: '33444A', valign: 'top' }));
});
s.addNotes('Templat pengisian data ada di SIFAK_Kebutuhan_Data.xlsx dan folder templat-csv.');

s = pres.addSlide({ masterName: 'JUDUL_GELAP', sectionTitle: csec });
s.addText('Langkah berikutnya', { placeholder: 'title' });
s.addText([
  { text: 'Lengkapi ruangan, jenis surat, data mahasiswa, dan contoh KRS/KHS memakai templat di SIFAK_Kebutuhan_Data.xlsx', options: { bullet: true, breakLine: true } },
  { text: 'Uji ulang alur M1–M7 dengan data tersebut (scripts/qa/run-all.sh)', options: { bullet: true, breakLine: true } },
  { text: 'Perbarui Gambar 4.23–4.55 pada proposal dari folder docs/mockup/screenshots_sistem', options: { bullet: true } },
], { placeholder: 'body', paraSpaceAfter: 8, fontSize: 18 });

(async () => {
  await pres.writeFile({ fileName: OUT });
  if (applyThemePath) {
    const { applyTheme } = require(applyThemePath);
    await applyTheme(OUT, THEME);
  }
  console.log('saved', OUT);
})();
