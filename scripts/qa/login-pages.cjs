// Screenshot halaman login setiap panel + cara logout, dipakai di bab "Di mana login?" pada setiap manual modul.
const fs = require('fs');
const path = require('path');
const { shotDir, dataDir, accounts, ensureDirs, launch, newSession, login, display } = require('./lib.cjs');

const panels = [
  { key: 'superadmin', id: 'central-admin', title: 'Panel Super Admin (domain pusat)' },
  { key: 'admin_fakultas', id: 'tenant-admin', title: 'Panel Admin fakultas' },
  { key: 'dosen', id: 'tenant-dosen', title: 'Panel Dosen' },
  { key: 'mahasiswa', id: 'tenant-mahasiswa', title: 'Panel Mahasiswa' },
  { key: 'kaprodi', id: 'tenant-pimpinan', title: 'Panel Pimpinan' },
];

(async () => {
  ensureDirs();
  const browser = await launch();
  const out = { panels: [], logout: null, error: null };
  try {
    for (const p of panels) {
      const { context, page, acc } = await newSession(browser, p.key);
      const file = `login-${p.id}.png`;
      await page.screenshot({ path: path.join(shotDir, file) });
      out.panels.push({ ...p, file, url: display(`${acc.base}/${acc.panel}/login`), panel: acc.panel });
      if (p.key === 'mahasiswa') {
        // Contoh pesan bila email/password salah.
        await page.locator('input[type=email]').fill(acc.email);
        await page.locator('input[type=password]').first().fill('salah123');
        await page.locator('form button[type=submit]').first().click();
        await page.locator('.fi-fo-field-wrp-error-message').first().waitFor({ timeout: 20000 }).catch(() => {});
        await page.screenshot({ path: path.join(shotDir, 'login-error.png') });
        out.error = { file: 'login-error.png' };
        await page.goto(`${acc.base}/${acc.panel}/login`, { waitUntil: 'networkidle' });
        await login(page, acc);
        await page.locator('.fi-topbar .fi-user-avatar').first().click();
        await page.waitForTimeout(800);
        const logout = page.locator('form[action$="/logout"] button, .fi-dropdown-list-item', { hasText: /keluar|logout|sign out/i }).last();
        await logout.evaluate((el) => { el.style.outline = '3px solid #e11d48'; el.style.outlineOffset = '2px'; }).catch(() => {});
        await page.screenshot({ path: path.join(shotDir, 'login-logout.png') });
        out.logout = { file: 'login-logout.png', label: (await logout.innerText().catch(() => 'Keluar')).trim() };
      }
      await context.close();
      console.log(`  ${file}`);
    }
  } finally {
    fs.writeFileSync(path.join(dataDir, 'login.json'), JSON.stringify(out, null, 2));
    await browser.close();
  }
})();
