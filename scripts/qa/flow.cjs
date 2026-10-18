// Helper untuk menjalankan alur modul lewat UI Filament dan mengambil screenshot di SETIAP langkah
// (login, buka menu, buka form, isi form, klik tombol, konfirmasi dialog, dan hasilnya).
const fs = require('fs');
const path = require('path');
const { dataDir, shotDir, accounts, ensureDirs, launch, newSession, throttleLogin, settle, goto, display } = require('./lib.cjs');

const PANEL_LABEL = { admin: 'Panel Admin', dosen: 'Panel Dosen', mahasiswa: 'Panel Mahasiswa', pimpinan: 'Panel Pimpinan' };

const cleanLabel = (t) => String(t || '').replace(/\*/g, '').replace(/\s+/g, ' ').trim();

class Flow {
  constructor(moduleId, browser) {
    this.moduleId = moduleId;
    this.browser = browser;
    this.steps = [];
    this.issues = [];
    this.sessions = {};
    this.usedRoles = [];
    this.filled = [];
    this.n = 0;
  }

  // Masuk sebagai role tertentu. Login pertama didokumentasikan 3 langkah (halaman login, isi, beranda);
  // berpindah kembali ke role yang sudah login juga didokumentasikan.
  async as(key) {
    const acc = accounts[key];
    const loginUrl = display(`${acc.base}/${acc.panel}/login`);
    if (!this.usedRoles.includes(key)) this.usedRoles.push(key);
    if (this.sessions[key]) {
      this.page = this.sessions[key].page;
      this.acc = this.sessions[key].acc;
      await goto(this.page, this.acc, '');
      await this.shot(`Beralih ke akun ${acc.name}`, `Langkah berikut dikerjakan oleh ${acc.name}. Jika akun ini sudah logout, login ulang di ${loginUrl} dengan email ${acc.email}. Setelah login, Anda berada di Beranda ${PANEL_LABEL[acc.panel]}.`);
      return this.page;
    }
    const s = await newSession(this.browser, key);
    this.sessions[key] = s;
    this.page = s.page;
    this.acc = s.acc;
    this.page.on('pageerror', (e) => this.issues.push(`[${key}] JS error: ${e.message.slice(0, 200)}`));
    await this.shot(`Buka halaman login ${PANEL_LABEL[acc.panel]} (${acc.name})`, `Buka browser lalu ketik alamat ${loginUrl} pada address bar. Halaman login ${PANEL_LABEL[acc.panel]} akan tampil.`, { login: true });
    await this.page.locator('input[type=email]').fill(acc.email);
    await this.page.locator('input[type=password]').first().fill(acc.password || 'password');
    const btn = this.page.locator('form button[type=submit]').first();
    await this.shot(`Isi email & password lalu klik Masuk`, `Email: ${acc.email} · Password: ${acc.password || 'password'}. Klik tombol masuk (kotak merah).`, { highlight: btn, login: true });
    await throttleLogin();
    await btn.click();
    const ok = await this.page.waitForFunction(() => !location.pathname.endsWith('/login'), null, { timeout: 20000 }).then(() => true, () => false);
    if (!ok) {
      // Tenant yang baru diprovisioning kadang belum siap pada percobaan pertama: ulangi sekali.
      await this.page.waitForTimeout(5000);
      await this.page.locator('input[type=password]').first().fill(acc.password || 'password');
      await throttleLogin();
      await btn.click();
      await this.page.waitForFunction(() => !location.pathname.endsWith('/login'), null, { timeout: 60000 });
    }
    await settle(this.page, 900);
    await this.shot(`Beranda ${PANEL_LABEL[acc.panel]} setelah login`, `Login berhasil sebagai ${acc.name}. Menu modul berada di sidebar kiri; nama akun dan tombol logout ada di pojok kanan atas.`, { login: true });
    return this.page;
  }

  // Buka halaman lewat menu sidebar bila tersedia (dengan screenshot), selain itu langsung lewat URL.
  async open(p, desc) {
    const link = this.page.locator(`a.fi-sidebar-item-button[href$="/${this.acc.panel}${p}"]`).first();
    if (await link.count()) {
      await this.clickMenu(p.slice(1), null, desc || 'Kembali ke halaman daftar menu ini.');
      return null;
    }
    const resp = await goto(this.page, this.acc, p);
    const status = resp ? resp.status() : 0;
    if (status >= 400) this.issues.push(`[${this.acc.role}] HTTP ${status} pada ${p}`);
    await this.shot(`Buka halaman ${p}`, desc || `Halaman ${display(this.page.url())}.`);
    return resp;
  }

  // Menu dicari lewat URL resource (label sidebar per role berbahasa Indonesia).
  static SLUGS = {
    'Form Field Surat': 'letter-form-fields', 'Approval Step': 'approval-flow-steps', 'Template Surat': 'letter-templates',
    'Approval Surat': 'surat-approvals', 'Dokumen Generated': 'generated-letters', 'Arsip Surat': 'letter-archives',
    'Token Verifikasi': 'letter-verification-tokens', 'Sertifikasi Mahasiswa': 'mahasiswa-certifications',
    'Portofolio Mahasiswa': 'mahasiswa-portfolios', 'Organisasi Mahasiswa': 'mahasiswa-organizations', 'MBKM/Magang': 'mahasiswa-mbkms',
    'Skor Profil Lulusan': 'mahasiswa-graduate-profile-scores', 'Riwayat Rekomendasi': 'recommendation-histories',
  };

  async menu(label) {
    const slug = Flow.SLUGS[label] || label.toLowerCase().trim().replace(/\s+/g, '-');
    const link = this.page.locator(`a.fi-sidebar-item-button[href$="/${this.acc.panel}/${slug}"]`).first();
    await link.scrollIntoViewIfNeeded().catch(() => {});
    return link;
  }

  async clickMenu(label, title, desc) {
    const link = await this.menu(label);
    await link.waitFor({ timeout: 15000 });
    const info = await link.evaluate((a) => ({
      label: a.querySelector('.fi-sidebar-item-label')?.textContent.trim(),
      group: a.closest('.fi-sidebar-group')?.querySelector('.fi-sidebar-group-label')?.textContent.trim(),
    }));
    const where = info.group ? `Pada sidebar kiri, buka grup "${info.group}" lalu klik "${info.label}".` : `Pada sidebar kiri, klik "${info.label}".`;
    await this.shot(`Buka menu ${info.group ? `${info.group} › ` : ''}${info.label}`, `${where} ${desc || ''}`.trim(), { highlight: link });
    await link.click();
    await settle(this.page, 900);
  }

  async highlight(locator) {
    try {
      await locator.first().scrollIntoViewIfNeeded({ timeout: 3000 });
      await locator.first().evaluate((el) => {
        el.dataset.qaOutline = el.style.outline || '';
        el.style.outline = '3px solid #e11d48';
        el.style.outlineOffset = '2px';
        el.style.borderRadius = el.style.borderRadius || '6px';
      });
      return true;
    } catch {
      return false;
    }
  }

  async unhighlight() {
    await this.page.evaluate(() => document.querySelectorAll('[data-qa-outline]').forEach((el) => {
      el.style.outline = el.dataset.qaOutline;
      delete el.dataset.qaOutline;
    })).catch(() => {});
  }

  async shot(title, desc, { highlight, fullPage = false, role, fields, notif, login = false } = {}) {
    this.n += 1;
    const file = `${this.moduleId}-${String(this.n).padStart(3, '0')}.png`;
    if (highlight) await this.highlight(highlight);
    if (fullPage) await this.page.addStyleTag({ content: '.fi-topbar, .fi-topbar > nav { position: static !important; }' }).catch(() => {});
    await this.page.waitForTimeout(250);
    await this.page.screenshot({ path: path.join(shotDir, file), fullPage });
    if (fullPage) await this.page.evaluate(() => document.querySelectorAll('style').forEach((el) => { if (el.textContent.includes('.fi-topbar, .fi-topbar > nav')) el.remove(); })).catch(() => {});
    if (highlight) await this.unhighlight();
    this.steps.push({ n: this.n, title, desc, file, role: role || this.currentRoleKey(), url: display(this.page.url()), fields, notif, login });
    console.log(`  [${this.moduleId} #${this.n}] ${title}`);
  }

  currentRoleKey() {
    return Object.keys(this.sessions).find((k) => this.sessions[k].page === this.page);
  }

  async notifications() {
    const t = await this.page.locator('.fi-no-notification').allInnerTexts().catch(() => []);
    return t.map((s) => s.replace(/\s+/g, ' ').trim()).filter(Boolean);
  }

  // Screenshot hasil setelah tombol diklik (notifikasi + status terbaru).
  async result(title, desc) {
    await this.page.waitForTimeout(700);
    const notif = await this.notifications();
    await this.shot(title, desc, { notif });
    await this.checkErrors(notif);
  }

  // ---------- form helpers ----------
  wrapper(name) {
    return this.page.locator('.fi-fo-field-wrp').filter({ has: this.page.locator(`[id="data.${name}"], [id="mountedTableActionsData.0.${name}"], [id="mountedActionsData.0.${name}"]`) }).first();
  }

  async labelOf(wrapper, fallback) {
    const t = await wrapper.locator('label, .fi-fo-field-wrp-label').first().innerText({ timeout: 2000 }).catch(() => '');
    return cleanLabel(t) || fallback;
  }

  async select(name, text) {
    const w = this.wrapper(name);
    const choices = w.locator('.choices');
    if (await choices.count()) {
      await choices.first().click();
      const input = w.locator('input.choices__input--cloned');
      if (await input.count()) await input.fill(String(text).slice(0, 20));
      await this.page.waitForTimeout(900);
      const opt = w.locator('.choices__list--dropdown .choices__item--selectable', { hasText: text }).first();
      await opt.click({ timeout: 10000 });
    } else {
      const sel = w.locator('select').first();
      await sel.selectOption({ label: text }).catch(async () => sel.selectOption(text));
    }
    await this.page.waitForTimeout(400);
    const shown = cleanLabel(await w.locator('.choices__list--single .choices__item, select option:checked').first().innerText({ timeout: 2000 }).catch(() => text));
    this.filled.push([await this.labelOf(w, name), shown.replace(/Remove item$/i, '').trim() || text, 'Pilih']);
  }

  async fill(name, value) {
    const el = this.page.locator(`[id="data.${name}"], [id="mountedTableActionsData.0.${name}"]`).first();
    await el.fill(String(value));
    const w = this.page.locator('.fi-fo-field-wrp').filter({ has: el }).first();
    this.filled.push([await this.labelOf(w, name), String(value), 'Ketik']);
  }

  async upload(name, filePath) {
    const w = this.wrapper(name);
    await w.locator('input[type=file]').setInputFiles(filePath);
    await this.page.waitForTimeout(2500);
    this.filled.push([await this.labelOf(w, name), path.basename(filePath), 'Unggah file']);
  }

  // Klik tombol "New/Buat" di kanan atas halaman daftar, lalu dokumentasikan form kosong.
  async create(title, desc) {
    const btn = this.page.locator('.fi-header a[href$="/create"]').first();
    const text = (await btn.innerText().catch(() => '')).trim();
    await this.shot(text ? `Klik tombol "${text}"` : title, `${desc} Tombol berada di kanan atas halaman daftar.`, { highlight: btn });
    await btn.click();
    await settle(this.page, 1000);
    const labels = await this.page.locator('form .fi-fo-field-wrp label').allInnerTexts().catch(() => []);
    const list = [...new Set(labels.map(cleanLabel).filter(Boolean))];
    await this.shot('Form isian terbuka', `Form berisi field: ${list.join(', ') || '-'}. Field bertanda * wajib diisi.`, { fullPage: true });
    this.filled = [];
  }

  async submitForm(title, desc, { result } = {}) {
    const btn = this.page.locator('.fi-form-actions button[type=submit], form .fi-ac button[type=submit]').first();
    const label = cleanLabel(await btn.innerText().catch(() => '')) || 'Simpan';
    await this.shot(title, `${desc} Setelah semua field terisi seperti tabel di bawah, klik tombol "${label}" (kotak merah) di bagian bawah form.`, { highlight: btn, fullPage: true, fields: this.filled });
    this.filled = [];
    const before = this.page.url();
    await btn.click();
    // Tunggu sampai proses selesai: pindah halaman, muncul notifikasi, atau muncul pesan validasi.
    await this.page.waitForFunction((u) => location.href !== u || document.querySelector('.fi-no-notification, .fi-fo-field-wrp-error-message'), before, { timeout: 120000 }).catch(() => {});
    await settle(this.page, 1500);
    await this.result(result?.[0] || 'Data berhasil disimpan', result?.[1] || 'Muncul notifikasi hijau di kanan atas sebagai tanda data tersimpan.');
  }

  row(text) {
    let loc = this.page.locator('table tbody tr');
    for (const t of [].concat(text)) loc = loc.filter({ hasText: t });
    return loc.first();
  }

  // Klik action pada baris tabel; jika muncul dialog, isi field lalu konfirmasi; lalu screenshot hasilnya.
  async rowAction(rowText, label, title, desc, { modal, expectError = false, result } = {}) {
    this.expectError = expectError;
    const row = this.row(rowText);
    await row.waitFor({ timeout: 15000 });
    const btn = row.locator('.fi-ta-actions a, .fi-ta-actions button', { hasText: label }).first();
    const rowName = [].concat(rowText).join(' / ');
    await this.shot(title, `${desc} Cari baris "${rowName}" pada tabel, lalu klik tombol "${label}" di kolom aksi sebelah kanan baris (kotak merah).`, { highlight: btn });
    const before = this.page.url();
    await btn.click();
    await this.page.waitForFunction((u) => location.href !== u || document.querySelector('.fi-no-notification') || [...document.querySelectorAll('.fi-modal-window')].some((m) => m.offsetParent !== null), before, { timeout: 15000 }).catch(() => {});
    await settle(this.page, 900);
    const dialog = this.page.locator('.fi-modal-window:visible').last();
    if (await dialog.count()) {
      const fields = [];
      if (modal) {
        for (const [k, v] of Object.entries(modal)) {
          const field = dialog.locator(`[id$=".${k}"]`).first();
          const tag = await field.evaluate((el) => el.tagName).catch(() => '');
          if (tag === 'SELECT') await field.selectOption(String(v));
          else await field.fill(String(v));
          const lbl = cleanLabel(await field.evaluate((el) => el.closest('.fi-fo-field-wrp')?.querySelector('label')?.innerText || '').catch(() => ''));
          const shown = tag === 'SELECT' ? cleanLabel(await field.locator('option:checked').innerText().catch(() => v)) : String(v);
          fields.push([lbl || k, shown, tag === 'SELECT' ? 'Pilih' : 'Ketik']);
        }
      }
      const confirm = dialog.locator('.fi-modal-footer-actions button, .fi-modal-footer button').filter({ hasNotText: /cancel|batal/i }).first();
      const heading = cleanLabel(await dialog.locator('.fi-modal-heading').innerText().catch(() => ''));
      const cLabel = cleanLabel(await confirm.innerText().catch(() => '')) || 'Konfirmasi';
      await this.shot(`Dialog konfirmasi${heading ? ` "${heading}"` : ''}`, `Muncul dialog konfirmasi. ${fields.length ? 'Isi field sesuai tabel di bawah, lalu klik' : 'Klik'} tombol "${cLabel}" (kotak merah) untuk melanjutkan, atau "Batal" untuk membatalkan.`, { highlight: confirm, fields: fields.length ? fields : undefined });
      await confirm.click();
      await this.page.waitForFunction(() => document.querySelector('.fi-no-notification') || ![...document.querySelectorAll('.fi-modal-window')].some((m) => m.offsetParent !== null), null, { timeout: 120000 }).catch(() => {});
      await settle(this.page, 1300);
    }
    await this.page.waitForTimeout(500);
    await this.result(result?.[0] || `Hasil: ${label}`, result?.[1] || 'Sistem memproses aksi dan menampilkan notifikasi di kanan atas; status pada tabel ikut diperbarui.');
    this.expectError = false;
  }

  async dismissNotifications() {
    const closers = this.page.locator('.fi-no-notification button[type=button], .fi-no-notification .fi-icon-btn');
    for (let i = await closers.count(); i > 0; i -= 1) await closers.first().click().catch(() => {});
    await this.page.waitForTimeout(600);
  }

  async edit(rowText, title, desc) {
    const btn = this.row(rowText).locator('.fi-ta-actions a', { hasText: /^\s*(Edit|Ubah)\s*$/ }).first();
    await this.shot(title, `${desc} Klik tombol "Edit" pada baris "${[].concat(rowText).join(' / ')}" (kotak merah).`, { highlight: btn });
    await btn.click();
    await settle(this.page, 1000);
    await this.shot('Form edit terbuka', 'Form berisi data saat ini. Ubah field yang diperlukan saja.', { fullPage: true });
    this.filled = [];
  }

  async checkErrors(notifIn) {
    const body = await this.page.locator('body').innerText().catch(() => '');
    const m = /(Internal Server Error|SQLSTATE[^\n]{0,160}|Call to (a )?(undefined|member)[^\n]{0,160}|Undefined (variable|array key|property)[^\n]{0,120})/i.exec(body);
    if (m) this.issues.push(`[${this.currentRoleKey()}] ${m[0]} @ ${this.page.url()}`);
    const notif = notifIn || await this.notifications();
    for (const t of notif) {
      if (!this.expectError && /tidak dapat dilanjutkan|error|gagal/i.test(t)) this.issues.push(`[${this.currentRoleKey()}] notifikasi: ${t.slice(0, 250)} @ ${this.page.url()}`);
    }
    const errs = await this.page.locator('.fi-fo-field-wrp-error-message, [data-validation-error]').allInnerTexts().catch(() => []);
    if (errs.length) this.issues.push(`[${this.currentRoleKey()}] validasi: ${errs.join('; ').slice(0, 300)} @ ${this.page.url()}`);
    return { notif, errs };
  }

  async close() {
    for (const s of Object.values(this.sessions)) await s.context.close();
  }

  save(meta) {
    const file = path.join(dataDir, `${this.moduleId}.json`);
    fs.writeFileSync(file, JSON.stringify({ ...meta, id: this.moduleId, roles: this.usedRoles, steps: this.steps, issues: this.issues }, null, 2));
    console.log(`saved ${file} (${this.steps.length} steps, ${this.issues.length} issues)`);
  }
}

async function run(moduleId, meta, fn) {
  ensureDirs();
  for (const f of fs.readdirSync(shotDir)) if (f.startsWith(`${moduleId}-`)) fs.unlinkSync(path.join(shotDir, f));
  const browser = await launch();
  const flow = new Flow(moduleId, browser);
  try {
    await fn(flow);
  } catch (e) {
    flow.issues.push(`FATAL: ${e.message.split('\n')[0]}`);
    console.error(e);
    if (flow.page) await flow.shot('Error saat menjalankan alur', e.message.split('\n')[0]).catch(() => {});
  } finally {
    flow.save(meta);
    await flow.close();
    await browser.close();
  }
}

module.exports = { Flow, run, accounts };
