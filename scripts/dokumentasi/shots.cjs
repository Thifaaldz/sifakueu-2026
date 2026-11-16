// Screenshot sistem berjalan untuk Dokumentasi Modul SIFAK.
// Jalankan per fase state demo (lihat stage.php):
//   node scripts/dokumentasi/shots.cjs <phase> [filter-id]
// Hasil: docs/dokumentasi-modul/screenshots/<id>.png
const fs = require('fs');
const path = require('path');
const { launch, throttleLogin, settle, root } = require('../qa/lib.cjs');
const { modules, extra } = require('./content.cjs');

const PORT = process.env.SIFAK_PORT ? `:${process.env.SIFAK_PORT}` : '';
const TENANT = process.env.SIFAK_TENANT || `https://fasilkom.sifakueu.test${PORT}`;
const CENTRAL = `https://sifakueu.test${PORT}`;
const OUT = path.join(root, 'docs', 'dokumentasi-modul', 'screenshots');

const email = {
  superadmin: [CENTRAL, 'admin@admin.com'],
  admin: [TENANT, 'admin.fasilkom@sifak.local'],
  kaprodi: [TENANT, 'kaprodi.fasilkom@sifak.local'],
  dosen: [TENANT, 'dosen.fasilkom@sifak.local'],
  mhs: [TENANT, 'mahasiswa.fasilkom@sifak.local'],
  rina: [TENANT, 'mahasiswa.demo@sifak.local'],
  budi: [TENANT, 'mahasiswa.demo2@sifak.local'],
};

const all = [...modules.flatMap((m) => m.steps.flatMap((s) => s.shots)), ...extra];

async function clickAction(page, name, inRow) {
  const sel = `[wire\\:click*="('${name}'"]`;
  const scope = inRow ? page.locator('table tbody tr, .fi-ta-record', { hasText: inRow }).first() : page;
  let btn = scope.locator(sel).locator('visible=true').first();
  if (!(await btn.count())) {
    // Aksi berada di menu ⋯ (ActionGroup): buka pemicu dropdown satu per satu.
    const triggers = scope.locator('.fi-dropdown-trigger');
    for (let i = 0; i < (await triggers.count()); i++) {
      await triggers.nth(i).click().catch(() => {});
      await page.waitForTimeout(400);
      btn = page.locator(sel).locator('visible=true').first();
      if (await btn.count()) break;
      await page.keyboard.press('Escape');
    }
  }
  await btn.click({ timeout: 10000 });
  await page.locator('.fi-modal-window').locator('visible=true').first().waitFor({ timeout: 10000 });
  await settle(page, 1200);
}

(async () => {
  const phase = process.argv[2] || 'base';
  const filter = process.argv[3];
  const browser = await launch();
  const sessions = {};

  const session = async (key, mobile) => {
    const id = key + (mobile ? ':m' : '');
    if (sessions[id]) return sessions[id];
    const context = await browser.newContext({
      ignoreHTTPSErrors: true,
      viewport: mobile ? { width: 390, height: 844 } : { width: 1440, height: 900 },
      deviceScaleFactor: mobile ? 2 : 1.5,
      isMobile: !!mobile,
      hasTouch: !!mobile,
      locale: 'id-ID',
    });
    const page = await context.newPage();
    page.on('dialog', (d) => d.dismiss());
    if (email[key]) {
      const [base, mail] = email[key];
      await page.goto(`${base}/admin/login`, { waitUntil: 'networkidle', timeout: 60000 });
      await throttleLogin();
      await page.locator('input[type=email]').fill(mail);
      await page.locator('input[type=password]').first().fill('password');
      await page.locator('form button[type=submit]').first().click();
      await page.waitForFunction(() => !location.pathname.endsWith('/login'), null, { timeout: 60000 });
      await settle(page);
    }
    return (sessions[id] = page);
  };

  fs.mkdirSync(OUT, { recursive: true });
  let ok = 0;
  let fail = 0;
  for (const item of all) {
    const [key, url, opt = {}] = item.shot;
    if ((opt.phase || 'base') !== phase) continue;
    if (filter && !item.id.startsWith(filter)) continue;
    try {
      const page = await session(key, opt.mobile);
      const base = key === 'guest' ? TENANT : email[key][0];
      await page.goto(url.startsWith('http') ? url : base + url, { waitUntil: 'domcontentloaded', timeout: 60000 });
      await settle(page, 1500);
      if (opt.action) await clickAction(page, opt.action, opt.inRow);
      if (opt.mobile) await page.evaluate(() => window.Alpine?.store('sidebar')?.close?.());
      await page.screenshot({ path: path.join(OUT, `${item.id}.png`), fullPage: !!opt.full });
      console.log('saved', item.id, '<-', page.url());
      ok++;
    } catch (e) {
      console.log('FAIL', item.id, e.message.split('\n')[0]);
      fail++;
    }
  }
  await browser.close();
  console.log(`${phase}: ${ok} tersimpan, ${fail} gagal`);
})();
