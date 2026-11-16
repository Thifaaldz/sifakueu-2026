// Screenshot antarmuka asli SIFAK untuk Bab 4.2.2 proposal (pengganti mockup generator).
// Jalankan: node scripts/qa/proposal-shots.cjs [filter]
const fs = require('fs');
const path = require('path');
const { launch, throttleLogin, settle, root } = require('./lib.cjs');

const PORT = process.env.SIFAK_PORT ? `:${process.env.SIFAK_PORT}` : '';
const TENANT = process.env.SIFAK_TENANT || `https://fasilkom.sifakueu.test${PORT}`;
const CENTRAL = `https://sifakueu.test${PORT}`;
const OUT = path.join(root, 'docs', 'mockup', 'screenshots_sistem');

const acc = {
  superadmin: { base: CENTRAL, email: 'admin@admin.com' },
  univ: { base: TENANT, email: 'admin.ueu@sifak.local' },
  admin: { base: TENANT, email: 'admin.fasilkom@sifak.local' },
  dosen: { base: TENANT, email: 'dosen.fasilkom@sifak.local' },
  mhs: { base: TENANT, email: 'mahasiswa.fasilkom@sifak.local' },
  rina: { base: TENANT, email: 'mahasiswa.demo@sifak.local' }, // akun QA dengan state awal alur (qa_stage_proposal_shots.php)
  kaprodi: { base: TENANT, email: 'kaprodi.fasilkom@sifak.local' },
};

// [file, akun, path, opsi]. opsi.row: buka baris pertama tabel; opsi.full: full page; opsi.mobile.
const shots = require('./proposal-shots.list.cjs');

async function openRow(page, n = 0) {
  const link = page.locator('table tbody tr').nth(n).locator('a[href]').first();
  if (await link.count()) {
    await link.click();
  } else {
    await page.locator('table tbody tr td').nth(n).click();
  }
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
      deviceScaleFactor: 2,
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
        // Kartu/baris: aksi bisa berada langsung di kartu atau di menu ⋮ (ActionGroup).
        const scope = opt.inRow ? page.locator('table tbody tr, .fi-ta-record', { hasText: opt.inRow }).first() : page;
        let target = scope.getByText(opt.click, { exact: !!opt.exact }).first();
        if (!(await target.isVisible().catch(() => false))) {
          const trigger = scope.locator('.fi-ta-record .fi-dropdown-trigger, table tbody tr .fi-dropdown-trigger').first();
          if (await trigger.count()) {
            await trigger.click();
            await page.waitForTimeout(500);
          }
          target = page.getByText(opt.click, { exact: !!opt.exact }).locator('visible=true').first();
        }
        await target.click({ timeout: 10000 });
        await settle(page, 1500);
        if (opt.then) {
          await page.locator('.fi-modal-window').getByText(opt.then, { exact: false }).first().click({ timeout: 8000 });
          await settle(page, 1000);
        }
      }
      if (opt.scroll) {
        await page.evaluate((s) => window.scrollTo(0, s), opt.scroll);
        await page.waitForTimeout(500);
      }
      const dest = path.join(OUT, file);
      fs.mkdirSync(path.dirname(dest), { recursive: true });
      await page.screenshot({ path: dest, fullPage: !!opt.full });
      console.log('saved', file, '<-', page.url());
    } catch (e) {
      console.log('FAIL', file, e.message.split('\n')[0]);
    }
  }
  await browser.close();
})();
