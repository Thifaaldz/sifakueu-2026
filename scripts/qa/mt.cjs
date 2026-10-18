// MT Platform Multi-Tenant — Super Admin membuat fakultas (tenant) baru beserta admin awal, lalu admin tenant login di subdomainnya.
const { execSync } = require('child_process');
const { run } = require('./flow.cjs');
const { root } = require('./lib.cjs');

const meta = {
  code: 'MT',
  title: 'Platform Multi-Tenant Fakultas',
  purpose: 'Mengelola fakultas sebagai tenant terpisah: membuat tenant baru (nama, kode, slug/subdomain, status), provisioning database tenant, membuat admin awal, mengaktifkan/menonaktifkan tenant, serta memantau audit. Dikerjakan oleh Super Admin di domain pusat; operasional harian dilakukan oleh admin di subdomain masing-masing fakultas.',
  actors: ['Super Admin', 'Admin Fakultas (tenant baru)'],
  testCase: 'Super Admin membuat tenant "Fakultas Teknik" (slug teknik) dengan admin awal admin.teknik@sifak.local, lalu admin tersebut login di https://teknik.sifakueu.test/admin.',
};

const tinker = (file) => execSync(`docker compose exec -T php php artisan tinker --execute='require "storage/app/${file}";'`, { cwd: root }).toString();

run('mt', meta, async (f) => {
  console.log(tinker('qa_reset_mt.php').trim());
  await f.as('superadmin');
  await f.clickMenu('Tenants', null, 'Halaman daftar fakultas/tenant yang terdaftar di platform.');
  await f.shot('Daftar tenant', 'Kolom: Fakultas, Kode, slug, subdomain, Database, status, dan waktu provisioning. Tombol aksi per baris: Buka lokal, Buat admin, Provision DB, Aktifkan/Nonaktifkan, Edit.', { fullPage: true });
  await f.create('Klik tombol tambah tenant', 'Membuat fakultas/tenant baru.');
  await f.fill('name', 'Fakultas Teknik');
  await f.fill('code', 'FT');
  await f.fill('slug', 'teknik');
  await f.page.locator('[id="data.slug"]').blur();
  await f.page.waitForTimeout(800);
  await f.select('status', 'Aktif');
  await f.fill('admin_name', 'Admin Fakultas Teknik');
  await f.fill('admin_email', 'admin.teknik@sifak.local');
  await f.fill('admin_password', 'Teknik#2026');
  await f.submitForm('Isi identitas fakultas & admin awal lalu klik Buat', 'Slug menjadi subdomain (teknik → teknik.sifakueu.test). Bagian "Admin Tenant Awal" membuat akun admin pertama tenant. Proses provisioning (membuat database tenant + migrasi) berjalan otomatis dan memerlukan beberapa detik.', { result: ['Tenant baru tersimpan', 'Tenant Fakultas Teknik muncul di daftar dengan subdomain teknik.sifakueu.test dan status Aktif.'] });
  await f.shot('Tombol "Buka lokal" pada tenant baru', 'Tombol "Buka lokal" membuka https://teknik.sifakueu.test/admin di tab baru. Di komputer lokal, jalankan ./scripts/sifak-local-setup.sh terlebih dahulu agar subdomain baru terdaftar di /etc/hosts.', { highlight: f.row('Fakultas Teknik').locator('.fi-ta-actions a', { hasText: 'Buka lokal' }) });

  // ---- Admin tenant baru login di subdomainnya ----
  await f.page.waitForTimeout(5000);
  await f.as('admin_teknik');
  await f.as('superadmin');
  await f.open('/tenants', 'Kembali ke daftar tenant.');
  await f.rowAction('Fakultas Teknik', 'Nonaktifkan', 'Menonaktifkan tenant (opsional)', 'Tenant yang dinonaktifkan tidak dapat diakses penggunanya. Gunakan bila fakultas belum siap/ditangguhkan.', { result: ['Tenant nonaktif', 'Status tenant berubah; tombol "Aktifkan" muncul untuk mengaktifkan kembali.'] });
  await f.rowAction('Fakultas Teknik', 'Aktifkan', 'Mengaktifkan kembali tenant', 'Klik Aktifkan agar tenant dapat dipakai lagi.', { result: ['Tenant aktif kembali', 'Status tenant kembali Aktif.'] });
  await f.clickMenu('Users', null, 'Daftar pengguna tingkat platform.');
  await f.shot('Daftar user platform', 'Menu ini hanya berisi pengguna tingkat platform (Super Admin). Akun pengguna fakultas, termasuk admin.teknik@sifak.local, tersimpan di database tenant masing-masing dan dikelola dari Panel Admin tenant (mis. https://teknik.sifakueu.test/admin).');
});
