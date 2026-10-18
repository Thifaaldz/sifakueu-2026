const fs = require('fs');
const path = require('path');

const { chromium } = require(process.env.PLAYWRIGHT_CORE || '/home/kumadz/.npm/_npx/e41f203b7505f1fb/node_modules/playwright-core');

const root = path.resolve(__dirname, '..', '..');
const outDir = path.join(root, 'docs', 'manual-guides');
const shotDir = path.join(outDir, 'screenshots');
const dataDir = path.join(outDir, 'data');
const qaDir = path.join(root, 'docs', 'qa');

// SIFAK_PORT dipakai bila Nginx SIFAK tidak berjalan di 443 (mis. port 443 dipakai proyek lain).
const PORT = process.env.SIFAK_PORT ? `:${process.env.SIFAK_PORT}` : '';
const TENANT = `https://fasilkom.sifakueu.test${PORT}`;
const CENTRAL = `https://sifakueu.test${PORT}`;
// URL yang ditulis di manual selalu tanpa port.
const display = (url) => (PORT ? url.replace(PORT, '') : url);

const accounts = {
  superadmin: { base: CENTRAL, panel: 'admin', email: 'admin@admin.com', name: 'Super Admin', role: 'super_admin' },
  admin_fakultas: { base: TENANT, panel: 'admin', email: 'admin.fasilkom@sifak.local', name: 'Admin Fakultas / TU', role: 'admin_fakultas' },
  admin_prodi: { base: TENANT, panel: 'admin', email: 'admin.prodi.fasilkom@sifak.local', name: 'Admin Prodi', role: 'admin_prodi' },
  dosen: { base: TENANT, panel: 'dosen', email: 'dosen.fasilkom@sifak.local', name: 'Dosen (PA, Pembimbing, Penguji)', role: 'dosen, dosen_pa, dosen_pembimbing, dosen_penguji' },
  mahasiswa: { base: TENANT, panel: 'mahasiswa', email: 'mahasiswa.fasilkom@sifak.local', name: 'Mahasiswa', role: 'mahasiswa' },
  mahasiswa_demo: { base: TENANT, panel: 'mahasiswa', email: 'mahasiswa.demo@sifak.local', name: 'Mahasiswa (Rina Demo QA)', role: 'mahasiswa', qaOnly: true },
  mahasiswa_demo2: { base: TENANT, panel: 'mahasiswa', email: 'mahasiswa.demo2@sifak.local', name: 'Mahasiswa (Budi Demo QA)', role: 'mahasiswa', qaOnly: true },
  kaprodi: { base: TENANT, panel: 'pimpinan', email: 'kaprodi.fasilkom@sifak.local', name: 'Kaprodi', role: 'kaprodi' },
  dekan: { base: TENANT, panel: 'pimpinan', email: 'dekan.fasilkom@sifak.local', name: 'Dekan', role: 'dekan' },
  wd: { base: TENANT, panel: 'pimpinan', email: 'wd.fasilkom@sifak.local', name: 'Wakil Dekan', role: 'wd' },
  kbk: { base: TENANT, panel: 'pimpinan', email: 'kbk.fasilkom@sifak.local', name: 'Koordinator KBK', role: 'kbk' },
  lpm: { base: TENANT, panel: 'pimpinan', email: 'lpm.fasilkom@sifak.local', name: 'LPM / Gugus Mutu', role: 'lpm' },
  baak: { base: TENANT, panel: 'pimpinan', email: 'baak.fasilkom@sifak.local', name: 'BAAK', role: 'baak' },
  kalab: { base: TENANT, panel: 'pimpinan', email: 'kalab.fasilkom@sifak.local', name: 'Kepala Laboratorium', role: 'kepala_laboratorium' },
  admin_teknik: { base: `https://teknik.sifakueu.test${PORT}`, panel: 'admin', email: 'admin.teknik@sifak.local', name: 'Admin Fakultas Teknik (tenant baru)', role: 'admin_fakultas', password: 'Teknik#2026', qaOnly: true },
};

function ensureDirs() {
  for (const d of [shotDir, dataDir]) fs.mkdirSync(d, { recursive: true });
}

async function launch() {
  return chromium.launch({
    headless: true,
    executablePath: '/usr/bin/google-chrome',
    // Subdomain tenant baru belum tentu ada di /etc/hosts.
    args: ['--host-resolver-rules=MAP *.sifakueu.test 127.0.0.1, MAP sifakueu.test 127.0.0.1'],
  });
}

// Filament membatasi login 5 kali/menit per IP; tunggu bila mendekati batas.
const loginTimes = [];
async function throttleLogin() {
  const now = Date.now();
  while (loginTimes.length && now - loginTimes[0] > 61000) loginTimes.shift();
  if (loginTimes.length >= 4) {
    const wait = 61000 - (now - loginTimes[0]);
    console.log(`  (menunggu ${Math.ceil(wait / 1000)} detik: batas login Filament)`);
    await new Promise((r) => setTimeout(r, wait));
    loginTimes.shift();
  }
  loginTimes.push(Date.now());
}

async function newSession(browser, key) {
  const acc = accounts[key];
  const context = await browser.newContext({
    ignoreHTTPSErrors: true,
    viewport: { width: 1600, height: 950 },
    deviceScaleFactor: 1.5,
  });
  const page = await context.newPage();
  page.on('dialog', (d) => d.accept());
  await page.goto(`${acc.base}/${acc.panel}/login`, { waitUntil: 'networkidle', timeout: 60000 });
  return { context, page, acc };
}

async function login(page, acc) {
  await throttleLogin();
  await page.locator('input[type=email]').fill(acc.email);
  await page.locator('input[type=password]').first().fill(acc.password || 'password');
  await page.locator('form button[type=submit]').first().click();
  await page.waitForFunction(() => !location.pathname.endsWith('/login'), null, { timeout: 60000 });
  await settle(page);
}

async function settle(page, extra = 600) {
  await page.waitForLoadState('networkidle', { timeout: 20000 }).catch(() => {});
  await page.waitForTimeout(extra);
}

async function goto(page, acc, p) {
  const resp = await page.goto(`${acc.base}/${acc.panel}${p}`, { waitUntil: 'domcontentloaded', timeout: 60000 });
  await settle(page);
  return resp;
}

module.exports = { root, outDir, shotDir, dataDir, qaDir, accounts, ensureDirs, launch, newSession, login, throttleLogin, settle, goto, display, TENANT, CENTRAL };
