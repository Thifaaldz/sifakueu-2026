from ui import *

S = {}  # nama_file -> (html, tinggi)

MHS = ("Rina Kartika", "Mahasiswa · 20210801045")
DSN = ("Dr. Hendra Wijaya", "Dosen · Teknik Informatika")
ADM = ("Sari Lestari", "Admin Fakultas · FASILKOM")
KPR = ("Dr. Budi Santoso", "Kaprodi Teknik Informatika")


# ---------------- Umum / Tenant ----------------
def login():
    body = """<div style="display:flex;min-height:100vh">
<div class="hero" style="flex:1;background:linear-gradient(150deg,#1e3a8a,#1d4ed8 55%,#ea580c);color:#fff;padding:56px;display:flex;flex-direction:column">
 <div class="row"><div class="logo" style="background:#fff;color:#1d4ed8">S</div><b style="font-size:18px">SIFAK</b></div>
 <div style="margin-top:auto">
  <div style="font-size:13px;opacity:.8;letter-spacing:.08em;text-transform:uppercase">esaunggul.sifak.id</div>
  <h1 style="font-size:36px;line-height:1.2;margin:12px 0 16px;max-width:520px">Sistem Informasi Fakultas Universitas Esa Unggul</h1>
  <p style="opacity:.85;max-width:500px;line-height:1.6">Sidang, surat menyurat, monitoring studi, KRS & penjadwalan, profiling dosen dan mahasiswa, serta dokumen TA dalam satu sistem.</p>
  <div class="row mt16 wrap" style="gap:8px">""" + "".join(
        f'<span style="padding:5px 12px;border-radius:999px;background:rgba(255,255,255,.15);font-size:12px">{m}</span>'
        for m in ["M1 Sidang", "M2 Surat", "M3 Monitoring", "M4 KRS & Jadwal", "M5 Profiling Dosen", "M6 Profil Lulusan", "M7 Dokumen TA"]) + """</div>
 </div></div>
<div style="width:560px;background:#fff;display:flex;align-items:center;justify-content:center">
 <div style="width:380px">
  <div class="row mb16"><div style="width:44px;height:44px;border-radius:10px;background:#fff7ed;border:1px solid #fed7aa;display:grid;place-items:center;font-weight:700;color:#ea580c">UEU</div>
  <div><b style="font-size:15px">Universitas Esa Unggul</b><div class="muted small">Tenant aktif · esaunggul</div></div></div>
  <h2 style="font-size:24px;margin:18px 0 6px">Masuk ke akun Anda</h2>
  <p class="muted mb16">Gunakan NIM / NIDN / email kampus.</p>
  """ + field("Email atau NIM", "rina.kartika@student.esaunggul.ac.id") + field("Kata sandi", "••••••••••") + """
  <div class="row between mb16"><div class="row"><span style="width:16px;height:16px;border:1px solid #d1d5db;border-radius:4px;background:#1d4ed8"></span>Ingat saya</div><span style="color:#1d4ed8;font-weight:600">Lupa kata sandi?</span></div>
  <div class="btn pr" style="width:100%;justify-content:center;height:42px">Masuk</div>
  <p class="muted small mt16" style="text-align:center">Akses dibatasi pada data tenant Universitas Esa Unggul.</p>
 </div></div></div>"""
    return page(body), 900, 1440, False


def tenant_error():
    body = """<div style="min-height:100vh;display:grid;place-items:center;background:#f4f5f7"><div class="card" style="width:520px;padding:36px;text-align:center">
<div style="width:56px;height:56px;border-radius:50%;background:#fee2e2;color:#dc2626;display:grid;place-items:center;margin:0 auto 16px;font-size:26px;font-weight:700">!</div>
<h2 style="font-size:20px">Tenant tidak tersedia</h2>
<p class="muted mt8" style="line-height:1.6">Subdomain <span class="mono">kampus-x.sifak.id</span> tidak terdaftar atau tenant sedang dinonaktifkan. Data tenant lain tidak dapat diakses dari alamat ini.</p>
<div class="banner info mt16" style="text-align:left"><div><b>Kode: TENANT_NOT_FOUND / TENANT_INACTIVE</b><div class="small">Hubungi administrator universitas Anda.</div></div></div>
<div class="btn">Kembali ke sifak.id</div></div></div>"""
    return page(body), 700, 1440, False


def sa_dashboard():
    c = header("Panel Pusat / Dasbor", "Dasbor Platform", "Ringkasan seluruh tenant universitas SIFAK.", btn("+ Tenant Baru", "pr"))
    c += f'<div class="grid g4 mb16">{stat("Tenant aktif", "2", "dari 2 terdaftar", "up")}{stat("Total pengguna", "6.482", "+124 bulan ini", "up")}{stat("Basis data tenant", "2", "migrasi v1.8 · sinkron")}{stat("Job antrean gagal", "0", "24 jam terakhir", "up")}</div>'
    rows = [["<b>Universitas Esa Unggul</b><div class='muted small'>esaunggul</div>", "esaunggul.sifak.id", "sifak_t_esaunggul", "6.105", badge("Aktif", "ok"), "Hari ini 08:14"],
            ["<b>Universitas Uji Coba</b><div class='muted small'>univ-uji</div>", "univ-uji.sifak.id", "sifak_t_univ_uji", "377", badge("Aktif", "ok"), "Kemarin 16:40"]]
    c += '<div class="grid g21">' + card("Status Tenant", table(["Universitas", "Subdomain", "Basis data", "Pengguna", "Status", "Aktivitas"], rows), pad=False) + \
         card("Kesehatan Sistem", "".join(f'<div class="row between mb12"><span>{a}</span>{badge(b, "ok")}</div>' for a, b in
                                         [("Landlord database", "Normal"), ("Redis cache", "Normal"), ("Queue worker", "3 aktif"), ("Penyimpanan MinIO", "41% terpakai"), ("Scheduler", "Berjalan")])) + '</div>'
    return shell("superadmin", "Dasbor Platform", "Super Admin", "Platform SIFAK", c, alerts=0), 820


def sa_tenants():
    c = header("Panel Pusat / Tenant Universitas", "Tenant Universitas", "Kelola universitas yang menggunakan SIFAK.", btn("Ekspor") + btn("+ Buat Tenant", "pr"))
    rows = [["<b>Universitas Esa Unggul</b>", "<span class='mono'>esaunggul</span>", "esaunggul.sifak.id", "M1–M7 (7)", "admin@esaunggul.ac.id", badge("Aktif", "ok"),
             '<div class="row"><span class="tog on"></span>' + btn("Konfigurasi", "sm") + '</div>'],
            ["<b>Universitas Uji Coba</b>", "<span class='mono'>univ-uji</span>", "univ-uji.sifak.id", "M1–M7 (7)", "admin@univ-uji.ac.id", badge("Aktif", "ok"),
             '<div class="row"><span class="tog on"></span>' + btn("Konfigurasi", "sm") + '</div>'],
            ["<b>Institut Demo</b>", "<span class='mono'>inst-demo</span>", "inst-demo.sifak.id", "M1, M2, M4 (3)", "admin@inst-demo.ac.id", badge("Nonaktif", "gray"),
             '<div class="row"><span class="tog"></span>' + btn("Konfigurasi", "sm") + '</div>']]
    filt = '<div class="row" style="padding:12px 16px;border-bottom:1px solid #f3f4f6"><div class="in ph0" style="width:280px">Cari nama / slug…</div><div class="in sel" style="width:160px">Semua status</div></div>'
    c += card("3 tenant", filt + table(["Universitas", "Slug", "Subdomain", "Modul aktif", "Admin tenant", "Status", "Aksi"], rows), pad=False)
    c += '<div class="banner warn mt16"><div><b>Tenant nonaktif</b> tidak dapat diakses melalui subdomainnya; data tetap tersimpan di basis data tenant.</div></div>'
    return shell("superadmin", "Tenant Universitas", "Super Admin", "Platform SIFAK", c, alerts=0), 760


def sa_create_tenant():
    steps = "".join(f'<div class="step {s}" style="flex:1"><span class="n">{"✓" if s=="done" else i+1}</span><span class="bold">{t}</span>{"<span class=ln></span>" if i<4 else ""}</div>'
                    for i, (t, s) in enumerate([("Identitas", "done"), ("Slug & domain", "cur"), ("Admin tenant", ""), ("Konfigurasi awal", ""), ("Modul", "")]))
    c = header("Panel Pusat / Tenant / Buat", "Buat Tenant Universitas")
    c += f'<div class="card bd mb16"><div class="row">{steps}</div></div>'
    left = (field("Nama universitas", "Universitas Uji Coba", req=True) +
            field("Slug tenant", "univ-uji", "okb", "✓ Valid · unik · bukan reserved subdomain", True, "o") +
            field("Contoh slug tidak valid", "Admin_Kampus", "err", "✗ Hanya huruf kecil, angka, dan tanda hubung; tidak boleh diawali/diakhiri tanda hubung.", hcls="e") +
            field("Contoh reserved", "www", "err", "✗ 'www' termasuk reserved subdomain (www, admin, api, mail, app).", hcls="e"))
    right = ('<div class="f"><label>Pratinjau subdomain</label><div class="in" style="background:#f9fafb"><b>univ-uji</b>.sifak.id</div></div>'
             '<div class="f"><label>Aturan validasi slug</label><div class="in mono" style="background:#f9fafb">^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$</div></div>'
             '<div class="f"><label>Basis data yang akan dibuat</label><div class="in mono" style="background:#f9fafb">sifak_t_univ_uji</div><div class="hint">Migrasi tenant dijalankan otomatis setelah tenant dibuat.</div></div>'
             '<div class="banner info"><div><b>Pemeriksaan</b><div class="small">✓ Format regex &nbsp; ✓ Tidak reserved &nbsp; ✓ Belum dipakai tenant lain</div></div></div>')
    c += card("Langkah 2 — Slug & Subdomain", f'<div class="grid g2">{"<div>"+left+"</div><div>"+right+"</div>"}</div>',
              btn("Kembali") + btn("Lanjut: Admin Tenant →", "pr"))
    return shell("superadmin", "Tenant Universitas", "Super Admin", "Platform SIFAK", c, alerts=0), 860


def sa_config():
    c = header("Panel Pusat / Tenant / Universitas Esa Unggul", "Konfigurasi Tenant", "Pengaturan yang berbeda antaruniversitas.", btn("Batal") + btn("Simpan Konfigurasi", "pr"))
    c += '<div class="tabs">' + "".join(f'<span class="{"on" if i==0 else ""}">{t}</span>' for i, t in enumerate(
        ["Umum & Modul", "Akademik", "Ambang Sidang & Alert", "Nomor & Template Surat", "Bobot Rekomendasi", "Profil Lulusan", "Peran & Akses"])) + '</div>'
    mods = "".join(f'<div class="row between mb12"><div><b>{a}</b><div class="muted small">{b}</div></div><span class="tog {"on" if on else ""}"></span></div>'
                   for a, b, on in [("M1 Sidang Sempro & TA", "Pendaftaran, verifikasi, jadwal, berita acara", 1), ("M2 Surat Menyurat", "Katalog, persetujuan, nomor otomatis, QR", 1),
                                    ("M3 Monitoring & Alert", "Rule engine, eskalasi", 1), ("M4 KRS & Penjadwalan", "KRS, peminat, jadwal, ruang", 1),
                                    ("M5 Profiling Dosen", "Top-N dosen, lokasi, reservasi", 1), ("M6 Profiling Mahasiswa", "CPL, profil lulusan", 1), ("M7 Dokumen TA & Repositori", "Bab, versi, kompilasi", 1)])
    thr = (f'<div class="grid g2">{field("SKS minimal Sempro", "110")}{field("SKS minimal Sidang TA", "138")}{field("IPK minimal sidang", "2,75")}{field("Ambang alert IPK", "&lt; 2,50")}'
           f'{field("SKS lulus semester 6", "&lt; 50% kurikulum")}{field("Batas eskalasi alert tinggi", "3 hari")}</div>')
    num = field("Format nomor surat", '<span class="mono">{urut}/{kode}/FASILKOM-UEU/{bulan_romawi}/{tahun}</span>', hint="Contoh: 0127/SKA/FASILKOM-UEU/X/2026")
    w = "".join(f'<div class="mb12"><div class="row between" style="margin-bottom:6px"><span>{a}</span><b>{v}</b></div>{bar(v*2.5)}</div>' for a, v in
                [("Kecocokan rumpun & publikasi (cosine)", 40), ("Riwayat mengajar", 25), ("Sertifikasi", 15), ("Preferensi dosen", 20)])
    c += '<div class="grid g2">' + card("Modul Aktif", mods) + '<div class="grid">' + card("Ambang Sidang & Alert", thr) + \
         card("Bobot Rekomendasi Dosen (%)", w + '<div class="hint">Total 100% · Penalti overload: −10 per 3 SKS di atas beban maksimal</div>') + card("Nomor Surat", num) + '</div></div>'
    return shell("superadmin", "Tenant Universitas", "Super Admin", "Platform SIFAK", c, alerts=0), 1180


def rektor_dash():
    c = header("Eksekutif / Dasbor Universitas", "Dasbor Agregat Universitas", "Lintas fakultas · Tahun akademik 2026/2027 Ganjil · baca saja",
               '<div class="in sel" style="width:200px">2026/2027 Ganjil</div>' + btn("Unduh PDF"))
    c += f'<div class="grid g4 mb16">{stat("Mahasiswa aktif", "18.240", "+3,1% dari tahun lalu", "up")}{stat("Rata-rata IPK", "3,28", "+0,04", "up")}{stat("Tepat waktu lulus", "71%", "−2% dari target 73%", "dn")}{stat("Alert risiko tinggi", "312", "48 belum ditindaklanjuti", "dn")}</div>'
    fak = [("FASILKOM", 3120), ("FEB", 4210), ("FIKOM", 2860), ("FT", 2390), ("FIKES", 2740), ("FH", 1620), ("FDIK", 1300)]
    chart = bars_svg(fak, color="#1d4ed8")
    rows = [[f"<b>{a}</b>", b, c_, f'<div class="row">{bar(d, "#16a34a")}<span>{d}%</span></div>', e] for a, b, c_, d, e in
            [("FASILKOM", "3,31", "1.204", 74, "62"), ("FEB", "3,25", "1.640", 70, "88"), ("FIKOM", "3,30", "1.010", 72, "41"), ("FT", "3,18", "820", 64, "57"), ("FIKES", "3,36", "990", 79, "24")]]
    c += '<div class="grid g21">' + card("Mahasiswa aktif per fakultas", chart) + card("Status layanan", "".join(
        f'<div class="row between mb12"><span>{a}</span><b>{b}</b></div>' for a, b in [("Sidang terjadwal bulan ini", "286"), ("Surat terbit (30 hari)", "1.942"), ("Rata-rata waktu proses surat", "1,4 hari"), ("Dokumen TA di repositori", "4.118"), ("Jadwal kuliah bebas bentrok", "100%")])) + '</div>'
    c += '<div class="mt16">' + card("Perbandingan fakultas", table(["Fakultas", "IPK rata-rata", "Calon lulus", "Tepat waktu", "Alert terbuka"], rows), pad=False) + '</div>'
    return shell("rektor", "Dasbor Universitas", "Prof. Dr. Arief Kusuma", "Wakil Rektor I", c), 1080


# ---------------- M1 Sidang ----------------
def m1_daftar():
    c = header("Akademik / Sidang / Pendaftaran", "Pendaftaran Sidang", "Isi formulir; syarat divalidasi otomatis sesuai aturan tenant.")
    form = ('<div class="f"><label>Jenis sidang <em>*</em></label><div class="row"><span class="btn pr sm">Seminar Proposal</span><span class="btn sm">Sidang TA</span></div></div>'
            + field("Judul", "Sistem Rekomendasi Dosen Pengampu Berbasis TF-IDF pada Lingkungan Multi-Tenant", req=True)
            + field("Pembimbing", "Dr. Hendra Wijaya, M.Kom.", "sel")
            + '<div class="f"><label>Berkas persyaratan <em>*</em></label>'
            + "".join(f'<div class="row between" style="padding:9px 12px;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:6px"><span>{a}</span>{b}</div>'
                      for a, b in [("Draf proposal (PDF)", badge("proposal_v3.pdf", "ok")), ("Transkrip nilai", badge("transkrip.pdf", "ok")),
                                   ("Lembar persetujuan pembimbing", badge("Belum diunggah", "bad")), ("Bukti bebas administrasi", badge("bebas_adm.pdf", "ok"))])
            + '</div><div class="drop">Seret berkas ke sini atau <b style="color:#1d4ed8">pilih berkas</b> · PDF maks. 10 MB</div>')
    val = ('<div class="banner bad"><div><b>Belum memenuhi syarat</b><div class="small">Lengkapi 2 syarat di bawah untuk mengirim pendaftaran.</div></div></div>'
           + "".join(f'<div class="chk {k}"><span class="ic">{"✓" if k=="ok" else "✕"}</span><div><b>{a}</b><small>{b}</small></div></div>' for k, a, b in
                     [("ok", "SKS lulus: 118", "Minimal 110 SKS untuk Seminar Proposal"), ("ok", "IPK: 3,42", "Minimal 2,75"),
                      ("bad", "Mata kuliah prasyarat", "Metodologi Penelitian belum lulus (nilai: D). Wajib minimal C."),
                      ("ok", "Dokumen TA (M7)", "Bab 1–3 telah disetujui pembimbing"),
                      ("bad", "Kelengkapan berkas", "Lembar persetujuan pembimbing belum diunggah")])
           + '<div class="btn pr dis mt8" style="width:100%;justify-content:center">Kirim Pendaftaran</div>')
    c += '<div class="grid g32">' + card("Formulir pendaftaran", form) + card("Validasi syarat otomatis", val, badge("Real-time", "info")) + '</div>'
    return shell("mahasiswa", "Sidang (M1)", *MHS, c), 960


def m1_verifikasi():
    c = header("Sidang (M1) / Verifikasi Pendaftaran", "Antrean Verifikasi & Penetapan Penguji", "", '<div class="in sel" style="width:180px">Semua jenis</div>')
    rows = [["<b>Rina Kartika</b><div class='muted small'>20210801045</div>", badge("Sempro", "info"), "Dr. Hendra Wijaya", badge("Lolos validasi", "ok"), "21 Okt 2026", btn("Proses", "sm pr")],
            ["<b>Andi Pratama</b><div class='muted small'>20200801112</div>", badge("Sidang TA", "org"), "Dr. Maya Sari", badge("Lolos validasi", "ok"), "21 Okt 2026", btn("Proses", "sm")],
            ["<b>Dewi Anggraini</b><div class='muted small'>20210801077</div>", badge("Sempro", "info"), "Ir. Joko Susilo", badge("Lolos validasi", "ok"), "20 Okt 2026", btn("Proses", "sm")]]
    det = ('<dl class="kv mb16"><dt>Mahasiswa</dt><dd>Rina Kartika · Teknik Informatika</dd><dt>Judul</dt><dd>Sistem Rekomendasi Dosen Pengampu Berbasis TF-IDF</dd><dt>Pembimbing</dt><dd>Dr. Hendra Wijaya, M.Kom.</dd></dl>'
           + field("Penguji 1", "Dr. Hendra Wijaya, M.Kom.", "err sel", "✗ Penguji tidak boleh sama dengan pembimbing.", hcls="e")
           + field("Penguji 2", "Dr. Maya Sari, M.T.", "okb sel", "✓ Tersedia pada slot terpilih", hcls="o")
           + '<div class="f"><label>Usulan jadwal bebas bentrok</label>'
           + "".join(f'<div class="row between" style="padding:9px 12px;border:1px solid {"#1d4ed8" if i==0 else "#e5e7eb"};background:{"#eff6ff" if i==0 else "#fff"};border-radius:8px;margin-bottom:6px"><span><b>{a}</b> · {b}</span>{badge("Bebas bentrok","ok")}</div>'
                     for i, (a, b) in enumerate([("Selasa, 4 Nov 2026 09:00–10:30", "Ruang Sidang 402"), ("Rabu, 5 Nov 2026 13:00–14:30", "Ruang Sidang 403"), ("Kamis, 6 Nov 2026 10:00–11:30", "Daring (Zoom)")]))
           + '</div><div class="row">' + btn("Tolak & Kembalikan", "bad") + '<span class="sp"></span>' + btn("Ubah Manual") + btn("Setujui & Jadwalkan", "pr") + '</div>')
    c += '<div class="grid g2">' + card("Antrean (3)", table(["Mahasiswa", "Jenis", "Pembimbing", "Validasi", "Diajukan", ""], rows), pad=False) + card("Detail · Rina Kartika", det) + '</div>'
    return shell("admin", "Verifikasi Pendaftaran", *ADM, c), 900


def m1_jadwal():
    c = header("Sidang (M1) / Jadwal Sidang", "Jadwal Sidang", "Minggu 3–7 November 2026", btn("‹ Minggu lalu") + btn("Minggu depan ›") + btn("Unduh Jadwal", "pr"))
    days = ["Sen 3", "Sel 4", "Rab 5", "Kam 6", "Jum 7"]
    hours = ["08:00", "09:00", "10:00", "11:00", "13:00", "14:00", "15:00"]
    ev = {(1, 1): ("Rina K. · Sempro", "R.402", "#dbeafe", "#1e40af"), (1, 4): ("Andi P. · Sidang TA", "R.403", "#ffedd5", "#c2410c"),
          (2, 2): ("Dewi A. · Sempro", "R.402", "#dbeafe", "#1e40af"), (3, 0): ("Fajar N. · Sidang TA", "R.401", "#ffedd5", "#c2410c"),
          (3, 5): ("Lina M. · Sempro", "Daring", "#dbeafe", "#1e40af"), (4, 1): ("Yoga S. · Sidang TA", "R.403", "#ffedd5", "#c2410c"), (0, 3): ("Tia R. · Sempro", "R.401", "#dbeafe", "#1e40af")}
    g = '<div style="display:grid;grid-template-columns:70px repeat(5,1fr)">' + '<div></div>' + "".join(f'<div style="padding:10px;font-weight:600;border-bottom:1px solid #e5e7eb;text-align:center">{d}</div>' for d in days)
    for hi, h in enumerate(hours):
        g += f'<div style="padding:8px;color:#9ca3af;font-size:11px;border-bottom:1px solid #f3f4f6;height:76px">{h}</div>'
        for di in range(5):
            e = ev.get((di, hi))
            inner = f'<div style="background:{e[2]};color:{e[3]};border-left:3px solid {e[3]};border-radius:6px;padding:7px 8px;height:100%"><b>{e[0]}</b><div class="small">{e[1]} · 90 menit</div><div class="small">Penguji: 2 · Pembimbing: 1</div></div>' if e else ''
            g += f'<div style="border-bottom:1px solid #f3f4f6;border-left:1px solid #f3f4f6;padding:4px;height:76px">{inner}</div>'
    g += '</div>'
    c += '<div class="banner ok"><div><b>Tidak ada bentrok</b> pada dosen, ruang, maupun peserta untuk minggu ini. Notifikasi telah dikirim ke mahasiswa, pembimbing, dan penguji.</div></div>'
    c += card("Kalender sidang", g, badge("Sempro", "info") + badge("Sidang TA", "org"), pad=False)
    return shell("admin", "Jadwal Sidang", *ADM, c), 900


def m1_hasil():
    c = header("Bimbingan / Hasil Sidang", "Input Hasil Sidang", "Seminar Proposal · Andi Pratama · Selasa, 4 Nov 2026 13:00 · R.403")
    rows = [[a, f'<div class="in" style="width:80px;height:32px">{b}</div>', c_] for a, b, c_ in
            [("Penguasaan materi (30%)", "82", "24,6"), ("Metodologi (25%)", "78", "19,5"), ("Presentasi (20%)", "85", "17,0"), ("Penulisan (25%)", "80", "20,0")]]
    nilai = table(["Komponen", "Nilai", "Bobot"], rows) + '<div class="row between" style="padding:12px 14px;background:#f9fafb"><b>Nilai akhir</b><b style="font-size:18px">81,1 (A−)</b></div>'
    hasil = ('<div class="f"><label>Keputusan <em>*</em></label><div class="row">' + btn("Lulus", "sm") + btn("Lulus dengan Revisi", "sm pr") + btn("Tidak Lulus", "sm") + '</div></div>'
             + '<div class="f"><label>Catatan revisi</label><div class="ta">1. Perjelas batasan masalah pada Bab 1.<br>2. Tambahkan pembanding metode BM25 pada Bab 2.<br>3. Rapikan diagram ERD sesuai notasi.</div></div>'
             + field("Batas revisi", "18 November 2026")
             + '<div class="banner info"><div class="small">Setelah semua penguji mengisi, sistem membuat <b>Berita Acara (PDF)</b>, memperbarui status studi, dan mengarsipkan dokumen TA.</div></div>'
             + '<div class="row">' + btn("Simpan Draf") + '<span class="sp"></span>' + btn("Kirim Hasil", "pr") + '</div>')
    ba = ('<div style="border:1px solid #e5e7eb;border-radius:8px;padding:18px;font-family:\'DejaVu Serif\',serif;font-size:11.5px;line-height:1.6;background:#fff">'
          '<div style="text-align:center;font-weight:700">BERITA ACARA SEMINAR PROPOSAL</div><div style="text-align:center" class="small">No. 088/BA-SEMPRO/FASILKOM-UEU/XI/2026</div><br>'
          'Pada hari Selasa, 4 November 2026 telah dilaksanakan seminar proposal mahasiswa Andi Pratama (20200801112)…<br><br>'
          'Penguji 1: Dr. Hendra Wijaya ✓<br>Penguji 2: Dr. Maya Sari ⏳<br>Pembimbing: Ir. Joko Susilo ✓</div>')
    c += '<div class="grid g21">' + '<div class="grid">' + card("Penilaian", nilai, pad=False) + card("Keputusan & Revisi", hasil) + '</div>' + card("Pratinjau Berita Acara", ba, badge("Otomatis", "info")) + '</div>'
    return shell("dosen", "Hasil Sidang", *DSN, c), 1040


SCREENS_1 = {
    "00_Umum/01_Login_Tenant_Universitas": login,
    "00_Umum/02_Halaman_Tenant_Tidak_Tersedia": tenant_error,
    "01_SuperAdmin_Panel_Pusat/01_Dasbor_Platform": sa_dashboard,
    "01_SuperAdmin_Panel_Pusat/02_Daftar_Tenant_Universitas": sa_tenants,
    "01_SuperAdmin_Panel_Pusat/03_Buat_Tenant_Validasi_Slug": sa_create_tenant,
    "01_SuperAdmin_Panel_Pusat/04_Konfigurasi_Tenant": sa_config,
    "02_Rektor_WR/01_Dasbor_Agregat_Lintas_Fakultas": rektor_dash,
    "M1_Sidang/01_Mahasiswa_Pendaftaran_Sidang_Validasi_Syarat": m1_daftar,
    "M1_Sidang/02_AdminFakultas_Verifikasi_Penetapan_Penguji": m1_verifikasi,
    "M1_Sidang/03_AdminFakultas_Kalender_Jadwal_Sidang": m1_jadwal,
    "M1_Sidang/04_Dosen_Input_Hasil_Sidang_Berita_Acara": m1_hasil,
}
