// Wireframe low-fidelity (gaya Balsamiq) sesuai alur Proposal TA SIFAK Revisi 50 (subbab 4.1.10, Gambar 4.25–4.53).
// Berbeda dari proposal-wireframes.cjs, wireframe ini digambar dari HTML statis (tidak perlu aplikasi berjalan),
// karena alur Revisi 50 (approval penguji oleh Kaprodi, konfirmasi kesediaan dosen, dasbor M5 tanpa plotting,
// M4 tanpa penjadwalan kuliah) adalah rancangan antarmuka yang diharapkan.
// Jalankan: node scripts/qa/wireframe-revisi50.cjs [filter]
const fs = require('fs');
const path = require('path');
const { launch, root } = require('./lib.cjs');

const OUT = path.join(root, 'docs', 'mockup', 'wireframe_sistem');
const TENANT = 'https://esaunggul.sifak.id';
const CENTRAL = 'https://sifak.id';

// ---------- komponen ----------
const bar = (w = 120) => `<span class="bar" style="width:${w}px"></span>`;
const badge = (t) => `<span class="badge">${t}</span>`;
const btn = (t, p) => `<span class="btn${p ? ' p' : ''}">${t}</span>`;
const link = (t) => `<span class="lnk">${t}</span>`;
const xbox = (label = '', h = 200, w = '100%') => `<div class="x" style="height:${h}px;width:${typeof w === 'number' ? w + 'px' : w}">
<svg preserveAspectRatio="none" viewBox="0 0 100 100"><line x1="0" y1="0" x2="100" y2="100"/><line x1="100" y1="0" x2="0" y2="100"/></svg>${label ? `<span>${label}</span>` : ''}</div>`;
const cell = (c) => (typeof c === 'number' ? bar(c) : c);
const table = (heads, rows, opt = {}) => `<table class="tb">${opt.noHead ? '' : `<thead><tr>${heads.map((h) => `<th>${h}</th>`).join('')}</tr></thead>`}
<tbody>${rows.map((r, i) => `<tr${opt.hl === i ? ' class="hl"' : ''}>${r.map((c) => `<td>${cell(c)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
const card = (title, body, extra = '') => `<div class="card">${title ? `<div class="ch"><b>${title}</b><span>${extra}</span></div>` : ''}<div class="cb">${body}</div></div>`;
const field = (label, inner, req) => `<div class="fd"><label>${label}${req ? '<sup>*</sup>' : ''}</label>${inner}</div>`;
const input = (v = '', ph) => `<div class="in${ph ? ' ph' : ''}">${v}</div>`;
const select = (v, ph) => `<div class="in sel${ph ? ' ph' : ''}">${v}<i>▾</i></div>`;
const area = (v = '', h = 90) => `<div class="in ar" style="height:${h}px">${v}</div>`;
const check = (ok, t, d = '') => `<div class="ck"><span class="ci ${ok ? 'ok' : 'ng'}">${ok ? '✓' : '✗'}</span><div><b>${t}</b>${d ? `<small>${d}</small>` : ''}</div><span class="badge">${ok ? 'Hijau · Terpenuhi' : 'Merah · Belum'}</span></div>`;
const stat = (l, v, d = '') => `<div class="st"><small>${l}</small><b>${v}</b>${d ? `<em>${d}</em>` : ''}</div>`;
const grid = (n, items, gap = 16) => `<div class="g" style="grid-template-columns:repeat(${n},1fr);gap:${gap}px">${items.join('')}</div>`;
const cols = (tpl, items) => `<div class="g" style="grid-template-columns:${tpl};gap:16px">${items.join('')}</div>`;
const note = (t) => `<div class="note">✎ ${t}</div>`;
const tabs = (items, act = 0) => `<div class="tabs">${items.map((t, i) => `<span class="${i === act ? 'on' : ''}">${t}</span>`).join('')}</div>`;
const steps = (items, cur) => `<div class="steps">${items.map((t, i) => `<div class="sp ${i < cur ? 'done' : i === cur ? 'cur' : ''}"><span>${i < cur ? '✓' : i + 1}</span>${t}</div>`).join('<i></i>')}</div>`;
const prog = (pct, w = '100%') => `<div class="pg" style="width:${w}"><div style="width:${pct}%"></div></div>`;
const hbars = (rows) => `<div class="hb">${rows.map(([l, v, t]) => `<div><span>${l}</span>${prog(v)}<b>${t ?? v + '%'}</b></div>`).join('')}</div>`;
const modal = (title, body, foot = btn('Batal') + btn('Simpan', 1), w = 820) => `<div class="ov"><div class="md" style="width:${w}px"><div class="mh"><b>${title}</b><span>✕</span></div><div class="mb">${body}</div><div class="mf">${foot}</div></div></div>`;
const pager = () => `<div class="pgr"><span>Menampilkan 1 sampai 10 dari 48 hasil</span><span>Per halaman ${select('10')}</span><span class="pgn"><b>‹</b><b class="on">1</b><b>2</b><b>3</b><b>›</b></span></div>`;
const tblCard = (heads, rows, opt = {}) => `<div class="card"><div class="tbar">${opt.tabs || ''}<span style="flex:1"></span>${opt.filter !== false ? btn('⚲ Filter') : ''}${input('⌕ Cari', 1)}</div>${table(heads, rows, opt)}${opt.pager !== false ? pager() : ''}</div>`;

// ---------- navigasi per peran (Revisi 50) ----------
const NAV = {
  mhs: {
    user: 'Mahasiswa', menu: [
      ['', ['⌂ Beranda']],
      ['M1 Sidang', ['▤ Pendaftaran Sidang']],
      ['M2 Surat', ['✉ Pengajuan Surat']],
      ['M3 Monitoring', ['◔ Status Studi & Alert']],
      ['M4 KRS & KHS', ['⇪ Unggah KRS & KHS', '☰ Data KRS & KHS']],
      ['M6 Profiling', ['◎ Capaian CPL & Keahlian', '★ Rekomendasi Profil Lulusan', '✚ Keahlian Target']],
      ['M7 Tugas Akhir', ['✎ Judul & Pembimbing', '▦ Dokumen Bab TA', '⎙ Kompilasi Dokumen', '⌕ Repositori TA']],
    ],
  },
  dosen: {
    user: 'Dosen', menu: [
      ['', ['⌂ Beranda']],
      ['M1 Sidang', ['✆ Konfirmasi Penguji', '✓ Input Hasil Sidang']],
      ['M3 Monitoring', ['⚠ Alert Mahasiswa']],
      ['M5 Profil Dosen', ['☺ Profil Saya', '▤ Publikasi', '✪ Sertifikasi']],
      ['M7 Tugas Akhir', ['✋ Permintaan Pembimbingan', '✎ Review Bab TA', '⌕ Repositori TA']],
    ],
  },
  admin: {
    user: 'Admin Fakultas', menu: [
      ['', ['⌂ Beranda']],
      ['M1 Sidang', ['☑ Verifikasi Syarat Sidang', '✆ Konfirmasi Penguji', '▦ Jadwal Sidang', '⎙ Berita Acara']],
      ['M2 Surat', ['☰ Katalog & Template', '▣ Arsip Surat']],
      ['M3 Monitoring', ['◔ Status Studi', '⚠ Alert Akademik']],
      ['M4 KRS & KHS', ['☰ KRS & KHS Mahasiswa']],
      ['M5 Dosen', ['☺ Data Dosen', '⇪ Impor Publikasi']],
      ['M7 Tugas Akhir', ['▥ Progres Dokumen TA', '⌕ Repositori TA']],
    ],
  },
  kaprodi: {
    user: 'Kaprodi', menu: [
      ['', ['⌂ Beranda']],
      ['M1 Sidang', ['✔ Approval Penguji', '⇄ Ubah Penguji', '▦ Jadwal Sidang']],
      ['M2 Surat', ['✍ Persetujuan Surat']],
      ['M3 Monitoring', ['⚠ Mahasiswa Berisiko', '⚑ Alert & Eskalasi']],
      ['M5 Profiling Dosen', ['◕ Dasbor Rumpun Ilmu', '★ Rekomendasi Pengajar']],
      ['M6 Profiling Mhs', ['◎ Sebaran Profil Lulusan']],
      ['M7 Tugas Akhir', ['▥ Progres TA', '⌕ Repositori TA']],
    ],
  },
  superadmin: {
    user: 'Super Admin', menu: [
      ['', ['⌂ Dasbor Platform']],
      ['Manajemen Tenant', ['▣ Tenant Universitas', '☺ Admin Tenant', '⚙ Konfigurasi Tenant']],
      ['Sistem', ['☰ Log Audit', '⟳ Antrean & Scheduler']],
    ],
  },
};

const sidebar = (role, active) => `<aside class="sb"><div class="brand"><b>SIFAK</b><span>‹</span></div>
${NAV[role].menu.map(([g, items]) => `<div class="grp">${g ? `<h6>${g}</h6>` : ''}${items.map((it) => `<div class="it${it.includes(active) ? ' on' : ''}">${it}</div>`).join('')}</div>`).join('')}</aside>`;

const CSS = `
@import url('https://fonts.googleapis.com/css2?family=Balsamiq+Sans:ital,wght@0,400;0,700;1,400&display=swap');
html{filter:grayscale(1)}
*{box-sizing:border-box;margin:0;padding:0}
body{background:#fff;padding:14px;font-family:'Balsamiq Sans','Comic Neue','Comic Sans MS',cursive;color:#222;font-size:15px}
.win{border:2.5px solid #222;border-radius:10px;overflow:hidden;background:#fff}
.tt{position:relative;text-align:center;font-weight:700;font-size:15px;padding:7px;border-bottom:2px solid #222;background:#f1f1f1}
.tt b{position:absolute;right:12px;top:4px;font-size:19px}
.nav{display:flex;gap:8px;align-items:center;padding:8px 10px;border-bottom:2.5px solid #222}
.k{width:34px;height:30px;border:2px solid #222;border-radius:7px;display:grid;place-items:center;font-weight:700}
.url{flex:1;height:30px;border:2px solid #222;border-radius:7px;display:flex;align-items:center;padding:0 12px;font-size:14px}
.app{display:grid;grid-template-columns:280px 1fr;min-height:860px;position:relative}
.sb{background:#f4f4f4;border-right:2px solid #333;padding:0 14px 20px}
.brand{display:flex;justify-content:space-between;align-items:center;font-size:20px;padding:20px 4px 14px;border-bottom:2px solid #333;margin:0 -14px 8px;padding-left:18px;padding-right:18px}
.grp{margin-top:12px}.grp h6{font-size:13px;margin:6px 6px 4px}
.it{padding:7px 10px;border-radius:6px;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.it.on{background:#fff;outline:2px solid #333;font-weight:700}
.main{position:relative;min-width:0}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 24px;border-bottom:2px solid #333}
.top .tn{font-size:14px;border:2px solid #333;border-radius:6px;padding:4px 10px}
.top .r{display:flex;gap:12px;align-items:center}
.av{width:34px;height:34px;border-radius:50%;border:2px solid #333;display:grid;place-items:center;font-size:12px;font-weight:700}
.ct{padding:22px 28px 30px}
.bc{font-size:13px;color:#555;margin-bottom:4px}
.hd{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;margin-bottom:18px}
.hd h1{font-size:28px}.hd p{font-size:14px;color:#444;margin-top:4px}.hd .ac{display:flex;gap:8px;flex-wrap:wrap}
.g{display:grid;margin-bottom:16px}.g>.card,.g>.st{margin-bottom:0}
.card{border:2px solid #333;border-radius:6px;margin-bottom:16px;background:#fff;overflow:hidden}
.ch{display:flex;justify-content:space-between;align-items:center;padding:11px 16px;border-bottom:2px solid #333;background:#fafafa}
.ch span{font-size:13px}
.cb{padding:14px 16px}
.tbar{display:flex;gap:8px;align-items:center;padding:10px 12px;border-bottom:2px solid #333}
.tbar .in{width:240px}
.tb{width:100%;border-collapse:collapse;font-size:14px}
.tb th{background:#eee;text-align:left;padding:9px 12px;border-bottom:2px solid #333;white-space:nowrap}
.tb td{padding:9px 12px;border-bottom:1.5px solid #999;vertical-align:middle}
.tb tr.hl td{background:#ececec}
.bar{max-width:100%;display:inline-block;height:9px;border-radius:3px;background:#b9b9b9;vertical-align:middle;margin:3px 0}
.badge{display:inline-block;border:1.5px solid #333;border-radius:999px;padding:1px 10px;font-size:12.5px;white-space:nowrap;background:#fff}
.btn{display:inline-block;border:2px solid #333;border-radius:9px;padding:6px 14px;font-weight:700;font-size:14px;background:#fff;white-space:nowrap}
.btn.p{background:#dcdcdc}
.lnk{text-decoration:underline;font-size:13.5px;margin-right:10px;white-space:nowrap}
.x{position:relative;border:2px solid #333;border-radius:4px;background:#fff;overflow:hidden}
.x svg{position:absolute;inset:0;width:100%;height:100%}.x line{stroke:#333;stroke-width:1.2;vector-effect:non-scaling-stroke}
.x span{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);background:#fff;border:2px solid #333;border-radius:6px;padding:4px 12px;font-size:13px;font-weight:700;white-space:nowrap}
.fd{margin-bottom:12px}.fd label{display:block;font-size:14px;margin-bottom:5px;font-weight:700}.fd sup{color:#222}
.in{border:2px solid #333;border-radius:6px;padding:7px 12px;min-height:38px;font-size:14px;background:#fff;position:relative}
.in.ph{color:#888}.in.sel i{position:absolute;right:12px;top:7px;font-style:normal}
.ck{display:grid;grid-template-columns:32px 1fr auto;gap:10px;align-items:center;padding:9px 0;border-bottom:1.5px dashed #aaa}
.ck small{display:block;font-size:13px;color:#555}
.ci{width:28px;height:28px;border-radius:50%;border:2px solid #333;display:grid;place-items:center;font-weight:700}
.ci.ng{background:#d5d5d5}
.st{border:2px solid #333;border-radius:6px;padding:14px 16px;margin-bottom:16px}
.st small{display:block;font-size:13px}.st b{font-size:26px;display:block;margin:4px 0}.st em{font-size:12.5px;font-style:normal;color:#555}
.note{border:2px dashed #333;border-radius:8px;padding:9px 13px;font-size:13.5px;background:#f6f6f6;margin-bottom:16px}
.tabs{display:flex;border:2px solid #333;border-radius:8px;overflow:hidden;width:max-content}
.tabs span{padding:6px 16px;font-size:14px;border-right:2px solid #333}.tabs span:last-child{border-right:0}.tabs .on{background:#e0e0e0;font-weight:700}
.steps{display:flex;align-items:center;gap:6px;margin-bottom:16px;flex-wrap:wrap}
.steps i{flex:0 0 26px;height:2px;background:#333}
.sp{display:flex;align-items:center;gap:6px;font-size:13.5px;border:2px solid #333;border-radius:999px;padding:3px 12px 3px 4px}
.sp span{width:22px;height:22px;border-radius:50%;border:2px solid #333;display:grid;place-items:center;font-size:12px;font-weight:700}
.sp.done span{background:#d5d5d5}.sp.cur{background:#e9e9e9;font-weight:700}
.pg{height:12px;border:2px solid #333;border-radius:999px;overflow:hidden;display:inline-block;vertical-align:middle}.pg div{height:100%;background:#9a9a9a}
.hb>div{display:grid;grid-template-columns:200px 1fr 70px;gap:10px;align-items:center;font-size:14px;margin:8px 0}.hb b{text-align:right}
.pgr{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;font-size:13px}
.pgr .in{display:inline-block;min-height:30px;padding:3px 30px 3px 10px;margin-left:6px}.pgr .in i{top:3px;right:8px}
.pgn b{display:inline-block;border:2px solid #333;border-radius:6px;padding:1px 9px;margin-left:4px}.pgn .on{background:#ddd}
.ov{position:absolute;inset:0;background:rgba(120,120,120,.55);display:flex;justify-content:center;align-items:flex-start;padding-top:70px;z-index:5}
.md{background:#fff;border:2px solid #333;border-radius:8px}
.mh{display:flex;justify-content:space-between;padding:16px 20px;font-size:17px}
.mb{padding:4px 20px 8px}.mf{display:flex;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1.5px solid #999}
.doc{border:2px solid #333;padding:30px 40px;background:#fff;font-size:14px;line-height:1.6}
.cal{display:grid;grid-template-columns:70px repeat(5,1fr);border:2px solid #333;border-radius:6px;overflow:hidden;font-size:13px}
.cal>div{border-right:1.5px solid #aaa;border-bottom:1.5px solid #aaa;min-height:62px;padding:5px}
.cal .h{background:#eee;font-weight:700;min-height:auto;text-align:center}
.ev{border:2px solid #333;border-radius:6px;padding:3px 6px;background:#e6e6e6;font-size:12px;margin-bottom:3px}
.ev.free{background:#fff;border-style:dashed}
.chip{display:inline-block;border:2px solid #333;border-radius:999px;padding:2px 12px;margin:3px 4px 3px 0;font-size:13.5px}
.chip.on{background:#d9d9d9;font-weight:700}
.center{display:grid;place-items:center;min-height:760px;background:#fafafa}
.sm{font-size:13px;color:#555}
.mut{color:#666}
.err{border:2px solid #333;border-radius:6px;background:#e3e3e3;padding:8px 12px;font-size:13.5px;margin:6px 0 12px}
.ok{}
.list>div{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1.5px dashed #aaa;gap:10px}
.mob{width:390px}
.mob .mt{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;border-bottom:2px solid #333}
.mob .ct{padding:16px}
`;

function shell({ title, url, body, width = 1440 }) {
  return `<!doctype html><html><head><meta charset="utf-8"><style>${CSS}</style></head><body>
<div class="win" style="width:${width}px"><div class="tt">${title} - SIFAK<b>✕</b></div>
<div class="nav"><span class="k">←</span><span class="k">→</span><span class="k">C</span><div class="url">${url}</div></div>${body}</div></body></html>`;
}

function page(s) {
  const base = s.role === 'superadmin' ? CENTRAL : TENANT;
  const tenant = s.role === 'superadmin' ? 'Panel Pusat Platform' : 'Universitas Esa Unggul · Fakultas Ilmu Komputer';
  const main = `<div class="main"><div class="top"><span class="tn">${tenant}</span><div class="r">${input('⌕ Cari', 1).replace('class="in', 'style="width:260px" class="in')}<span>🔔</span><span class="av">${NAV[s.role].user.split(' ').map((w) => w[0]).join('')}</span><span class="sm">${NAV[s.role].user}</span></div></div>
<div class="ct"><div class="bc">${s.crumb || ''}</div><div class="hd"><div><h1>${s.heading}</h1>${s.sub ? `<p>${s.sub}</p>` : ''}</div><div class="ac">${s.actions || ''}</div></div>${s.body}</div>${s.modal || ''}</div>`;
  return shell({ title: s.heading, url: base + s.path, body: `<div class="app">${sidebar(s.role, s.active)}${main}</div>` });
}

// ---------- layar ----------
const mhsRows = (n) => Array.from({ length: n }, (_, i) => i);
const S = [];
const add = (file, spec) => S.push([file, spec]);

// 4.1.10.1 Antarmuka umum
add('00_Umum/4.25_Login_Tenant_Universitas_Esa_Unggul.png', { raw: shell({ title: 'Masuk', url: TENANT + '/login', body: `<div class="center"><div class="card" style="width:460px"><div class="cb" style="padding:30px">
<div style="display:flex;justify-content:center;margin-bottom:14px">${xbox('Logo Universitas', 90, 90)}</div>
<h2 style="text-align:center;font-size:24px">Masuk ke SIFAK</h2><p class="sm" style="text-align:center;margin:4px 0 20px">Universitas Esa Unggul · esaunggul.sifak.id</p>
${field('Alamat email', input('nama@esaunggul.ac.id'), 1)}${field('Kata sandi', input('••••••••'), 1)}
<div style="display:flex;justify-content:space-between;font-size:14px;margin:6px 0 18px"><span>☐ Ingat saya</span>${link('Lupa kata sandi?')}</div>
<div class="btn p" style="display:block;text-align:center;padding:9px">Masuk</div>
<p class="sm" style="text-align:center;margin-top:16px">Setelah masuk, pengguna diarahkan ke panel sesuai peran (Mahasiswa, Dosen, Admin Fakultas, Kaprodi/Dekan/WD).</p></div></div></div>` }) });

add('00_Umum/4.26_Halaman_Tenant_Tidak_Tersedia.png', { raw: shell({ title: 'Tenant Tidak Tersedia', url: 'https://kampusx.sifak.id/login', body: `<div class="center"><div style="width:560px;text-align:center">
<div style="display:flex;justify-content:center;margin-bottom:18px">${xbox('Ilustrasi', 160, 220)}</div>
<h2 style="font-size:28px">Tenant tidak tersedia</h2>
<p style="margin:10px 0 6px">Subdomain <b>kampusx.sifak.id</b> belum terdaftar atau tenant universitas sedang dinonaktifkan.</p>
<p class="sm" style="margin-bottom:20px">Hubungi administrator universitas Anda atau pengelola platform SIFAK.</p>
${btn('← Kembali ke sifak.id', 1)}</div></div>` }) });

// 4.1.10.2 M1 Sidang
add('M1_Sidang/4.27_Mahasiswa_Pendaftaran_Sidang_Validasi_Syarat.png', {
  role: 'mhs', active: 'Pendaftaran Sidang', path: '/mahasiswa/sidang-registrations/create', crumb: 'M1 Sidang › Pendaftaran Sidang › Daftar',
  heading: 'Pendaftaran Sidang', sub: 'Isi formulir; sistem memvalidasi syarat secara otomatis.',
  body: cols('1.1fr 1fr', [
    card('Formulir Pendaftaran', field('Jenis sidang', `<span class="chip on">◉ Seminar Proposal</span><span class="chip">○ Sidang TA</span>`, 1)
      + field('Judul tugas akhir', input('Sistem Rekomendasi Topik TA Berbasis TF-IDF'), 1)
      + field('Dosen pembimbing', input('Dr. Pembimbing, M.Kom (terkunci dari M7)'))
      + field('Dokumen TA hasil kompilasi (M7)', input('📄 TA_Bab1-3_v4.pdf  · tersambung otomatis'))
      + field('Berkas pendukung', `<div class="g" style="grid-template-columns:1fr 1fr;gap:8px">${input('⇪ Transkrip / KHS')}${input('⇪ Lembar persetujuan pembimbing')}${input('⇪ Bukti bebas administrasi')}${input('⇪ Pilih berkas…', 1)}</div>`, 1)
      + `<div style="display:flex;gap:8px;justify-content:flex-end">${btn('Batal')}${btn('Daftar Sidang', 1)}</div>`),
    card('Hasil Validasi Syarat', check(1, 'SKS lulus ≥ 110', 'SKS saat ini: 124') + check(1, 'IPK ≥ 2,75', 'IPK saat ini: 3,21') + check(1, 'Mata kuliah prasyarat lulus', 'Metodologi Penelitian (A-)')
      + check(0, 'Kelengkapan berkas', 'Bukti bebas administrasi belum diunggah')
      + `<div class="err">✗ Pendaftaran belum dapat dikirim. Alasan: berkas "Bukti bebas administrasi" belum lengkap.</div>`
      + note('Indikator hijau/merah diperbarui langsung saat formulir diisi. Pendaftaran yang ditolak menampilkan alasan agar mahasiswa melengkapinya.'), 'Diperiksa otomatis'),
  ]),
});

add('M1_Sidang/4.28_Kaprodi_Antrean_Verifikasi_Approval_Rekomendasi_Penguji.png', {
  role: 'kaprodi', active: 'Approval Penguji', path: '/pimpinan/sidang-registrations', crumb: 'M1 Sidang › Approval Penguji',
  heading: 'Antrean Verifikasi & Penetapan Penguji', sub: 'Pendaftaran memenuhi syarat beserta rekomendasi dosen penguji dari profiling dosen (M5).',
  body: steps(['Syarat valid', 'Rekomendasi sistem', 'Approval Kaprodi', 'Konfirmasi kesediaan dosen', 'Cek & jadwal'], 2)
    + tblCard(['NIM', 'Mahasiswa', 'Jenis', 'Judul', 'Rumpun judul', 'Status', 'Aksi'], [
      [80, 130, badge('Sempro'), 220, badge('AI & Sains Data'), badge('Menunggu approval'), link('Tinjau Rekomendasi')],
      [80, 120, badge('Sidang TA'), 200, badge('Rekayasa PL'), badge('Menunggu approval'), link('Tinjau Rekomendasi')],
      [80, 140, badge('Sempro'), 230, badge('Sistem Informasi'), badge('Disetujui'), link('Lihat')],
      [80, 110, badge('Sempro'), 180, badge('Jaringan'), badge('Dikembalikan dosen'), link('Ubah Penguji')],
    ], { tabs: tabs(['Menunggu approval (2)', 'Disetujui', 'Perlu diubah (1)']), pager: false }),
  modal: modal('Tinjau Rekomendasi Penguji — Sempro · NIM 2021xxxx', `<p class="sm" style="margin-bottom:10px">Judul: <b>Sistem Rekomendasi Topik TA Berbasis TF-IDF</b> · Rumpun: AI & Sains Data · Pembimbing: Dr. Pembimbing</p>`
    + table(['Pilih', 'Dosen', 'Rumpun ilmu', 'Skor kecocokan', 'Beban sidang', 'Jadwal'], [
      ['☑', 'Dr. Dosen A, M.Kom', 'AI & Sains Data', '0,92', '4 / 10', badge('Tersedia')],
      ['☑', 'Dosen B, M.Sc', 'AI & Sains Data', '0,88', '7 / 10', badge('Tersedia')],
      ['☐', 'Dr. Dosen C', 'AI & Sains Data', '0,85', '10 / 10', badge('Batas tercapai')],
      ['☐', 'Dr. Pembimbing', 'AI & Sains Data', '0,95', '3 / 10', badge('Pembimbing — ditolak')],
      ['☐', 'Dosen D, M.T', 'Rekayasa PL', '0,71', '2 / 10', badge('Tersedia')],
    ])
    + `<div style="margin-top:12px">${note('Hanya dosen yang rumpun ilmunya sejalan, belum mencapai 10 sidang, dan bukan pembimbing yang dapat dipilih. Setelah disetujui, Admin Fakultas atau sistem menghubungi dosen untuk konfirmasi kesediaan.')}</div>`,
  btn('Batal') + btn('Ubah Pilihan') + btn('✔ Setujui Rekomendasi', 1), 980),
});

add('M1_Sidang/4.28a_AdminFakultas_Konfirmasi_Kesediaan_Penguji.png', {
  role: 'admin', active: 'Konfirmasi Penguji', path: '/admin/sidang-assignments', crumb: 'M1 Sidang › Konfirmasi Penguji (tambahan)',
  heading: 'Konfirmasi Kesediaan Penguji', sub: 'Penguji yang telah disetujui Kaprodi dihubungi untuk memperoleh konfirmasi kesediaan.',
  actions: btn('✉ Kirim Notifikasi Massal'),
  body: grid(4, [stat('Menunggu konfirmasi', '6'), stat('Bersedia', '14'), stat('Tidak bersedia', '2', 'perlu tindak lanjut ke Kaprodi'), stat('Melewati batas respons', '1', '> 2 hari')])
    + tblCard(['Mahasiswa', 'Jenis', 'Penguji', 'Disetujui Kaprodi', 'Dihubungi via', 'Status kesediaan', 'Aksi'], [
      [130, badge('Sempro'), 'Dr. Dosen A, M.Kom', '02 Nov 2026', 'Notifikasi sistem', badge('Bersedia'), link('Lihat')],
      [130, badge('Sempro'), 'Dosen B, M.Sc', '02 Nov 2026', 'Telepon (Admin)', badge('Menunggu'), link('Hubungi') + link('Catat Respons')],
      [120, badge('Sidang TA'), 'Dosen E, M.Kom', '01 Nov 2026', 'Notifikasi sistem', badge('Tidak bersedia'), link('Teruskan ke Kaprodi')],
      [140, badge('Sidang TA'), 'Dr. Dosen F', '31 Okt 2026', 'Notifikasi sistem', badge('Menunggu > 2 hari'), link('Kirim Ulang') + link('Hubungi')],
    ], { hl: 2, pager: false })
    + note('Dosen tidak bersedia → Admin Fakultas menindaklanjuti ke Kaprodi agar penguji diubah berdasarkan daftar rekomendasi; dosen pengganti kemudian dihubungi kembali.'),
});

add('M1_Sidang/4.28b_Dosen_Konfirmasi_Kesediaan_Menguji.png', {
  role: 'dosen', active: 'Konfirmasi Penguji', path: '/dosen/sidang-assignments', crumb: 'M1 Sidang › Konfirmasi Penguji (tambahan)',
  heading: 'Permintaan Menguji', sub: 'Konfirmasi kesediaan sebagai dosen penguji. Beban sidang Anda semester ini: 4 / 10.',
  body: tblCard(['Mahasiswa', 'Jenis', 'Judul', 'Usulan waktu', 'Status', 'Aksi'], [
    [130, badge('Sempro'), 220, 'Kamis, 12 Nov 2026 · 09.00', badge('Menunggu konfirmasi'), btn('Tanggapi', 1)],
    [120, badge('Sidang TA'), 200, 'Senin, 16 Nov 2026 · 13.00', badge('Bersedia'), link('Lihat')],
  ], { pager: false, filter: false }),
  modal: modal('Konfirmasi Kesediaan Menguji', field('Mahasiswa / judul', input('2021xxxx · Sistem Rekomendasi Topik TA Berbasis TF-IDF'))
    + field('Kesediaan', `<span class="chip on">◉ Bersedia</span><span class="chip">○ Tidak bersedia</span>`, 1)
    + field('Alasan (wajib jika tidak bersedia)', area('', 70))
    + note('Jawaban "Tidak bersedia" dikirim ke Admin Fakultas untuk diteruskan kepada Kaprodi.'), btn('Batal') + btn('Kirim Konfirmasi', 1), 680),
});

add('M1_Sidang/4.28c_Kaprodi_Ubah_Penguji_Validasi.png', {
  role: 'kaprodi', active: 'Ubah Penguji', path: '/pimpinan/sidang-registrations', crumb: 'M1 Sidang › Ubah Penguji (tambahan)',
  heading: 'Ubah Penguji', sub: 'Penguji tidak bersedia atau penetapan tidak lolos pemeriksaan dikembalikan ke Kaprodi.',
  body: tblCard(['Mahasiswa', 'Jenis', 'Penguji semula', 'Alasan dikembalikan', 'Aksi'], [
    [130, badge('Sidang TA'), 'Dosen E, M.Kom', 'Dosen tidak bersedia (cuti)', btn('Ubah Penguji', 1)],
    [120, badge('Sempro'), 'Dr. Dosen C', 'Mencapai batas 10 sidang', btn('Ubah Penguji', 1)],
  ], { pager: false, filter: false }),
  modal: modal('Ubah Penguji — Sidang TA · NIM 2020xxxx', field('Penguji pengganti (dari daftar rekomendasi)', select('Pilih dosen…', 1), 1)
    + `<div class="card" style="margin:-4px 0 12px"><div class="cb list">
<div><span>★ Dosen D, M.T — Rekayasa PL (0,81)</span><span class="badge">3 / 10 · tersedia</span></div>
<div><span>★ Dr. Dosen G — Rekayasa PL (0,78)</span><span class="badge">5 / 10 · tersedia</span></div>
<div class="mut"><span>✗ Dr. Pembimbing — Rekayasa PL (0,93)</span><span class="badge">Pembimbing</span></div>
<div class="mut"><span>✗ Dr. Dosen C — Rekayasa PL (0,80)</span><span class="badge">10 / 10</span></div></div></div>`
    + `<div class="err">✗ Contoh validasi: "Penguji tidak boleh sama dengan pembimbing" · "Dosen telah mencapai batas 10 sidang" · "Jadwal berbenturan".</div>`
    + field('Catatan untuk Admin Fakultas', area('Mohon hubungi dosen pengganti.', 60)), btn('Batal') + btn('Simpan & Kirim untuk Konfirmasi', 1), 820),
});

const calCell = (ev) => `<div>${ev || ''}</div>`;
add('M1_Sidang/4.29_AdminFakultas_Kalender_Jadwal_Sidang.png', {
  role: 'admin', active: 'Jadwal Sidang', path: '/admin/sidang-schedules', crumb: 'M1 Sidang › Jadwal Sidang',
  heading: 'Kalender Jadwal Sidang', sub: 'Sistem mengusulkan slot bebas bentrok (penguji, pembimbing, mahasiswa, ruang).',
  actions: btn('⟳ Susun Jadwal Otomatis') + btn('+ Atur Manual', 1),
  body: `<div style="display:flex;gap:10px;align-items:center;margin-bottom:12px">${btn('‹')}<b>9 – 13 November 2026</b>${btn('›')}<span style="flex:1"></span>${tabs(['Hari', 'Minggu', 'Bulan'], 1)}</div>`
    + cols('1fr 330px', [
      `<div class="cal"><div class="h"></div><div class="h">Sen 9</div><div class="h">Sel 10</div><div class="h">Rab 11</div><div class="h">Kam 12</div><div class="h">Jum 13</div>
${['08.00', '10.00', '13.00', '15.00'].map((t, r) => `<div class="h" style="text-align:left">${t}</div>` + [0, 1, 2, 3, 4].map((c) => calCell(
        (r === 0 && c === 1) ? '<div class="ev">Sempro · R.301<br>Penguji A, B</div>'
          : (r === 0 && c === 3) ? '<div class="ev free">Usulan · Sempro 2021xxxx<br>R.302 · bebas bentrok</div>'
            : (r === 1 && c === 0) ? '<div class="ev">Sidang TA · R.205</div>'
              : (r === 2 && c === 2) ? '<div class="ev">Sempro · Daring</div><div class="ev">Sidang TA · R.301</div>'
                : (r === 3 && c === 4) ? '<div class="ev free">Usulan · Sidang TA 2020xxxx</div>' : '')).join('')).join('')}</div>`,
      card('Usulan Jadwal Terpilih', `<p><b>Sempro · 2021xxxx</b></p><p class="sm">Kamis, 12 Nov 2026 · 08.00–09.30 · Ruang 302</p>
${check(1, 'Penguji bukan pembimbing')}${check(1, 'Tidak bentrok jadwal')}${check(1, 'Beban penguji < 10 sidang')}${check(1, 'Semua penguji bersedia')}
<div style="display:flex;gap:8px;margin-top:14px">${btn('✎ Ubah Manual')}${btn('✔ Setujui Jadwal', 1)}</div>
<p class="sm" style="margin-top:10px">Setelah disetujui, notifikasi dikirim ke mahasiswa, pembimbing, dan penguji.</p>`),
    ]),
});

add('M1_Sidang/4.30_Dosen_Input_Hasil_Sidang_Berita_Acara.png', {
  role: 'dosen', active: 'Input Hasil Sidang', path: '/dosen/sidang-results/create', crumb: 'M1 Sidang › Input Hasil Sidang',
  heading: 'Input Hasil Sidang', sub: 'Sidang TA · 2020xxxx · Senin, 16 Nov 2026 · Ruang 205',
  body: cols('1.2fr 1fr', [
    card('Penilaian Penguji', field('Keputusan', `<span class="chip on">◉ Lulus</span><span class="chip">○ Lulus dengan revisi</span><span class="chip">○ Tidak lulus</span>`, 1)
      + table(['Komponen', 'Bobot', 'Nilai'], [['Penguasaan materi', '40%', input('85')], ['Presentasi', '20%', input('80')], ['Kualitas naskah', '40%', input('82')]])
      + `<div style="margin-top:12px">${field('Catatan revisi', area('Perbaiki bab 4 bagian evaluasi model…', 80))}</div>`
      + `<div style="display:flex;justify-content:flex-end;gap:8px">${btn('Simpan Draf')}${btn('Kirim Hasil', 1)}</div>`),
    card('Pratinjau Berita Acara (PDF)', `<div class="doc" style="padding:18px 22px"><p style="text-align:center"><b>BERITA ACARA SIDANG TUGAS AKHIR</b></p><p class="sm" style="text-align:center">No. 045/BA-TA/FIK/XI/2026</p><br>${bar(260)}<br>${bar(220)}<br>${bar(240)}<br><br>Keputusan: <b>LULUS</b> · Nilai akhir 82,4 (A-)<br><br><div style="display:flex;justify-content:space-between">${xbox('TTD Penguji 1', 50, 120)}${xbox('TTD Penguji 2', 50, 120)}</div></div>
<p class="sm" style="margin-top:10px">Setelah seluruh penguji mengirim, sistem membuat PDF berita acara, memperbarui status studi, dan mengarsipkan dokumen TA ke M7.</p><div style="margin-top:10px">${btn('⬇ Unduh PDF')}</div>`),
  ]),
});

// 4.1.10.3 M2 Surat
add('M2_Surat_Menyurat/4.31_Mahasiswa_Katalog_Pengajuan_Surat.png', {
  role: 'mhs', active: 'Pengajuan Surat', path: '/mahasiswa/surats/create', crumb: 'M2 Surat › Pengajuan Surat › Buat',
  heading: 'Ajukan Surat', sub: 'Pilih jenis surat dari katalog; template diisi otomatis dengan data pemohon.',
  body: cols('1fr 1.1fr', [
    card('Katalog Jenis Surat', `<div class="list">${['Surat Keterangan Aktif Kuliah', 'Surat Izin Penelitian / Survei', 'Surat Pengantar Magang', 'Surat Rekomendasi Beasiswa', 'Surat Keterangan Lulus Sementara'].map((t, i) => `<div><span>${i === 1 ? '◉' : '○'} ${t}</span><span class="badge">${i === 1 ? 'Dipilih' : '2 tingkat persetujuan'}</span></div>`).join('')}</div>`),
    card('Formulir — Surat Izin Penelitian', field('Nama / NIM', input('Data pemohon terisi otomatis'))
      + field('Instansi tujuan', input('PT Contoh Data Indonesia'), 1) + field('Keperluan', area('Pengambilan data untuk tugas akhir', 60), 1)
      + field('Lampiran', input('⇪ proposal_singkat.pdf')) + field('Alur persetujuan', steps(['Kaprodi', 'Wakil Dekan', 'Terbit'], 0))
      + `<div style="display:flex;justify-content:flex-end;gap:8px">${btn('Pratinjau')}${btn('Kirim Pengajuan', 1)}</div>`),
  ]),
});

add('M2_Surat_Menyurat/4.32_Kaprodi_Persetujuan_Surat_Berjenjang.png', {
  role: 'kaprodi', active: 'Persetujuan Surat', path: '/pimpinan/surats', crumb: 'M2 Surat › Persetujuan Surat',
  heading: 'Persetujuan Surat', sub: 'Rute persetujuan berjenjang dibentuk dari konfigurasi tenant.',
  body: tblCard(['Tanggal', 'Pemohon', 'Jenis surat', 'Tahap', 'Status', 'Aksi'], [
    ['03 Nov', 130, 'Izin Penelitian', steps(['Kaprodi', 'WD', 'Terbit'], 0).replace('margin-bottom:16px', ''), badge('Menunggu Anda'), btn('✔ Setujui', 1) + ' ' + btn('↩ Kembalikan')],
    ['02 Nov', 120, 'Aktif Kuliah', 'Kaprodi', badge('Menunggu Anda'), btn('✔ Setujui', 1) + ' ' + btn('↩ Kembalikan')],
    ['01 Nov', 140, 'Pengantar Magang', 'Wakil Dekan', badge('Diteruskan'), link('Lihat')],
    ['30 Okt', 110, 'Rekomendasi Beasiswa', '—', badge('Terbit'), link('Lihat')],
  ], { tabs: tabs(['Menunggu (2)', 'Diteruskan', 'Dikembalikan', 'Terbit']) }),
});

add('M2_Surat_Menyurat/4.32a_Kaprodi_Kembalikan_Catatan_Perbaikan.png', {
  role: 'kaprodi', active: 'Persetujuan Surat', path: '/pimpinan/surats', crumb: 'M2 Surat › Persetujuan Surat (tambahan)',
  heading: 'Persetujuan Surat', sub: 'Surat yang tidak disetujui dikembalikan dengan catatan perbaikan.',
  body: tblCard(['Tanggal', 'Pemohon', 'Jenis surat', 'Status', 'Aksi'], [['03 Nov', 130, 'Izin Penelitian', badge('Menunggu Anda'), btn('Setujui') + ' ' + btn('Kembalikan')], ['02 Nov', 120, 'Aktif Kuliah', badge('Menunggu Anda'), btn('Setujui') + ' ' + btn('Kembalikan')]], { pager: false }),
  modal: modal('Kembalikan Pengajuan Surat', field('Catatan perbaikan', area('Lampirkan surat persetujuan pembimbing dan perbaiki nama instansi tujuan.', 100), 1) + note('Pemohon menerima notifikasi dan dapat mengirim ulang pengajuan setelah diperbaiki.'), btn('Batal') + btn('Kembalikan ke Pemohon', 1), 640),
});

add('M2_Surat_Menyurat/4.33_Surat_PDF_Nomor_Otomatis.png', {
  role: 'mhs', active: 'Pengajuan Surat', path: '/mahasiswa/surats/128', crumb: 'M2 Surat › Pengajuan Surat › Detail',
  heading: 'Surat Izin Penelitian', sub: 'Status: Terbit · Nomor dibuat otomatis, unik, dan berurutan.', actions: btn('⬇ Unduh PDF', 1),
  body: cols('1fr 320px', [
    `<div class="doc"><div style="display:flex;gap:14px;align-items:center;border-bottom:2px solid #333;padding-bottom:10px">${xbox('Logo', 60, 60)}<div><b>UNIVERSITAS ESA UNGGUL</b><br><span class="sm">Fakultas Ilmu Komputer</span></div></div><br>
<p>Nomor : <b>0128/FIK/SP/XI/2026</b><br>Perihal : Izin Penelitian</p><br>${bar(500)}<br>${bar(460)}<br>${bar(520)}<br>${bar(380)}<br><br>${bar(480)}<br>${bar(300)}<br><br>
<div style="display:flex;justify-content:flex-end;gap:16px;align-items:flex-end"><div style="text-align:center">${xbox('QR Verifikasi', 90, 90)}</div><div>Wakil Dekan<br><br>${bar(160)}</div></div></div>`,
    card('Riwayat Persetujuan', `<div class="list"><div><span>Diajukan</span><span class="sm">03 Nov 09.12</span></div><div><span>✓ Kaprodi</span><span class="sm">03 Nov 11.40</span></div><div><span>✓ Wakil Dekan</span><span class="sm">03 Nov 14.05</span></div><div><span>Nomor & PDF dibuat</span><span class="sm">03 Nov 14.05</span></div><div><span>Diarsipkan + notifikasi</span><span class="sm">03 Nov 14.06</span></div></div>`),
  ]),
});

add('M2_Surat_Menyurat/4.33a_Halaman_Publik_Verifikasi_QR.png', {
  raw: shell({ title: 'Verifikasi Surat', url: TENANT + '/verify/letter/xxxxxxxx', body: `<div class="center"><div class="card" style="width:560px"><div class="cb" style="padding:26px"><div style="display:flex;gap:12px;align-items:center"><span class="ci ok" style="width:40px;height:40px;font-size:20px">✓</span><h2>Surat terverifikasi asli</h2></div><br>
${table(['', ''], [['Nomor', '0128/FIK/SP/XI/2026'], ['Jenis', 'Surat Izin Penelitian'], ['Pemohon', bar(160)], ['Ditandatangani', 'Wakil Dekan · 03 Nov 2026'], ['Penerbit', 'Universitas Esa Unggul']], { noHead: true })}
<p class="sm" style="margin-top:12px">Halaman publik (tambahan) — dibuka dengan memindai QR pada surat PDF.</p></div></div></div>` }),
});

add('M2_Surat_Menyurat/4.34_AdminFakultas_Arsip_Surat_Jejak_Audit.png', {
  role: 'admin', active: 'Arsip Surat', path: '/admin/letter-archives', crumb: 'M2 Surat › Arsip Surat',
  heading: 'Arsip Surat', sub: 'Seluruh surat terbit beserta jejak audit (siapa, kapan, apa).',
  body: cols('1.5fr 1fr', [
    tblCard(['Nomor', 'Jenis', 'Pemohon', 'Terbit', 'Aksi'], [['0128/FIK/SP/XI/2026', 'Izin Penelitian', 120, '03 Nov', link('PDF') + link('Audit')], ['0127/FIK/SK/XI/2026', 'Aktif Kuliah', 110, '02 Nov', link('PDF') + link('Audit')], ['0126/FIK/SP/X/2026', 'Pengantar Magang', 130, '31 Okt', link('PDF') + link('Audit')], ['0125/FIK/SR/X/2026', 'Rekomendasi Beasiswa', 100, '30 Okt', link('PDF') + link('Audit')]], { hl: 0 }),
    card('Jejak Audit — 0128/FIK/SP/XI/2026', table(['Waktu', 'Pengguna', 'Aksi'], [['03 Nov 09.12', 'Mahasiswa', 'Membuat pengajuan'], ['03 Nov 11.40', 'Kaprodi', 'Menyetujui'], ['03 Nov 14.05', 'Wakil Dekan', 'Menyetujui'], ['03 Nov 14.05', 'Sistem', 'Nomor & PDF dibuat'], ['03 Nov 14.06', 'Sistem', 'Diarsipkan, notifikasi']])),
  ]),
});

// 4.1.10.4 M3
add('M3_Monitoring_Alert/4.35_Mahasiswa_Dasbor_Studi_Alert.png', {
  role: 'mhs', active: 'Status Studi', path: '/mahasiswa', crumb: 'Beranda',
  heading: 'Dasbor Studi', sub: 'Diperbarui otomatis setiap data KHS tersimpan.',
  body: grid(4, [stat('IPK', '3,21', 'ambang ≥ 2,75'), stat('SKS lulus', '124 / 144', '86% kurikulum'), stat('Semester', '7', 'batas lama studi 14'), stat('Status Sempro', 'Terdaftar', 'jadwal 12 Nov')])
    + cols('1.4fr 1fr', [card('Tren IPK per Semester', xbox('Grafik', 230)), card('Alert Aktif', `<div class="list"><div><span>⚠ <b>Sedang</b> · SKS semester 6 di bawah target</span><span class="badge">Dibuka</span></div><div><span>ⓘ <b>Rendah</b> · Segera daftar Sempro</span><span class="badge">Ditindaklanjuti</span></div></div><p class="sm" style="margin-top:10px">Tindak lanjut dicatat oleh dosen PA.</p>`)])
    + card('Progres Kurikulum', hbars([['SKS wajib', 88], ['SKS pilihan', 70], ['Mata kuliah prasyarat TA', 100]])),
});

add('M3_Monitoring_Alert/4.36_Kaprodi_Daftar_Mahasiswa_Berisiko.png', {
  role: 'kaprodi', active: 'Mahasiswa Berisiko', path: '/pimpinan/monitoring-snapshots', crumb: 'M3 Monitoring › Mahasiswa Berisiko',
  heading: 'Mahasiswa Berisiko Terlambat Lulus', sub: 'Rule engine membandingkan IPK, SKS lulus, dan status sempro dengan ambang tenant.',
  body: grid(3, [stat('Risiko tinggi', '12'), stat('Risiko sedang', '31'), stat('Risiko rendah', '58')])
    + tblCard(['NIM', 'Nama', 'Angkatan', 'IPK', 'SKS lulus', 'Lama studi', 'Tingkat risiko', 'Aksi'], mhsRows(6).map((i) => [80, 130, 2019 + (i % 3), ['2,41', '2,63', '2,70', '2,85', '3,01', '2,58'][i], ['88', '96', '102', '110', '118', '90'][i], `${12 - (i % 4)} smt`, badge(['Tinggi', 'Tinggi', 'Sedang', 'Sedang', 'Rendah', 'Tinggi'][i]), link('Detail')]), { tabs: tabs(['Semua', 'Tinggi', 'Sedang', 'Rendah']) }),
});

add('M3_Monitoring_Alert/4.37_Kaprodi_Detail_Alert_Eskalasi_Tindak_Lanjut.png', {
  role: 'kaprodi', active: 'Alert & Eskalasi', path: '/pimpinan/alerts/57', crumb: 'M3 Monitoring › Alert & Eskalasi › Detail',
  heading: 'Detail Alert #57', sub: 'Risiko Tinggi · IPK di bawah ambang · Dieskalasi otomatis ke Kaprodi',
  body: cols('1fr 1fr', [
    card('Informasi Alert', table(['', ''], [['Mahasiswa', bar(160)], ['Aturan dilanggar', 'IPK 2,41 < 2,75 ; SKS 88 < 100 (smt 9)'], ['Dibuat', '20 Okt 2026 (notifikasi ke dosen PA)'], ['Batas tindak lanjut', '27 Okt 2026'], ['Eskalasi', badge('Ke Kaprodi · 28 Okt 2026')], ['Status', badge('Dieskalasi')]], { noHead: true })
      + `<div style="margin-top:14px">${steps(['Dibuat', 'Notifikasi PA', 'Lewat batas', 'Eskalasi Kaprodi', 'Ditutup'], 3)}</div>`),
    card('Catat Tindak Lanjut', field('Bentuk tindak lanjut', select('Konseling akademik'), 1) + field('Catatan', area('Mahasiswa dipanggil, disepakati rencana studi…', 90), 1) + field('Tanggal', input('03/11/2026'))
      + `<div style="display:flex;gap:8px;justify-content:flex-end">${btn('Simpan Tindak Lanjut')}${btn('Tutup Alert', 1)}</div>` + `<p class="sm" style="margin-top:10px">Alert hanya dapat ditutup setelah tindak lanjut dicatat.</p>`),
  ]),
});

// 4.1.10.5 M4
add('M4_KRS_KHS/4.38_Mahasiswa_Unggah_KRS_KHS_SIAKAD.png', {
  role: 'mhs', active: 'Unggah KRS', path: '/mahasiswa/krs', crumb: 'M4 KRS & KHS › Unggah',
  heading: 'Unggah KRS & KHS dari SIAKAD', sub: 'Data tidak dapat diimpor langsung; unduh berkas dari SIAKAD lalu unggah di sini.',
  body: steps(['Unduh dari SIAKAD', 'Unggah berkas', 'Ekstraksi & validasi', 'Tersimpan'], 1)
    + cols('1.3fr 1fr', [
      card('Unggah Berkas', field('Semester', select('2026/2027 Ganjil'), 1) + field('Berkas KRS', `<div class="in" style="height:120px;border-style:dashed;display:grid;place-items:center;text-align:center">⇪<br>Seret berkas KRS (PDF/XLSX) ke sini<br><span class="sm">maks. 5 MB</span></div>`, 1)
        + field('Berkas KHS', `<div class="in" style="height:120px;border-style:dashed;display:grid;place-items:center;text-align:center">⇪<br>Seret berkas KHS (PDF/XLSX) ke sini<br><span class="sm">maks. 5 MB</span></div>`, 1) + `<div style="display:flex;justify-content:flex-end;gap:8px">${btn('Batal')}${btn('Unggah & Proses', 1)}</div>`),
      card('Panduan', `<ol style="padding-left:18px;line-height:1.9;font-size:14px"><li>Masuk SIAKAD, buka menu KRS/KHS.</li><li>Unduh berkas semester terkait.</li><li>Unggah kedua berkas di formulir ini.</li><li>Periksa hasil ekstraksi sebelum disimpan.</li></ol>` + note('Sistem memeriksa jenis dan ukuran berkas sebelum ekstraksi.')),
    ]),
});

add('M4_KRS_KHS/4.39_Mahasiswa_Hasil_Ekstraksi_Validasi_KRS_KHS.png', {
  role: 'mhs', active: 'Data KRS', path: '/mahasiswa/krs-details', crumb: 'M4 KRS & KHS › Hasil Ekstraksi',
  heading: 'Hasil Ekstraksi & Validasi', sub: 'KHS 2025/2026 Genap · diunggah 03 Nov 2026',
  body: card('Ringkasan Validasi', grid(3, [check(1, 'NIM sesuai akun', '2021xxxx'), check(0, 'Mata kuliah terdaftar di kurikulum', '1 dari 8 tidak ditemukan'), check(1, 'Total SKS sesuai', '21 SKS')], 12))
    + tblCard(['Kode', 'Mata kuliah', 'SKS', 'Nilai', 'Validasi'], [
      ['SI301', 'Analisis & Perancangan SI', '3', 'A', badge('✓ Sesuai')], ['SI302', 'Basis Data Lanjut', '3', 'A-', badge('✓ Sesuai')], ['SI305', 'Manajemen Proyek SI', '3', 'B+', badge('✓ Sesuai')],
      ['XX999', 'Mata Kuliah Tidak Dikenal', '2', 'B', badge('✗ Tidak ada di kurikulum')], ['SI310', 'Metodologi Penelitian', '3', 'A-', badge('✓ Sesuai')]], { hl: 3, pager: false, filter: false })
    + `<div class="err">✗ Data ditolak: kode XX999 tidak terdaftar pada kurikulum tenant. Perbaiki atau unggah ulang berkas.</div><div style="display:flex;gap:8px;justify-content:flex-end">${btn('⇪ Unggah Ulang')}${btn('Simpan Data', 1).replace('btn p', 'btn')}</div>`
    + note('Data yang valid disimpan ke basis data tenant dan memicu pemantauan studi (M3) serta profiling mahasiswa (M6).'),
});

// 4.1.10.6 M5
add('M5_Profiling_Dosen/4.40_Dosen_Profil_Publikasi_Sertifikasi_Bibliometrik.png', {
  role: 'dosen', active: 'Profil Saya', path: '/dosen/profil', crumb: 'M5 Profil Dosen › Profil Saya',
  heading: 'Profil Dosen', sub: 'Kelola profil, publikasi, dan sertifikasi. Rumpun ilmu ditentukan otomatis dari publikasi.', actions: btn('✎ Ubah Profil') + btn('⇪ Impor Publikasi (CSV)', 1),
  body: cols('300px 1fr', [
    card('', `<div style="display:flex;justify-content:center">${xbox('Foto', 120, 120)}</div><p style="text-align:center;margin-top:10px"><b>Dr. Nama Dosen, M.Kom</b><br><span class="sm">NIDN ${bar(80)}</span></p><br>
<p class="sm">Rumpun ilmu (TF-IDF + cosine similarity)</p><span class="chip on">AI & Sains Data · 0,87</span><span class="chip">Sistem Informasi · 0,54</span><br><br><p class="sm">Ketersediaan</p>${badge('Aktif mengajar')} ${badge('Sidang 4 / 10')}`),
    grid(4, [stat('Publikasi', '27'), stat('Sitasi', '312'), stat('h-index', '9'), stat('Sertifikasi', '3')])
    + `${tabs(['Publikasi', 'Sertifikasi', 'Bibliometrik'], 0)}<div style="height:10px"></div>`
    + tblCard(['Judul', 'Sumber', 'Tahun', 'Sitasi', 'Rumpun hasil ML'], [[260, badge('Scopus'), '2025', '14', 'AI & Sains Data'], [240, badge('SINTA'), '2024', '9', 'AI & Sains Data'], [220, badge('Google Scholar'), '2023', '31', 'Sistem Informasi'], [250, badge('Scopus'), '2022', '22', 'AI & Sains Data']], { pager: false })
    + card('Tren Publikasi & Sitasi', xbox('Grafik', 150)),
  ].map((h, i) => (i === 1 ? `<div>${h}</div>` : h))),
});

add('M5_Profiling_Dosen/4.40a_Kaprodi_Dasbor_Rumpun_Ilmu_Statistik_Dosen.png', {
  role: 'kaprodi', active: 'Dasbor Rumpun Ilmu', path: '/pimpinan/dasbor-rumpun-ilmu', crumb: 'M5 Profiling Dosen › Dasbor Rumpun Ilmu (tambahan)',
  heading: 'Dasbor Rumpun Ilmu & Statistik Dosen', sub: 'Informasi untuk Kaprodi; tidak ada pemilihan atau penetapan dosen pengampu di SIFAK.',
  actions: select('Prodi Sistem Informasi') + select('2026/2027 Ganjil'),
  body: grid(4, [stat('Jumlah dosen', '38'), stat('Rumpun ilmu', '6'), stat('Total publikasi', '612', '3 tahun terakhir'), stat('Dosen bersertifikasi', '29', 'serdos & kompetensi')])
    + cols('1fr 1fr', [card('Jumlah Dosen per Rumpun Ilmu', xbox('Diagram batang', 240)), card('Sebaran Rumpun Ilmu', xbox('Diagram lingkaran', 240))])
    + tblCard(['Rumpun ilmu', 'Jumlah dosen', 'Publikasi', 'Sitasi', 'Sertifikasi', 'Rata-rata beban sidang'], [['AI & Sains Data', '11', '214', '1.820', '9', '6 / 10'], ['Sistem Informasi', '9', '160', '940', '7', '5 / 10'], ['Rekayasa Perangkat Lunak', '8', '122', '610', '6', '4 / 10'], ['Jaringan & Keamanan', '6', '78', '402', '5', '3 / 10'], ['Interaksi Manusia-Komputer', '4', '38', '150', '2', '2 / 10']], { pager: false, filter: false }),
});

add('M5_Profiling_Dosen/4.40b_Kaprodi_Rekomendasi_Dosen_Pengajar_per_MK.png', {
  role: 'kaprodi', active: 'Rekomendasi Pengajar', path: '/pimpinan/rekomendasi-pengajar', crumb: 'M5 Profiling Dosen › Rekomendasi Pengajar (tambahan)',
  heading: 'Rekomendasi Dosen Pengajar per Mata Kuliah', sub: 'Dicocokkan dari rumpun ilmu dosen, rumpun mata kuliah, dan ketersediaan dosen.',
  body: note('Halaman ini bersifat informasi (hanya baca). Kaprodi tidak memilih atau menetapkan dosen pengampu di dalam SIFAK.')
    + cols('320px 1fr', [
      card('Mata Kuliah', input('⌕ Cari mata kuliah', 1) + `<div class="list" style="margin-top:8px">${['SI401 Data Mining', 'SI402 Kecerdasan Bisnis', 'SI305 Manajemen Proyek SI', 'SI210 Basis Data', 'SI330 Keamanan SI'].map((t, i) => `<div style="${i === 0 ? 'font-weight:700' : ''}"><span>${i === 0 ? '▸ ' : ''}${t}</span><span class="badge">${['AI', 'SI', 'RPL', 'SI', 'Jar'][i]}</span></div>`).join('')}</div>`),
      card('SI401 Data Mining · Rumpun: AI & Sains Data · 3 SKS', table(['Peringkat', 'Dosen', 'Rumpun ilmu', 'Skor kecocokan', 'Publikasi terkait', 'Ketersediaan'], [
        ['1', 'Dr. Dosen A, M.Kom', 'AI & Sains Data', `${prog(92, '90px')} 0,92`, '8', badge('Tersedia')],
        ['2', 'Dosen B, M.Sc', 'AI & Sains Data', `${prog(88, '90px')} 0,88`, '6', badge('Tersedia')],
        ['3', 'Dr. Dosen H', 'AI & Sains Data', `${prog(81, '90px')} 0,81`, '5', badge('Beban penuh')],
        ['4', 'Dosen D, M.T', 'Rekayasa PL', `${prog(63, '90px')} 0,63`, '2', badge('Tersedia')],
        ['5', 'Dosen I, M.Kom', 'Sistem Informasi', `${prog(58, '90px')} 0,58`, '1', badge('Tersedia')],
      ]) + `<p class="sm" style="margin-top:10px">Justifikasi: kecocokan rumpun dihitung dengan TF-IDF + cosine similarity antara teks publikasi dosen dan deskripsi mata kuliah.</p><div style="margin-top:10px">${btn('⬇ Ekspor Daftar (PDF)')}</div>`),
    ]),
});

add('M5_Profiling_Dosen/4.40c_AdminFakultas_Impor_Publikasi_CSV.png', {
  role: 'admin', active: 'Impor Publikasi', path: '/admin/dosen-publikasis', crumb: 'M5 Dosen › Impor Publikasi (tambahan)',
  heading: 'Publikasi Dosen', sub: 'Data bibliometrik dari Google Scholar, SINTA, dan Scopus diimpor melalui CSV.',
  body: tblCard(['Dosen', 'Judul', 'Sumber', 'Tahun', 'Sitasi'], mhsRows(5).map((i) => [130, 240, badge(['Scopus', 'SINTA', 'Google Scholar'][i % 3]), String(2025 - i), String(5 + i * 3)]), { pager: false }),
  modal: modal('Impor CSV Publikasi', field('Sumber data', select('Scopus'), 1) + field('Berkas CSV', `<div class="in" style="height:110px;border-style:dashed;display:grid;place-items:center">⇪ Seret berkas CSV ke sini</div>`, 1)
    + note('Setelah impor, sistem menjalankan ulang klasifikasi rumpun ilmu dosen di antrean latar belakang.') + link('⬇ Unduh templat CSV'), btn('Batal') + btn('Impor', 1), 640),
});

// 4.1.10.7 M6
add('M6_Profiling_Mahasiswa/4.41_Mahasiswa_Skor_CPL_Keahlian_Top3_Profil_Lulusan.png', {
  role: 'mhs', active: 'Capaian CPL', path: '/mahasiswa/capaian-cpl', crumb: 'M6 Profiling › Capaian CPL & Keahlian',
  heading: 'Capaian CPL & Keahlian', sub: 'Dihitung dari RPS (CPMK, Sub-CPMK, IK, CPL) mata kuliah KRS dan nilai KHS.',
  body: cols('1.2fr 1fr', [
    card('Capaian CPL', hbars([['CPL-1 Etika & profesional', 84], ['CPL-2 Analisis kebutuhan', 78], ['CPL-3 Perancangan sistem', 81], ['CPL-4 Pengelolaan data', 88], ['CPL-5 Manajemen proyek', 66], ['CPL-6 Analitik bisnis', 72]])),
    card('Tiga Profil Lulusan Teratas', `<div class="list"><div><span><b>1. Data Analyst</b></span>${badge('Kecocokan 86%')}</div><div><span><b>2. System Analyst</b></span>${badge('Kecocokan 81%')}</div><div><span><b>3. Database Administrator</b></span>${badge('Kecocokan 77%')}</div></div><div style="margin-top:12px">${btn('Lihat Rekomendasi & Gap CPL →', 1)}</div>`),
  ]) + cols('1fr 1fr', [
    card('Keahlian yang Dikuasai (dari Sub-CPMK)', ['SQL & pemodelan data', 'Analisis proses bisnis', 'UML', 'Visualisasi data', 'Statistik dasar', 'Pengujian sistem'].map((t, i) => `<span class="chip${i < 3 ? ' on' : ''}">${t}</span>`).join('')),
    card('Capaian IK per Mata Kuliah', table(['Mata kuliah', 'IK', 'Capaian'], [['Basis Data Lanjut', 'IK-4.1, 4.2', '88%'], ['Analisis & Perancangan SI', 'IK-2.1, 3.1', '80%'], ['Manajemen Proyek SI', 'IK-5.2', '66%']])),
  ]),
});

add('M6_Profiling_Mahasiswa/4.41a_Mahasiswa_Input_Keahlian_Target_Syarat_50persen.png', {
  role: 'mhs', active: 'Keahlian Target', path: '/mahasiswa/keahlian-target', crumb: 'M6 Profiling › Keahlian Target (tambahan)',
  heading: 'Keahlian yang Ingin Dicapai', sub: 'Tersedia setelah SKS yang ditempuh mencapai sedikitnya 50% kurikulum.',
  body: card('Syarat Rekomendasi', `<div style="display:flex;gap:14px;align-items:center">${prog(86, '60%')}<b>124 / 144 SKS (86%)</b>${badge('✓ ≥ 50% — terpenuhi')}</div>`)
    + cols('1fr 1fr', [
      card('Pilih Keahlian Target', field('Bidang minat', select('Analitik data & bisnis'), 1) + field('Keahlian target (maks. 5)', ['Machine learning', 'Dashboard & BI', 'Data engineering', 'Statistik inferensial', 'Cloud database', 'UI/UX'].map((t, i) => `<span class="chip${[0, 1, 3].includes(i) ? ' on' : ''}">${[0, 1, 3].includes(i) ? '✓ ' : ''}${t}</span>`).join(''), 1)
        + `<div style="display:flex;justify-content:flex-end;gap:8px;margin-top:8px">${btn('Simpan & Hitung Rekomendasi', 1)}</div>`),
      card('Jika belum mencapai 50%', `<div class="note" style="margin:0">🔒 Rekomendasi profil lulusan belum ditampilkan.<br>SKS ditempuh: 60 / 144 (42%). Lengkapi minimal 72 SKS untuk membuka fitur ini.</div>`),
    ]),
});

add('M6_Profiling_Mahasiswa/4.42_Mahasiswa_Rekomendasi_Profil_Lulusan_Karier_Gap_CPL.png', {
  role: 'mhs', active: 'Rekomendasi Profil', path: '/mahasiswa/student-recommendations', crumb: 'M6 Profiling › Rekomendasi Profil Lulusan',
  heading: 'Rekomendasi Profil Lulusan & Arah Karier', sub: 'Berdasarkan capaian CPL, keahlian dikuasai, dan keahlian target. Keputusan tetap pada mahasiswa.',
  body: grid(3, ['Data Analyst|86|CPL-5 (−14), CPL-6 (−8)', 'System Analyst|81|CPL-5 (−9)', 'Database Administrator|77|CPL-3 (−6)'].map((r, i) => { const [n, v, gap] = r.split('|'); return card(`#${i + 1} ${n}`, `<p class="sm">Kecocokan</p>${prog(+v)} <b>${v}%</b><br><br><p class="sm">Gap CPL</p><p>${gap}</p><br><p class="sm">Saran mata kuliah pilihan</p>${bar(180)}<br>${bar(140)}<br><br>${btn(i === 0 ? '✓ Jadikan Pilihan Saya' : 'Pilih', i === 0)}`); }))
    + cols('1fr 1fr', [card('Profil CPL Saya vs Profil Data Analyst', xbox('Diagram radar', 240)), card('Prospek Karier', table(['Profil', 'Contoh posisi', 'Keahlian kunci'], [['Data Analyst', 'BI Analyst, Data Analyst', 'SQL, BI, statistik'], ['System Analyst', 'Business/System Analyst', 'UML, analisis proses'], ['DBA', 'Database Admin', 'Tuning, backup']]))]),
});

add('M6_Profiling_Mahasiswa/4.43_Kaprodi_Dasbor_Sebaran_Profil_Lulusan.png', {
  role: 'kaprodi', active: 'Sebaran Profil', path: '/pimpinan/sebaran-profil-lulusan', crumb: 'M6 Profiling Mhs › Sebaran Profil Lulusan',
  heading: 'Dasbor Sebaran Profil Lulusan', actions: select('Angkatan: Semua') + select('Prodi Sistem Informasi'),
  body: grid(4, [stat('Mahasiswa diprofilkan', '412'), stat('Memenuhi syarat 50%', '268'), stat('Rata-rata capaian CPL', '76%'), stat('CPL terendah', 'CPL-5', 'Manajemen proyek')])
    + cols('1fr 1fr', [card('Sebaran Profil Lulusan', xbox('Diagram batang', 250)), card('Rata-rata Capaian per CPL', xbox('Diagram radar', 250))])
    + tblCard(['Profil lulusan', 'Jumlah mahasiswa', 'Persentase', 'Gap CPL dominan'], [['Data Analyst', '96', '36%', 'CPL-5'], ['System Analyst', '74', '28%', 'CPL-6'], ['Database Administrator', '52', '19%', 'CPL-3'], ['IT Project Manager', '46', '17%', 'CPL-2']], { pager: false, filter: false }),
});

// 4.1.10.8 M7
add('M7_Dokumen_TA_Repositori/4.43a_Mahasiswa_Judul_TA_Rekomendasi_Pembimbing.png', {
  role: 'mhs', active: 'Judul & Pembimbing', path: '/mahasiswa/tugas-akhirs/create', crumb: 'M7 Tugas Akhir › Judul & Pembimbing (tambahan)',
  heading: 'Judul TA & Pemilihan Pembimbing', sub: 'Rumpun ilmu judul ditentukan dengan TF-IDF + cosine similarity, lalu dosen sejalan dan tersedia direkomendasikan.',
  body: steps(['Pilih/input judul', 'Rumpun ilmu judul', 'Pilih pembimbing', 'Acc dosen', 'Konsultasi'], 2)
    + cols('1fr 1.3fr', [
      card('Judul Tugas Akhir', field('Sumber judul', `<span class="chip">○ Pilih dari bank judul</span><span class="chip on">◉ Input sendiri</span>`) + field('Judul', area('Sistem Rekomendasi Topik TA Berbasis TF-IDF', 60), 1) + field('Abstrak singkat', area('', 80))
        + `<p class="sm">Hasil rumpun ilmu judul:</p><span class="chip on">AI & Sains Data · 0,84</span><span class="chip">Sistem Informasi · 0,41</span>`),
      card('Rekomendasi Dosen Pembimbing', table(['', 'Dosen', 'Rumpun', 'Skor', 'Kuota bimbingan'], [['◉', 'Dr. Dosen A, M.Kom', 'AI & Sains Data', '0,91', '6 / 10'], ['○', 'Dosen B, M.Sc', 'AI & Sains Data', '0,86', '8 / 10'], ['○', 'Dr. Dosen H', 'AI & Sains Data', '0,80', '10 / 10 penuh']])
        + `<div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px">${btn('Ajukan ke Dosen', 1)}</div>` + `<div style="margin-top:12px">${note('Jika dosen tidak menyetujui, pengajuan dikembalikan dan mahasiswa memilih ulang dari daftar.')}</div>`),
    ]),
});

add('M7_Dokumen_TA_Repositori/4.43b_Dosen_Acc_Pembimbingan.png', {
  role: 'dosen', active: 'Permintaan Pembimbingan', path: '/dosen/tugas-akhirs', crumb: 'M7 Tugas Akhir › Permintaan Pembimbingan (tambahan)',
  heading: 'Permintaan Pembimbingan', sub: 'Kuota bimbingan Anda: 6 / 10',
  body: tblCard(['Mahasiswa', 'Judul', 'Rumpun judul', 'Skor kecocokan', 'Diajukan', 'Aksi'], [[130, 230, 'AI & Sains Data', '0,91', '03 Nov', btn('✔ Acc', 1) + ' ' + btn('✗ Tolak')], [120, 210, 'AI & Sains Data', '0,87', '02 Nov', btn('✔ Acc', 1) + ' ' + btn('✗ Tolak')]], { pager: false, filter: false }),
  modal: modal('Tolak Permintaan Pembimbingan', field('Alasan', area('Topik di luar fokus riset saya saat ini.', 80), 1) + note('Mahasiswa akan diminta memilih ulang dosen pembimbing dari daftar rekomendasi.'), btn('Batal') + btn('Tolak Permintaan', 1), 600),
});

add('M7_Dokumen_TA_Repositori/4.44_Mahasiswa_Editor_Bab_TA_Komentar.png', {
  role: 'mhs', active: 'Dokumen Bab TA', path: '/mahasiswa/ta-documents/2/edit', crumb: 'M7 Tugas Akhir › Dokumen Bab TA › Bab 2',
  heading: 'Bab 2 — Tinjauan Pustaka', sub: 'Versi 4 · disimpan otomatis · template tenant', actions: btn('Riwayat Versi') + btn('Kirim ke Pembimbing', 1),
  body: cols('200px 1fr 330px', [
    card('Struktur', `<div class="list">${['Daftar Isi', 'Bab 1 ✓', '▸ Bab 2', 'Bab 3', 'Bab 4', 'Bab 5', 'Daftar Pustaka'].map((t) => `<div><span>${t}</span></div>`).join('')}</div>`),
    card('', `<div style="display:flex;gap:6px;border-bottom:2px solid #333;padding-bottom:8px;margin-bottom:12px">${['B', 'I', 'U', 'H1', 'H2', '•', '1.', '❝', '🖼', '⊞', '[1]'].map((t) => `<span class="k" style="width:auto;padding:0 8px">${t}</span>`).join('')}</div>
<h3>2.1 Sistem Rekomendasi</h3><br>${bar(600)}<br>${bar(560)}<br><span style="background:#ddd;padding:2px">${bar(420)}</span> 💬<br>${bar(590)}<br><br><h3>2.2 TF-IDF</h3><br>${bar(580)}<br>${bar(520)}<br>${bar(600)}<br>${bar(300)}<br><br>${xbox('Gambar 2.1', 140, '60%')}`),
    card('Komentar Pembimbing', `<div class="list"><div style="display:block"><b>Dr. Dosen A</b> <span class="sm">· 02 Nov</span><p>Tambahkan rujukan 5 tahun terakhir pada 2.1.</p>${badge('Terbuka')}</div><div style="display:block"><b>Dr. Dosen A</b> <span class="sm">· 28 Okt</span><p>Rumus TF-IDF perlu sumber.</p>${badge('Selesai')}</div></div>${area('Balas komentar…', 60)}`, 'Status bab: Revisi'),
  ]),
});

add('M7_Dokumen_TA_Repositori/4.45_Dosen_Review_Bab_Log_Revisi_Nilai.png', {
  role: 'dosen', active: 'Review Bab', path: '/dosen/ta-documents/2', crumb: 'M7 Tugas Akhir › Review Bab TA',
  heading: 'Review Bab 2 — 2021xxxx', sub: 'Bandingkan versi, beri komentar, dan nilai per bab.',
  body: cols('1.4fr 1fr', [
    card('Perbandingan Versi 3 → 4', `${bar(560)}<br><span style="background:#ddd">${bar(480)} + ditambahkan</span><br><s>${bar(300)}</s> − dihapus<br>${bar(540)}<br>${bar(500)}<br><span style="background:#ddd">${bar(420)} + ditambahkan</span><br>${bar(380)}`),
    card('Penilaian Bab', field('Keputusan', `<span class="chip on">◉ Setujui bab</span><span class="chip">○ Kembalikan untuk revisi</span>`, 1) + field('Nilai bab (0–100)', input('84')) + field('Komentar', area('Sudah memadai.', 70)) + `<div style="text-align:right">${btn('Simpan Penilaian', 1)}</div>`),
  ]) + card('Log Revisi', table(['Versi', 'Waktu', 'Oleh', 'Ringkasan perubahan', 'Status'], [['v4', '02 Nov 20.11', 'Mahasiswa', '+412 kata, 3 rujukan', badge('Ditinjau')], ['v3', '29 Okt 10.02', 'Mahasiswa', '+120 kata', badge('Dikembalikan')], ['v2', '25 Okt 14.40', 'Mahasiswa', 'Struktur subbab', badge('Dikembalikan')], ['v1', '20 Okt 09.00', 'Mahasiswa', 'Draf awal dari template', badge('—')]])),
});

add('M7_Dokumen_TA_Repositori/4.46_Mahasiswa_Kompilasi_Dokumen_PDF_DOCX.png', {
  role: 'mhs', active: 'Kompilasi Dokumen', path: '/mahasiswa/tugas-akhirs/7', crumb: 'M7 Tugas Akhir › Kompilasi Dokumen',
  heading: 'Kompilasi Dokumen TA', sub: 'Tersedia setelah seluruh bab disetujui dan kelengkapan dokumen valid.',
  body: cols('1fr 1fr', [
    card('Status Bab', table(['Bagian', 'Nilai', 'Status'], [['Daftar Isi', '—', badge('✓ Valid')], ['Bab 1 Pendahuluan', '86', badge('✓ Disetujui')], ['Bab 2 Tinjauan Pustaka', '84', badge('✓ Disetujui')], ['Bab 3 Metodologi', '82', badge('✓ Disetujui')], ['Bab 4 Hasil & Pembahasan', '85', badge('✓ Disetujui')], ['Bab 5 Penutup', '88', badge('✓ Disetujui')], ['Daftar Pustaka', '—', badge('✓ Format APA valid')]])),
    card('Kompilasi', check(1, 'Seluruh bab disetujui') + check(1, 'Kelengkapan bab & daftar pustaka valid') + `<br>${field('Format keluaran', `<span class="chip on">☑ PDF</span><span class="chip on">☑ DOCX</span>`)}<div style="display:flex;gap:8px">${btn('⎙ Kompilasi Sekarang', 1)}</div><br>
${table(['Berkas', 'Dibuat', ''], [['TA_2021xxxx_final.pdf', '03 Nov 15.20', link('Unduh')], ['TA_2021xxxx_final.docx', '03 Nov 15.20', link('Unduh')]])}<p class="sm" style="margin-top:10px">Dokumen hasil kompilasi siap didaftarkan sidang pada M1.</p>`),
  ]),
});

add('M7_Dokumen_TA_Repositori/4.47_Repositori_TA_Pencarian.png', {
  role: 'mhs', active: 'Repositori', path: '/mahasiswa/repository-items', crumb: 'M7 Tugas Akhir › Repositori TA',
  heading: 'Repositori Tugas Akhir', sub: 'Dokumen final yang telah lulus sidang; akses sesuai hak pengguna.',
  body: `<div style="display:flex;gap:10px;margin-bottom:16px">${input('⌕ Cari judul, abstrak, kata kunci, penulis…', 1).replace('class="in', 'style="flex:1" class="in')}${select('Rumpun: Semua')}${select('Tahun: Semua')}${btn('Cari', 1)}</div>`
    + mhsRows(4).map((i) => card('', `<div style="display:flex;justify-content:space-between;gap:16px"><div><b>${['Sistem Rekomendasi Topik TA Berbasis TF-IDF', 'Analisis Sentimen Ulasan Aplikasi Akademik', 'Rancang Bangun Sistem Informasi Inventaris Lab', 'Dashboard Monitoring Kinerja Prodi'][i]}</b><br><span class="sm">${bar(120)} · ${2026 - i} · ${['AI & Sains Data', 'AI & Sains Data', 'Rekayasa PL', 'Sistem Informasi'][i]}</span><br>${bar(620)}<br>${bar(480)}</div><div style="display:flex;gap:6px;align-items:flex-start">${badge(i === 2 ? 'Abstrak saja' : 'Teks lengkap')}${btn('Lihat')}</div></div>`)).join(''),
});

add('M7_Dokumen_TA_Repositori/4.48_AdminFakultas_Progres_Dokumen_TA.png', {
  role: 'admin', active: 'Progres Dokumen TA', path: '/admin/tugas-akhirs', crumb: 'M7 Tugas Akhir › Progres Dokumen TA',
  heading: 'Progres Dokumen TA', sub: 'Pemantauan kemajuan bab per mahasiswa.',
  body: grid(4, [stat('TA aktif', '146'), stat('Menunggu acc pembimbing', '9'), stat('Siap sidang (terkompilasi)', '21'), stat('Final di repositori', '58')])
    + tblCard(['Mahasiswa', 'Judul', 'Pembimbing', 'Bab disetujui', 'Progres', 'Status'], mhsRows(6).map((i) => [120, 200, 120, `${[5, 3, 2, 5, 1, 4][i]} / 5`, `${prog([100, 60, 40, 100, 20, 80][i], '120px')}`, badge(['Terkompilasi', 'Konsultasi', 'Konsultasi', 'Final', 'Menunggu acc', 'Konsultasi'][i])])),
});

// 4.1.10.9 Super Admin
add('01_SuperAdmin_Panel_Pusat/4.49_Dasbor_Platform_Super_Admin.png', {
  role: 'superadmin', active: 'Dasbor Platform', path: '/admin', heading: 'Dasbor Platform', sub: 'Ringkasan seluruh tenant universitas.',
  body: grid(4, [stat('Tenant aktif', '2'), stat('Tenant nonaktif', '0'), stat('Total pengguna', '8.214'), stat('Pekerjaan antrean gagal', '0')])
    + cols('1.4fr 1fr', [card('Aktivitas per Tenant', xbox('Grafik', 240)), card('Status Tenant', table(['Tenant', 'Basis data', 'Status'], [['Universitas Esa Unggul', 'tenant_ueu', badge('Aktif')], ['Universitas Uji', 'tenant_uji', badge('Aktif')]]))])
    + card('Log Audit Terbaru', table(['Waktu', 'Pengguna', 'Aksi'], [['03 Nov 10.11', 'Super Admin', 'Mengubah konfigurasi tenant UEU'], ['02 Nov 16.40', 'Super Admin', 'Membuat admin tenant Universitas Uji'], ['01 Nov 08.03', 'Sistem', 'Migrasi tenant_uji selesai']])),
});

add('01_SuperAdmin_Panel_Pusat/4.50_Daftar_Tenant_Universitas.png', {
  role: 'superadmin', active: 'Tenant Universitas', path: '/admin/tenants', heading: 'Tenant Universitas', actions: btn('+ Buat Tenant', 1),
  body: tblCard(['Nama universitas', 'Slug', 'Subdomain', 'Basis data', 'Pengguna', 'Status', 'Aksi'], [['Universitas Esa Unggul', 'esaunggul', 'esaunggul.sifak.id', 'tenant_esaunggul', '8.102', badge('Aktif'), link('Ubah') + link('Nonaktifkan') + link('Buat Admin')], ['Universitas Uji', 'uji', 'uji.sifak.id', 'tenant_uji', '112', badge('Aktif'), link('Ubah') + link('Nonaktifkan') + link('Buat Admin')]], { pager: false }),
});

add('01_SuperAdmin_Panel_Pusat/4.51_Buat_Tenant_Validasi_Slug.png', {
  role: 'superadmin', active: 'Tenant Universitas', path: '/admin/tenants/create', crumb: 'Tenant Universitas › Buat', heading: 'Buat Tenant Universitas',
  body: cols('1.3fr 1fr', [
    card('Data Tenant', field('Nama universitas', input('Universitas Contoh'), 1) + field('Slug', input('Univ_Contoh!'), 1) + `<div class="err">✗ Slug hanya boleh huruf kecil, angka, dan tanda hubung (^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$) dan harus unik.</div>`
      + field('Subdomain (otomatis)', input('univ-contoh.sifak.id', 1)) + field('Admin tenant pertama', `<div class="g" style="grid-template-columns:1fr 1fr;gap:8px">${input('Nama admin')}${input('email@univ.ac.id')}</div>`, 1)
      + `<div style="display:flex;justify-content:flex-end;gap:8px">${btn('Batal')}${btn('Buat Tenant', 1)}</div>`),
    card('Proses Pembuatan', steps(['Validasi slug', 'Buat basis data', 'Migrasi', 'Seed awal', 'Aktif'], 0).replace(/<i><\/i>/g, '<i style="flex-basis:12px"></i>') + note('Basis data terpisah dibuat dan dimigrasi otomatis di antrean; tenant aktif setelah seluruh langkah berhasil.')),
  ]),
});

add('01_SuperAdmin_Panel_Pusat/4.52_Konfigurasi_per_Tenant.png', {
  role: 'superadmin', active: 'Konfigurasi Tenant', path: '/admin/tenants/1/edit', crumb: 'Tenant Universitas › Universitas Esa Unggul › Konfigurasi', heading: 'Konfigurasi Tenant — Universitas Esa Unggul',
  body: tabs(['Identitas', 'Modul', 'Aturan Akademik', 'Surat', 'Notifikasi'], 2) + '<div style="height:14px"></div>'
    + cols('1fr 1fr', [
      card('Aturan Sidang & Monitoring', field('Minimal SKS sidang TA', input('110')) + field('Minimal IPK', input('2,75')) + field('Batas sidang per dosen', input('10')) + field('Batas waktu tindak lanjut alert (hari)', input('7'))),
      card('Profiling & Modul', field('Syarat rekomendasi profil lulusan (% SKS kurikulum)', input('50')) + field('Modul aktif', ['M1', 'M2', 'M3', 'M4', 'M5', 'M6', 'M7'].map((m) => `<span class="chip on">☑ ${m}</span>`).join('')) + field('Status tenant', `<span class="chip on">◉ Aktif</span><span class="chip">○ Nonaktif</span>`)),
    ]) + `<div style="text-align:right">${btn('Simpan Konfigurasi', 1)}</div>`,
});

// 4.1.10.10 Mobile
add('99_Responsif_Mobile/4.53_Mahasiswa_Mobile_Dasbor.png', {
  raw: `<!doctype html><html><head><meta charset="utf-8"><style>${CSS}</style></head><body><div class="win mob"><div class="tt">Dasbor - SIFAK<b>✕</b></div><div class="nav"><div class="url" style="font-size:12px">esaunggul.sifak.id/mahasiswa</div></div>
<div class="mt"><b style="font-size:20px">☰</b><b>SIFAK</b><span class="av">M</span></div><div class="ct">
<h2 style="margin-bottom:12px">Dasbor Studi</h2>${grid(2, [stat('IPK', '3,21'), stat('SKS', '124/144')], 10)}
${card('Alert', `<div class="list"><div><span>⚠ SKS smt 6 di bawah target</span>${badge('Sedang')}</div></div>`)}
${card('Jadwal Sidang', `<b>Sempro · Kam, 12 Nov 08.00</b><br><span class="sm">Ruang 302 · Gedung B</span><div style="margin-top:8px">${xbox('Peta Lokasi', 120)}</div>`)}
${card('Profil Lulusan Teratas', `<div class="list"><div><span>Data Analyst</span>${badge('86%')}</div><div><span>System Analyst</span>${badge('81%')}</div></div>`)}
${card('Progres TA', `${prog(80)} <span class="sm">4 / 5 bab disetujui</span>`)}
</div></div></body></html>`, mobile: true,
});

// ---------- render ----------
(async () => {
  const filter = process.argv[2];
  const browser = await launch();
  const pageCtx = await browser.newContext({ deviceScaleFactor: 1.5, viewport: { width: 1500, height: 900 } });
  const p = await pageCtx.newPage();
  for (const [file, spec] of S) {
    if (filter && !file.includes(filter)) continue;
    const html = spec.raw || page(spec);
    await p.setViewportSize({ width: spec.mobile ? 430 : 1480, height: 900 });
    await p.setContent(html, { waitUntil: 'networkidle' });
    await p.evaluate(() => document.fonts.ready);
    const dest = path.join(OUT, file);
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    await p.locator('.win').screenshot({ path: dest });
    console.log('saved', file);
  }
  await browser.close();
})();
