// Wireframe low-fidelity (gaya Balsamiq) dari halaman SIFAK yang berjalan, untuk Bab 4.2.2 proposal.
// Jalankan: node scripts/qa/proposal-wireframes.cjs [filter]
const fs = require('fs');
const path = require('path');
const { launch, throttleLogin, settle, root } = require('./lib.cjs');

const PORT = process.env.SIFAK_PORT ? `:${process.env.SIFAK_PORT}` : '';
const TENANT = process.env.SIFAK_TENANT || `https://fasilkom.sifakueu.test${PORT}`;
const CENTRAL = `https://sifakueu.test${PORT}`;
const OUT = path.join(root, 'docs', 'mockup', 'wireframe_sistem');
// Host yang ditulis di bilah alamat wireframe (sesuai penamaan subdomain di proposal).
const SHOWN = { [TENANT]: 'https://esaunggul.sifak.id', [CENTRAL]: 'https://sifak.id' };

const acc = {
  superadmin: { base: CENTRAL, email: 'admin@admin.com' },
  univ: { base: TENANT, email: 'admin.ueu@sifak.local' },
  admin: { base: TENANT, email: 'admin.fasilkom@sifak.local' },
  prodi: { base: TENANT, email: 'admin.prodi.fasilkom@sifak.local' },
  dosen: { base: TENANT, email: 'dosen.fasilkom@sifak.local' },
  mhs: { base: TENANT, email: 'mahasiswa.fasilkom@sifak.local' },
  kaprodi: { base: TENANT, email: 'kaprodi.fasilkom@sifak.local' },
};

const shots = require('./proposal-shots.list.cjs');

const WF_CSS = `
@import url('https://fonts.googleapis.com/css2?family=Balsamiq+Sans:wght@400;700&display=swap');
*{font-family:'Balsamiq Sans','Comic Neue','Comic Sans MS',cursive!important;box-shadow:none!important;--tw-ring-shadow:0 0 #0000!important;--tw-shadow:0 0 #0000!important;transition:none!important}
html{filter:grayscale(1)}
body,.fi-body,.fi-main-ctn,.fi-layout,.fi-simple-layout{background:#fff!important;color:#222!important}
.fi-sidebar,.fi-sidebar-nav,.fi-sidebar-header{background:#f4f4f4!important}
.fi-sidebar{border-right:2px solid #333!important}
.fi-sidebar *,.fi-topbar *{color:#222!important}
.fi-sidebar svg{color:#555!important;opacity:1!important}
.fi-main-ctn *,.fi-layout{background-image:none!important}
.fi-sidebar-header,.fi-topbar>nav{border-bottom:2px solid #333!important}
.fi-topbar>nav{background:#fff!important}
.fi-sidebar-item-button{border-radius:6px!important}
.fi-sidebar-item-active>a,.fi-sidebar-item-active .fi-sidebar-item-button{background:#fff!important;outline:2px solid #333}
.fi-section,.fi-ta-ctn,.fi-wi-stats-overview-stat,.fi-input-wrp,.fi-simple-main,.fi-modal-window,.fi-dropdown-panel,
.fi-fo-tabs,.fi-tabs,.fi-in-entry-wrp,.fi-fo-repeater-item,.fi-wi-widget>div,.fi-ta-empty-state-icon-ctn{border:2px solid #333!important;border-radius:6px!important}
.fi-btn,.fi-icon-btn.fi-color-primary{background:#fff!important;color:#222!important;border:2px solid #333!important;border-radius:9px!important}
.fi-btn.fi-color-primary,.fi-btn-color-primary{background:#dcdcdc!important}
.fi-btn *{color:#222!important}
.fi-badge{background:#fff!important;color:#222!important;border:1.5px solid #333!important;border-radius:999px!important}
.fi-badge *{color:#222!important}
.fi-ta-header-cell,.fi-ta-table thead tr{background:#eee!important}
.fi-ta-table td,.fi-ta-table th{border-color:#999!important}
.fi-tabs-item-active{background:#e6e6e6!important}
.fi-avatar{border-radius:50%!important}
a{color:inherit!important}
input[type=checkbox],input[type=radio]{border:2px solid #333!important;background-color:#fff!important}
.fi-main-ctn .wf-x,.wf-x{position:relative;display:block;background-color:#fff!important;border:2px solid #333;border-radius:4px;flex-shrink:0;
background-image:linear-gradient(to top right,transparent calc(50% - 1.2px),#333 calc(50% - 1px),#333 calc(50% + 1px),transparent calc(50% + 1.2px)),
linear-gradient(to top left,transparent calc(50% - 1.2px),#333 calc(50% - 1px),#333 calc(50% + 1px),transparent calc(50% + 1.2px))!important}
.wf-x[data-label]:not([data-label=""]):after{content:attr(data-label);position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);
background:#fff;border:2px solid #333;border-radius:6px;padding:4px 12px;font-size:13px;font-weight:700;white-space:nowrap}
.wf-bar{display:inline-block;height:9px;border-radius:3px;background:#b9b9b9;vertical-align:middle;margin:3px 0}
`;

// Ubah DOM halaman asli menjadi wireframe: grafik/gambar/peta -> kotak X, isi tabel -> balok abu-abu.
function wireframe(css) {
  const st = document.createElement('style');
  st.textContent = css;
  document.head.appendChild(st);
  const xbox = (el, label, minH = 0, fill = false) => {
    const r = el.getBoundingClientRect();
    if (r.width < 8 || r.height < 8) return;
    const d = document.createElement('div');
    d.className = 'wf-x';
    d.dataset.label = label;
    d.style.width = fill ? '100%' : `${r.width}px`;
    d.style.height = `${Math.max(r.height, minH)}px`;
    if (el.classList.contains('fi-avatar')) d.style.borderRadius = '50%';
    el.replaceWith(d);
  };
  // Tema asli memakai teks putih di atas latar gelap; ubah ke teks gelap di atas latar terang.
  const rgb = (v) => (v.match(/\d+(\.\d+)?/g) || []).map(Number);
  document.querySelectorAll('body *').forEach((el) => {
    const cs = getComputedStyle(el);
    const [r, g, b] = rgb(cs.color);
    if (r > 190 && g > 190 && b > 190) el.style.setProperty('color', '#222', 'important');
    if (parseFloat(cs.borderTopWidth) > 0 && cs.borderTopStyle !== 'none' && !el.closest('table, .fi-sidebar, .wf-x') && el.getBoundingClientRect().width > 120) {
      el.style.setProperty('border-color', '#333', 'important');
      el.style.setProperty('border-width', '2px', 'important');
    }
    const bg = rgb(cs.backgroundColor);
    if (bg.length >= 3 && (bg[3] ?? 1) > 0.5 && bg[0] < 110 && bg[1] < 110 && bg[2] < 110 && el.getBoundingClientRect().width > 220) {
      el.style.setProperty('background-color', '#f2f2f2', 'important');
      el.style.setProperty('border', '2px solid #333', 'important');
    }
  });
  document.querySelectorAll('canvas').forEach((c) => xbox(c, 'Grafik', 200, true));
  document.querySelectorAll('.leaflet-container, iframe, [data-map]').forEach((m) => xbox(m, 'Peta Lokasi'));
  document.querySelectorAll('img').forEach((i) => {
    const r = i.getBoundingClientRect();
    xbox(i, r.width > 140 ? 'Gambar' : '');
  });
  document.querySelectorAll('svg').forEach((s) => {
    const r = s.getBoundingClientRect();
    if (r.width >= 90 && r.height >= 60) xbox(s, s.closest('[class*=qr], [id*=qr]') || r.width === r.height ? 'QR Code' : 'Diagram');
  });
  // Isi sel tabel menjadi balok teks (kecuali badge, tombol, dan ikon).
  document.querySelectorAll('.fi-ta-table tbody td, table tbody td').forEach((td) => {
    const walker = document.createTreeWalker(td, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach((n) => {
      const t = n.textContent.trim();
      if (!t || n.parentElement.closest('.fi-badge, .fi-btn, .fi-link, button, .wf-x, .fi-ta-actions')) return;
      const bar = document.createElement('span');
      bar.className = 'wf-bar';
      bar.style.width = `${Math.min(Math.max(t.length * 6.5, 18), 260)}px`;
      n.replaceWith(bar);
    });
  });
}

const frameHtml = (img, url, title, w) => `<!doctype html><html><head><meta charset="utf-8">
<link href="https://fonts.googleapis.com/css2?family=Balsamiq+Sans:wght@400;700&display=swap" rel="stylesheet">
<style>*{box-sizing:border-box;margin:0}body{background:#fff;padding:14px;font-family:'Balsamiq Sans','Comic Neue',cursive}
.win{border:2.5px solid #222;border-radius:10px;overflow:hidden;width:${w}px;background:#fff}
.tt{position:relative;text-align:center;font-weight:700;font-size:15px;padding:7px;border-bottom:2px solid #222;background:#f1f1f1}
.tt b{position:absolute;right:12px;top:4px;font-size:19px}
.nav{display:flex;gap:8px;align-items:center;padding:8px 10px;border-bottom:2.5px solid #222}
.k{width:34px;height:30px;border:2px solid #222;border-radius:7px;display:grid;place-items:center;font-weight:700}
.url{flex:1;height:30px;border:2px solid #222;border-radius:7px;display:flex;align-items:center;padding:0 12px;font-size:14px}
img{display:block;width:${w - 5}px}</style></head><body>
<div class="win"><div class="tt">${title}<b>✕</b></div>
<div class="nav"><span class="k">←</span><span class="k">→</span><span class="k">C</span><div class="url">${url}</div></div>
<img src="data:image/png;base64,${img}"></div></body></html>`;

async function openRow(page, n = 0) {
  const link = page.locator('table tbody tr').nth(n).locator('a[href]').first();
  if (await link.count()) await link.click();
  else await page.locator('table tbody tr td').nth(n).click();
  await settle(page, 1200);
}

(async () => {
  const filter = process.argv[2];
  const browser = await launch();
  const sessions = {};
  const session = async (key, mobile) => {
    const id = key + (mobile ? ':m' : '');
    if (sessions[id]) return sessions[id];
    const a = acc[key];
    const context = await browser.newContext({
      ignoreHTTPSErrors: true,
      viewport: mobile ? { width: 390, height: 844 } : { width: 1440, height: 900 },
      deviceScaleFactor: 1.5,
      isMobile: !!mobile,
      hasTouch: !!mobile,
      locale: 'id-ID',
    });
    const page = await context.newPage();
    page.on('dialog', (d) => d.accept());
    if (a) {
      await page.goto(`${a.base}/admin/login`, { waitUntil: 'networkidle', timeout: 60000 });
      await throttleLogin();
      await page.locator('input[type=email]').fill(a.email);
      await page.locator('input[type=password]').first().fill('password');
      await page.locator('form button[type=submit]').first().click();
      await page.waitForFunction(() => !location.pathname.endsWith('/login'), null, { timeout: 60000 });
      await settle(page);
    }
    return (sessions[id] = page);
  };
  const framer = await (await browser.newContext({ deviceScaleFactor: 1.5 })).newPage();

  for (const [file, key, url, opt = {}] of shots) {
    if (filter && !file.includes(filter)) continue;
    try {
      const page = await session(key, opt.mobile);
      const base = key === 'guest' ? TENANT : acc[key].base;
      const target = url.startsWith('http') ? url : base + url;
      await page.goto(target, { waitUntil: 'domcontentloaded', timeout: 60000 });
      await settle(page, 1500);
      if (opt.row !== undefined) await openRow(page, opt.row);
      if (opt.click) {
        // Aksi baris/header Filament: klik label lalu tunggu modal terbuka (alur M1–M7 yang baru).
        // opsi.inRow: klik aksi pada baris tabel yang memuat teks tertentu.
        const scope = opt.inRow ? page.locator('table tbody tr', { hasText: opt.inRow }).first() : page;
        await scope.getByText(opt.click, { exact: !!opt.exact }).first().click({ timeout: 10000 });
        await page.locator('.fi-modal-window').first().waitFor({ state: 'visible', timeout: 8000 }).catch(() => {});
        await settle(page, 1500);
        // opsi.then: klik lanjutan di dalam modal (mis. membuka dropdown daftar rekomendasi).
        if (opt.then) {
          await page.locator('.fi-modal-window').getByText(opt.then, { exact: false }).first().click({ timeout: 8000 });
          await settle(page, 1200);
        }
      }
      if (opt.js) {
        await page.evaluate(opt.js);
        await settle(page, 1200);
      }
      await page.evaluate(wireframe, WF_CSS);
      await page.evaluate(() => document.fonts.ready);
      await page.waitForTimeout(700);
      // Sebagian panel menggulir di dalam kontainer, jadi fullPage saja tidak cukup.
      const vp = page.viewportSize();
      if (opt.full) {
        const h = await page.evaluate(() => Math.max(...[...document.querySelectorAll('body, body *')].map((e) => e.scrollHeight)));
        await page.setViewportSize({ width: vp.width, height: Math.min(h, 6000) });
        await page.waitForTimeout(800);
      }
      const png = await page.screenshot({ fullPage: !!opt.full });
      if (opt.full) await page.setViewportSize(vp);
      const real = new URL(page.url());
      const shownBase = Object.entries(SHOWN).find(([k]) => real.origin === new URL(k).origin)?.[1] || real.origin.replace(/\.sifakueu\.test(:\d+)?$/, '.sifak.id');
      const title = (await page.title()) || 'SIFAK';
      const w = opt.mobile ? 395 : 1445;
      await framer.setViewportSize({ width: w + 28, height: 600 });
      await framer.setContent(frameHtml(png.toString('base64'), shownBase + real.pathname, title, w), { waitUntil: 'networkidle' });
      await framer.evaluate(() => document.fonts.ready);
      const h = await framer.evaluate(() => document.querySelector('.win').getBoundingClientRect().bottom + 20);
      await framer.setViewportSize({ width: w + 28, height: Math.ceil(h) });
      const dest = path.join(OUT, file);
      fs.mkdirSync(path.dirname(dest), { recursive: true });
      await framer.locator('.win').screenshot({ path: dest });
      console.log('saved', file, '<-', page.url());
    } catch (e) {
      console.log('FAIL', file, e.message.split('\n')[0]);
    }
  }
  await browser.close();
})();
