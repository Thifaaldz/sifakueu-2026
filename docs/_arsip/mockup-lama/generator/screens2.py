from ui import *
from screens1 import MHS, DSN, ADM, KPR


def qr(size=96, seed=7):
    import random
    r = random.Random(seed)
    n = 21
    cs = size / n
    o = [f'<svg width="{size}" height="{size}" viewBox="0 0 {size} {size}"><rect width="{size}" height="{size}" fill="#fff"/>']
    for y in range(n):
        for x in range(n):
            fin = any(x0 <= x < x0 + 7 and y0 <= y < y0 + 7 for x0, y0 in ((0, 0), (14, 0), (0, 14)))
            if fin:
                lx, ly = (x % 7 if x < 7 else (x - 14) % 7), (y % 7 if y < 7 else (y - 14) % 7)
                on = lx in (0, 6) or ly in (0, 6) or (2 <= lx <= 4 and 2 <= ly <= 4)
            else:
                on = r.random() < .45
            if on:
                o.append(f'<rect x="{x*cs:.2f}" y="{y*cs:.2f}" width="{cs+.3:.2f}" height="{cs+.3:.2f}" fill="#111"/>')
    o.append('</svg>')
    return "".join(o)


# ---------------- M2 Surat ----------------
def m2_ajukan():
    c = header("Akademik / Surat / Pengajuan Baru", "Pengajuan Surat", "Pilih jenis surat dari katalog, lalu lengkapi isian template.")
    kat = [("Surat Keterangan Aktif Kuliah", "SKA", "1 hari", True), ("Surat Pengantar Penelitian / TA", "SPP", "2 hari", False),
           ("Surat Pengantar Magang", "SPM", "2 hari", False), ("Surat Rekomendasi Beasiswa", "SRB", "3 hari", False),
           ("Surat Izin Cuti Akademik", "SIC", "5 hari", False), ("Surat Keterangan Lulus", "SKL", "3 hari", False)]
    cat = '<div class="grid g2">' + "".join(
        f'<div style="padding:14px;border-radius:10px;border:{"2px solid #1d4ed8;background:#eff6ff" if on else "1px solid #e5e7eb"}">'
        f'<div class="row between"><b>{a}</b>{badge(k, "info" if on else "gray")}</div><div class="muted small mt8">Estimasi proses {e}</div></div>'
        for a, k, e, on in kat) + '</div>'
    form = ('<div class="banner info"><div class="small">Data pemohon diisi otomatis dari profil: <b>Rina Kartika · 20210801045 · Teknik Informatika · Semester 7</b></div></div>'
            + field("Keperluan", "Persyaratan pengajuan beasiswa Bank Indonesia 2026", req=True)
            + field("Ditujukan kepada", "Panitia Beasiswa Bank Indonesia")
            + field("Bahasa", "Bahasa Indonesia", "sel")
            + '<div class="f"><label>Lampiran</label><div class="drop">KTM.pdf · <b style="color:#1d4ed8">+ tambah lampiran</b></div></div>'
            + '<div class="f"><label>Alur persetujuan</label><div class="row small">' + badge("Admin Fakultas", "gray") + '→' + badge("Kaprodi", "gray") + '→' + badge("Wakil Dekan I", "gray") + '</div></div>'
            + '<div class="row">' + btn("Pratinjau Surat") + '<span class="sp"></span>' + btn("Kirim Pengajuan", "pr") + '</div>')
    c += '<div class="grid g2">' + card("1. Katalog jenis surat", cat) + card("2. Isian — Surat Keterangan Aktif Kuliah", form) + '</div>'
    rows = [["0127/SKA/FASILKOM-UEU/X/2026", "Surat Keterangan Aktif Kuliah", "14 Okt 2026", badge("Terbit", "ok"), btn("Unduh PDF", "sm")],
            ["—", "Surat Pengantar Penelitian / TA", "22 Okt 2026", badge("Menunggu Kaprodi", "warn"), btn("Lacak", "sm")],
            ["—", "Surat Pengantar Magang", "02 Okt 2026", badge("Dikembalikan", "bad"), btn("Perbaiki", "sm")]]
    c += '<div class="mt16">' + card("Riwayat pengajuan saya", table(["Nomor surat", "Jenis", "Diajukan", "Status", ""], rows), pad=False) + '</div>'
    return shell("mahasiswa", "Surat (M2)", *MHS, c), 1100


def m2_approval():
    c = header("Persetujuan / Surat", "Persetujuan Surat", "Surat yang menunggu persetujuan Anda sebagai Kaprodi.")
    rows = [["<b>Rina Kartika</b>", "Pengantar Penelitian / TA", "22 Okt", badge("Tahap 2/3", "warn")],
            ["<b>Fajar Nugroho</b>", "Rekomendasi Beasiswa", "22 Okt", badge("Tahap 2/3", "warn")],
            ["<b>Lina Marlina</b>", "Izin Cuti Akademik", "21 Okt", badge("Tahap 2/3", "warn")],
            ["<b>Yoga Saputra</b>", "Pengantar Magang", "20 Okt", badge("Tahap 2/3", "warn")]]
    left = card("Menunggu (4)", table(["Pemohon", "Jenis", "Masuk", "Tahap"], rows), pad=False)
    tl = "".join(f'<div class="row" style="align-items:flex-start;margin-bottom:12px"><span style="width:22px;height:22px;border-radius:50%;background:{c_};color:#fff;display:grid;place-items:center;font-size:11px;flex-shrink:0">{i}</span><div><b>{a}</b><div class="muted small">{b}</div></div></div>'
                 for a, b, c_, i in [("Diajukan · Rina Kartika", "22 Okt 2026 09:12", "#16a34a", "✓"), ("Admin Fakultas — Disetujui", "Sari Lestari · 22 Okt 2026 10:40", "#16a34a", "✓"),
                                      ("Kaprodi — Menunggu Anda", "Batas SLA: 24 Okt 2026", "#1d4ed8", "2"), ("Wakil Dekan I", "Belum", "#d1d5db", "3")])
    preview = ('<div style="border:1px solid #e5e7eb;border-radius:8px;padding:22px;font-family:\'DejaVu Serif\',serif;font-size:11.5px;line-height:1.7;background:#fff">'
               '<div style="text-align:center;border-bottom:2px solid #111;padding-bottom:8px;margin-bottom:12px"><b>FAKULTAS ILMU KOMPUTER — UNIVERSITAS ESA UNGGUL</b><div class="small">Jl. Arjuna Utara No. 9, Kebon Jeruk, Jakarta Barat</div></div>'
               '<div class="row between"><span>Nomor: <i style="color:#9ca3af">[diterbitkan setelah disetujui]</i></span><span>Jakarta, … 2026</span></div><br>'
               'Perihal: <b>Permohonan Izin Penelitian</b><br><br>Kepada Yth. Pimpinan PT Data Nusantara<br><br>Dengan hormat, bersama ini kami sampaikan bahwa mahasiswa:<br>'
               'Nama: <b>Rina Kartika</b> &nbsp; NIM: <b>20210801045</b><br>Program Studi: Teknik Informatika<br>bermaksud melakukan penelitian untuk Tugas Akhir…</div>')
    right = card("Detail pengajuan · Rina Kartika", '<div class="grid g2">' + '<div>' + preview + '</div><div><b class="mb12" style="display:block">Alur persetujuan</b>' + tl +
                 '<div class="f mt16"><label>Catatan (wajib bila dikembalikan)</label><div class="ta muted">Tulis catatan perbaikan…</div></div>'
                 '<div class="row">' + btn("Kembalikan", "bad") + '<span class="sp"></span>' + btn("Setujui", "ok") + '</div></div></div>')
    c += '<div class="grid" style="grid-template-columns:1fr 1.7fr">' + left + right + '</div>'
    return shell("kaprodi", "Persetujuan Surat", *KPR, c), 900


def m2_pdf():
    doc = ('<div style="width:794px;margin:0 auto;background:#fff;box-shadow:0 6px 30px rgba(0,0,0,.12);padding:56px 64px;font-family:\'DejaVu Serif\',serif;font-size:13px;line-height:1.75">'
           '<div class="row" style="border-bottom:3px double #111;padding-bottom:12px;gap:16px"><div style="width:64px;height:64px;border-radius:50%;background:#fff7ed;border:2px solid #ea580c;display:grid;place-items:center;font-weight:700;color:#ea580c;font-family:Inter">UEU</div>'
           '<div style="flex:1;text-align:center"><b style="font-size:15px">UNIVERSITAS ESA UNGGUL</b><br><b>FAKULTAS ILMU KOMPUTER</b><div style="font-size:11px">Jl. Arjuna Utara No. 9, Kebon Jeruk, Jakarta Barat 11510 · fasilkom.esaunggul.ac.id</div></div></div>'
           '<div style="text-align:center;margin:22px 0 4px"><b style="text-decoration:underline">SURAT KETERANGAN AKTIF KULIAH</b></div>'
           '<div style="text-align:center">Nomor: <b>0127/SKA/FASILKOM-UEU/X/2026</b></div><br>'
           'Yang bertanda tangan di bawah ini, Wakil Dekan I Fakultas Ilmu Komputer Universitas Esa Unggul, menerangkan bahwa:<br><br>'
           '<table style="width:auto;font-size:13px"><tr><td style="padding:2px 20px 2px 30px;border:0">Nama</td><td style="border:0;padding:2px">: Rina Kartika</td></tr>'
           '<tr><td style="padding:2px 20px 2px 30px;border:0">NIM</td><td style="border:0;padding:2px">: 20210801045</td></tr>'
           '<tr><td style="padding:2px 20px 2px 30px;border:0">Program Studi</td><td style="border:0;padding:2px">: Teknik Informatika (S1)</td></tr>'
           '<tr><td style="padding:2px 20px 2px 30px;border:0">Semester</td><td style="border:0;padding:2px">: 7 (Ganjil 2026/2027)</td></tr></table><br>'
           'adalah benar mahasiswa aktif pada Fakultas Ilmu Komputer Universitas Esa Unggul. Surat keterangan ini dibuat untuk keperluan <i>persyaratan pengajuan beasiswa Bank Indonesia 2026</i>.<br><br>'
           'Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.<br><br>'
           f'<div class="row between" style="align-items:flex-end"><div style="text-align:center;font-family:Inter;font-size:10.5px;color:#4b5563">{qr(110)}<div>Pindai untuk verifikasi keaslian</div><div class="mono" style="font-size:10px">sifak.id/v/8F2K-QX91</div></div>'
           '<div style="text-align:center">Jakarta, 14 Oktober 2026<br>Wakil Dekan I,<br><div style="height:64px;display:grid;place-items:center;color:#1d4ed8;font-style:italic">[tanda tangan elektronik]</div><b><u>Dr. Agung Mulyo, M.Kom.</u></b><br>NIDN 0312078501</div></div></div>')
    bar_ = ('<div class="row" style="background:#374151;color:#fff;padding:10px 20px"><b>0127-SKA-FASILKOM-UEU-X-2026.pdf</b><span class="sp"></span>'
            '<span class="btn sm" style="background:#4b5563;border:0;color:#fff">− 100% +</span><span class="btn sm pr">Unduh</span></div>')
    return page('<div style="background:#525659;min-height:100vh">' + bar_ + '<div style="padding:30px 0">' + doc + '</div></div>'), 1250, 1440, False


def m2_verify():
    body = ('<div style="min-height:100vh;background:#f4f5f7;display:flex;flex-direction:column;align-items:center;padding:60px 16px">'
            '<div class="row mb16"><div class="logo">S</div><b style="font-size:16px">SIFAK · Verifikasi Dokumen</b></div>'
            '<div class="card" style="width:600px;overflow:hidden"><div style="background:#16a34a;color:#fff;padding:22px 26px" class="row">'
            '<div style="width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.2);display:grid;place-items:center;font-size:22px">✓</div>'
            '<div><b style="font-size:18px">Dokumen ASLI</b><div style="opacity:.9">Terdaftar dan diterbitkan oleh SIFAK Universitas Esa Unggul</div></div></div>'
            '<div class="bd"><dl class="kv">' + "".join(f"<dt>{a}</dt><dd>{b}</dd>" for a, b in [
                ("Nomor surat", "0127/SKA/FASILKOM-UEU/X/2026"), ("Jenis", "Surat Keterangan Aktif Kuliah"), ("Atas nama", "Rina Kartika (2021****045)"),
                ("Diterbitkan", "14 Oktober 2026, 13:22 WIB"), ("Ditandatangani", "Dr. Agung Mulyo, M.Kom. — Wakil Dekan I"), ("Kode verifikasi", "8F2K-QX91"),
                ("Sidik jari dokumen", '<span class="mono">sha256: 9c1e…a47b</span>')]) +
            '</dl><div class="banner info mt16"><div class="small">Bandingkan isi dokumen dengan data di atas. Bila berbeda, dokumen kemungkinan telah diubah.</div></div></div></div>'
            '<div class="card mt16" style="width:600px;padding:16px 20px" class="row"><div class="row"><span class="b bad">Contoh: Tidak valid</span>'
            '<span class="muted small">Kode tidak ditemukan / dokumen dicabut — tampilan merah dengan peringatan.</span></div></div></div>')
    return page(body), 820, 1440, False


def m2_arsip():
    c = header("Layanan / Arsip Surat", "Arsip Surat Digital", "Pencarian dan jejak audit seluruh surat FASILKOM.", btn("Ekspor CSV") + btn("Katalog & Template", "pr"))
    filt = ('<div class="row wrap" style="padding:12px 16px;border-bottom:1px solid #f3f4f6"><div class="in ph0" style="width:300px">Cari nomor, nama, NIM…</div>'
            '<div class="in sel" style="width:200px">Semua jenis surat</div><div class="in sel" style="width:150px">Oktober 2026</div><div class="in sel" style="width:150px">Status: Terbit</div></div>')
    rows = [[f'<span class="mono">{n}</span>', a, b, d, badge("Terbit", "ok"), btn("PDF", "sm") + " " + btn("Audit", "sm")] for n, a, b, d in [
        ("0131/SPP/FASILKOM-UEU/X/2026", "Pengantar Penelitian", "Andi Pratama", "23 Okt"),
        ("0130/SKA/FASILKOM-UEU/X/2026", "Keterangan Aktif", "Dewi Anggraini", "23 Okt"),
        ("0129/SRB/FASILKOM-UEU/X/2026", "Rekomendasi Beasiswa", "Fajar Nugroho", "22 Okt"),
        ("0128/SPM/FASILKOM-UEU/X/2026", "Pengantar Magang", "Tia Rahma", "21 Okt"),
        ("0127/SKA/FASILKOM-UEU/X/2026", "Keterangan Aktif", "Rina Kartika", "14 Okt")]]
    audit = "".join(f'<div style="padding:10px 0;border-bottom:1px solid #f3f4f6"><b>{a}</b><div class="muted small">{b}</div></div>' for a, b in [
        ("Nomor 0127 diterbitkan otomatis", "Sistem · 14 Okt 13:22 · urutan 127 (setelah 0126)"), ("Disetujui Wakil Dekan I", "Dr. Agung Mulyo · 14 Okt 13:21"),
        ("Disetujui Kaprodi", "Dr. Budi Santoso · 14 Okt 11:05"), ("Disetujui Admin Fakultas", "Sari Lestari · 14 Okt 09:40"), ("Pengajuan dibuat", "Rina Kartika · 14 Okt 08:15")])
    c += '<div class="grid g21">' + card("1.942 surat", filt + table(["Nomor", "Jenis", "Pemohon", "Terbit", "Status", ""], rows), pad=False) + card("Jejak audit · 0127/SKA", audit) + '</div>'
    return shell("admin", "Arsip Surat (M2)", *ADM, c), 820


# ---------------- M3 Monitoring ----------------
def m3_mhs():
    c = header("Akademik / Alert Studi", "Dasbor Studi Saya", "Semester 7 · Teknik Informatika")
    c += f'<div class="grid g4 mb16">{stat("IPK", "3,42", "▲ 0,06 dari semester lalu", "up")}{stat("SKS lulus", "118 / 144", "82% kurikulum")}{stat("Semester", "7", "Batas studi: 14")}{stat("Status", badge("Aktif · Normal", "ok"))}</div>'
    ips = bars_svg([("S1", 3.2), ("S2", 3.35), ("S3", 3.1), ("S4", 3.5), ("S5", 3.45), ("S6", 3.6)], maxv=4, color="#1d4ed8")
    al = ('<div class="banner warn"><div><b>Sedang · Belum mendaftar Seminar Proposal</b><div class="small">SKS Anda sudah memenuhi syarat (118 ≥ 110). Segera daftar Sempro melalui menu Sidang.</div></div></div>'
          '<div class="banner info"><div><b>Info · Bab 3 menunggu persetujuan</b><div class="small">Dr. Hendra Wijaya memberi 2 komentar baru.</div></div></div>'
          '<div class="banner ok"><div><b>Selesai · KRS disetujui</b><div class="small">Dosen PA menyetujui KRS Ganjil 2026/2027.</div></div></div>')
    prog = "".join(f'<div class="mb12"><div class="row between" style="margin-bottom:6px"><span>{a}</span><b>{b}</b></div>{bar(p, col)}</div>' for a, b, p, col in [
        ("SKS lulus", "118/144", 82, "#1d4ed8"), ("Dokumen TA (Bab disetujui)", "2/5", 40, "#ea580c"), ("Lama studi", "7/8 semester target", 87, "#16a34a")])
    c += '<div class="grid g21">' + card("IP per semester", ips) + card("Progres kelulusan", prog) + '</div><div class="mt16">' + card("Alert & notifikasi", al, badge("3", "info")) + '</div>'
    return shell("mahasiswa", "Alert Studi (M3)", *MHS, c), 1000


def m3_risk():
    c = header("Monitoring (M3) / Mahasiswa Berisiko", "Mahasiswa Berisiko Terlambat Lulus", "Prodi Teknik Informatika · diperbarui otomatis setiap nilai final masuk", btn("Atur Rule") + btn("Ekspor", "pr"))
    c += f'<div class="grid g4 mb16">{stat("Risiko tinggi", "18", "6 sudah dieskalasi", "dn")}{stat("Risiko sedang", "41", "")}{stat("Risiko rendah", "63", "")}{stat("Ditindaklanjuti", "74%", "▲ 9% bulan ini", "up")}</div>'
    def ip(v):
        return f'<b style="color:{"#dc2626" if v < 2.5 else "#111827"}">{str(v).replace(".", ",")}</b>'
    rows = [[f"<b>{n}</b><div class='muted small'>{nim}</div>", s, ip(i), f'<div style="width:120px">{bar(k/1.44, "#dc2626" if k/1.44 < 50 else "#1d4ed8")}</div><span class="small">{k}/144</span>', r, badge(lv, cl), st]
            for n, nim, s, i, k, r, lv, cl, st in [
                ("Bayu Hermawan", "20200801033", 9, 2.21, 86, "IPK < 2,50 · SKS < 60%", "Tinggi", "bad", badge("Dieskalasi ke Kaprodi", "org")),
                ("Citra Ayu", "20220801019", 6, 2.48, 64, "IPK < 2,50 · SKS < 50% smt 6", "Tinggi", "bad", badge("Hari ke-2", "warn")),
                ("Doni Setiawan", "20190801120", 13, 2.95, 128, "Mendekati batas studi", "Tinggi", "bad", badge("Ditindaklanjuti", "ok")),
                ("Eka Putri", "20210801088", 7, 3.05, 116, "Belum daftar sempro (SKS cukup)", "Sedang", "warn", badge("Baru", "info")),
                ("Gilang Ramadhan", "20220801055", 6, 2.71, 79, "SKS di bawah rata-rata angkatan", "Rendah", "gray", badge("Baru", "info"))]]
    filt = '<div class="row" style="padding:12px 16px;border-bottom:1px solid #f3f4f6"><div class="in ph0" style="width:260px">Cari mahasiswa…</div><div class="in sel" style="width:150px">Angkatan: semua</div><div class="in sel" style="width:150px">Risiko: semua</div><div class="in sel" style="width:170px">Dosen PA: semua</div></div>'
    c += card("122 mahasiswa", filt + table(["Mahasiswa", "Smt", "IPK", "SKS lulus", "Pemicu (rule)", "Risiko", "Status alert"], rows), pad=False)
    return shell("kaprodi", "Mahasiswa Berisiko", *KPR, c), 860


def m3_detail():
    c = header("Monitoring (M3) / Alert & Eskalasi / ALR-2026-0412", "Detail Alert · Bayu Hermawan", "", badge("Risiko Tinggi", "bad") + badge("Dieskalasi", "org"))
    info = '<dl class="kv">' + "".join(f"<dt>{a}</dt><dd>{b}</dd>" for a, b in [("NIM", "20200801033"), ("Semester", "9"), ("IPK", "2,21"), ("SKS lulus", "86 / 144 (60%)"), ("Dosen PA", "Ir. Joko Susilo, M.T."),
                                                                               ("Rule terpicu", "IPK &lt; 2,50; SKS lulus &lt; 50% pada semester 6+"), ("Dibuat", "15 Okt 2026 (otomatis)"), ("Eskalasi", "18 Okt 2026 → Kaprodi (lewat 3 hari)")]) + '</dl>'
    tl = "".join(f'<div class="row" style="align-items:flex-start;margin-bottom:14px"><span style="width:10px;height:10px;border-radius:50%;background:{col};margin-top:4px;flex-shrink:0"></span><div><b>{a}</b><div class="muted small">{b}</div></div></div>' for a, b, col in [
        ("Alert dibuat oleh rule engine", "15 Okt 2026 07:00 · nilai final semester 8 masuk", "#dc2626"), ("Notifikasi ke mahasiswa & Dosen PA", "In-app + surel", "#6b7280"),
        ("Tidak ada tindak lanjut 3 hari", "Batas eskalasi alert tinggi", "#d97706"), ("Dieskalasi otomatis ke Kaprodi", "18 Okt 2026 07:00", "#ea580c")])
    form = ('<div class="f"><label>Jenis tindak lanjut <em>*</em></label><div class="in sel">Konseling akademik terjadwal</div></div>'
            + field("Tanggal pertemuan", "27 Oktober 2026, 10:00")
            + '<div class="f"><label>Catatan</label><div class="ta">Mahasiswa bekerja paruh waktu. Disepakati mengambil 18 SKS dengan prioritas mata kuliah mengulang; evaluasi ulang akhir semester.</div></div>'
            + '<div class="row">' + btn("Simpan Catatan") + '<span class="sp"></span>' + btn("Tandai Selesai & Tutup Alert", "ok") + '</div>')
    c += '<div class="grid g2"><div class="grid">' + card("Informasi", info) + card("Riwayat alert", tl) + '</div>' + card("Catat tindak lanjut", form) + '</div>'
    return shell("kaprodi", "Alert & Eskalasi", *KPR, c), 900


# ---------------- M4 KRS ----------------
def m4_krs():
    c = header("Akademik / KRS", "Kartu Rencana Studi", "Ganjil 2026/2027 · Dosen PA: Ir. Joko Susilo, M.T.", btn("Simpan Draf") + btn("Ajukan ke Dosen PA", "pr"))
    rows = [[f'<span class="mono">{k}</span>', f"<b>{n}</b>", s, j, v, '<span class="btn sm">+ Ambil</span>' if a == 0 else ('<span class="btn sm bad">Hapus</span>' if a == 1 else '<span class="btn sm dis">+ Ambil</span>')]
            for k, n, s, j, v, a in [
                ("IF4101", "Kecerdasan Buatan Lanjut", 3, "Sen 08:00 · R.301", badge("✓ Valid", "ok"), 1),
                ("IF4102", "Komputasi Awan", 3, "Sel 10:00 · Lab 2", badge("✓ Valid", "ok"), 1),
                ("IF4103", "Metodologi Penelitian", 2, "Rab 13:00 · R.305", badge("✓ Mengulang", "ok"), 1),
                ("IF4104", "Sistem Terdistribusi", 3, "Sen 08:00 · R.302", badge("✗ Bentrok dg IF4101", "bad"), 2),
                ("IF4205", "Deep Learning", 3, "Kam 08:00 · Lab 1", badge("✗ Prasyarat: Machine Learning", "bad"), 2),
                ("IF4106", "Etika Profesi", 2, "Jum 09:00 · R.201", badge("Tersedia", "gray"), 0)]]
    side = ('<div class="mb12"><div class="row between" style="margin-bottom:6px"><span>SKS diambil</span><b>8 / 24</b></div>' + bar(33) + '<div class="hint">Maks. 24 SKS (IPS 3,60)</div></div>'
            + '<div class="banner bad mt16"><div><b>2 mata kuliah tidak dapat diambil</b><div class="small">• IF4104 bentrok jadwal dengan IF4101<br>• IF4205 prasyarat belum terpenuhi</div></div></div>'
            + '<b>Jadwal mingguan</b>' + "".join(f'<div class="row between small" style="padding:7px 0;border-bottom:1px solid #f3f4f6"><span>{a}</span><span class="muted">{b}</span></div>' for a, b in
                                                [("Senin", "IF4101 08:00"), ("Selasa", "IF4102 10:00"), ("Rabu", "IF4103 13:00"), ("Kamis", "—"), ("Jumat", "—")]))
    c += '<div class="grid g21">' + card("Mata kuliah ditawarkan", table(["Kode", "Mata kuliah", "SKS", "Jadwal", "Validasi", ""], rows), pad=False) + card("Ringkasan", side, badge("Draf", "gray")) + '</div>'
    return shell("mahasiswa", "KRS (M4)", *MHS, c), 820


def m4_pa():
    c = header("Pengajaran / Persetujuan KRS", "Persetujuan KRS Mahasiswa Bimbingan", "Hanya Dosen PA yang dapat menyetujui KRS.")
    rows = [["<b>Rina Kartika</b><div class='muted small'>20210801045 · Smt 7</div>", "3,42", "20", badge("Menunggu", "warn"), btn("Tinjau", "sm pr")],
            ["<b>Eka Putri</b><div class='muted small'>20210801088 · Smt 7</div>", "3,05", "21", badge("Menunggu", "warn"), btn("Tinjau", "sm")],
            ["<b>Bayu Hermawan</b><div class='muted small'>20200801033 · Smt 9</div>", "<b style='color:#dc2626'>2,21</b>", "18", badge("Risiko tinggi", "bad"), btn("Tinjau", "sm")],
            ["<b>Gilang Ramadhan</b><div class='muted small'>20220801055 · Smt 6</div>", "2,71", "22", badge("Disetujui", "ok"), btn("Lihat", "sm")]]
    det = (table(["Kode", "Mata kuliah", "SKS"], [["IF4101", "Kecerdasan Buatan Lanjut", 3], ["IF4102", "Komputasi Awan", 3], ["IF4103", "Metodologi Penelitian (ulang)", 2],
                                                 ["IF4106", "Etika Profesi", 2], ["IF4199", "Tugas Akhir 1", 4], ["IF4110", "Keamanan Informasi", 3], ["IF4112", "Kewirausahaan Digital", 3]])
           + '<div style="padding:16px"><div class="row mb12">' + badge("✓ SKS 20 ≤ 24", "ok") + badge("✓ Prasyarat terpenuhi", "ok") + badge("✓ Tidak bentrok", "ok") + '</div>'
           + '<div class="f"><label>Catatan untuk mahasiswa</label><div class="ta muted">Opsional…</div></div><div class="row">' + btn("Kembalikan", "bad") + '<span class="sp"></span>' + btn("Setujui KRS", "ok") + '</div></div>')
    c += '<div class="grid g2">' + card("Mahasiswa bimbingan PA (24)", table(["Mahasiswa", "IPK", "SKS", "Status", ""], rows), pad=False) + card("KRS · Rina Kartika", det, pad=False) + '</div>'
    return shell("dosen", "Persetujuan KRS", *DSN, c), 860


def m4_peminat():
    c = header("KRS & Jadwal (M4) / Peminat Mata Kuliah", "Peminat Mata Kuliah", "Dihitung dari KRS yang telah disetujui · Ganjil 2026/2027", btn("Hitung Ulang") + btn("Lanjut ke Plotting Dosen →", "pr"))
    c += f'<div class="grid g4 mb16">{stat("KRS disetujui", "1.148 / 1.204", "95,3%", "up")}{stat("Mata kuliah dibuka", "86", "")}{stat("Kelas dibutuhkan", "142", "kapasitas 40/kelas")}{stat("Belum diplot dosen", "37 kelas", "", "dn")}</div>'
    data = [("KB Lanj.", 186), ("Kom. Awan", 164), ("Metopen", 152), ("Keamanan", 141), ("Sis. Terd.", 120), ("Etika", 98), ("Deep L.", 76), ("IoT", 54)]
    rows = [[f'<span class="mono">{k}</span>', n, p, kls, badge(s, cl)] for k, n, p, kls, s, cl in [
        ("IF4101", "Kecerdasan Buatan Lanjut", 186, 5, "2/5 diplot", "warn"), ("IF4102", "Komputasi Awan", 164, 5, "5/5 diplot", "ok"),
        ("IF4103", "Metodologi Penelitian", 152, 4, "0/4 diplot", "bad"), ("IF4110", "Keamanan Informasi", 141, 4, "4/4 diplot", "ok"), ("IF4104", "Sistem Terdistribusi", 120, 3, "1/3 diplot", "warn")]]
    c += '<div class="grid g2">' + card("Peminat per mata kuliah (top 8)", bars_svg(data, color="#1d4ed8")) + card("Kebutuhan kelas", table(["Kode", "Mata kuliah", "Peminat", "Kelas", "Plotting"], rows), pad=False) + '</div>'
    return shell("admin", "Peminat Mata Kuliah", *ADM, c), 820


def m4_jadwal():
    c = header("KRS & Jadwal (M4) / Jadwal Kuliah", "Penyusunan Jadwal Kuliah", "Ganjil 2026/2027 · Teknik Informatika", btn("Susun Otomatis") + btn("Alokasi Ruang Otomatis") + btn("Tetapkan Jadwal", "pr dis"))
    c += ('<div class="banner bad"><div><b>2 bentrok terdeteksi — jadwal belum dapat disimpan</b><div class="small">'
          '• <b>Dosen</b>: Dr. Hendra Wijaya mengajar IF4101-A dan IF4205-A pada Senin 08:00<br>• <b>Ruang</b>: R.302 dipakai IF4104-B dan IF4110-A pada Rabu 10:00</div></div></div>')
    days = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat"]
    slots = ["08:00–10:30", "10:30–13:00", "13:00–15:30", "15:30–18:00"]
    ev = {(0, 0): [("IF4101-A", "Hendra W. · R.301", "bad"), ("IF4205-A", "Hendra W. · Lab 1", "bad")], (0, 1): [("IF4102-A", "Maya S. · Lab 2", "")],
          (1, 0): [("IF4103-A", "Joko S. · R.305", "")], (1, 2): [("IF4102-B", "Maya S. · Lab 2", ""), ("IF4106-A", "Rudi H. · R.201", "")],
          (2, 1): [("IF4104-B", "Agung M. · R.302", "bad"), ("IF4110-A", "Sinta P. · R.302", "bad")], (2, 2): [("IF4101-B", "Rudi H. · R.301", "")],
          (3, 0): [("IF4110-B", "Sinta P. · R.303", "")], (3, 3): [("IF4103-B", "Joko S. · R.305", "")], (4, 1): [("IF4106-B", "Rudi H. · R.201", "")]}
    g = '<div style="display:grid;grid-template-columns:110px repeat(5,1fr)"><div></div>' + "".join(f'<div style="padding:10px;font-weight:600;text-align:center;border-bottom:1px solid #e5e7eb">{d}</div>' for d in days)
    for si, s in enumerate(slots):
        g += f'<div style="padding:10px;color:#6b7280;font-size:11.5px;border-bottom:1px solid #f3f4f6">{s}</div>'
        for di in range(5):
            items = "".join(f'<div style="border-radius:6px;padding:6px 8px;margin-bottom:4px;background:{"#fee2e2" if k else "#eff6ff"};border-left:3px solid {"#dc2626" if k else "#1d4ed8"}"><b class="small">{a}</b>{" ⚠" if k else ""}<div class="small muted">{b}</div></div>' for a, b, k in ev.get((di, si), []))
            g += f'<div style="border-left:1px solid #f3f4f6;border-bottom:1px solid #f3f4f6;padding:6px;min-height:96px">{items}</div>'
    g += '</div>'
    c += card("Grid jadwal (seret kelas untuk memindahkan)", g, badge("Normal", "info") + badge("Bentrok", "bad"), pad=False)
    return shell("admin", "Jadwal Kuliah", *ADM, c), 980


SCREENS_2 = {
    "M2_Surat_Menyurat/01_Mahasiswa_Katalog_Pengajuan_Surat": m2_ajukan,
    "M2_Surat_Menyurat/02_Kaprodi_Persetujuan_Berjenjang": m2_approval,
    "M2_Surat_Menyurat/03_Surat_PDF_Nomor_Otomatis_QR": m2_pdf,
    "M2_Surat_Menyurat/04_Halaman_Publik_Verifikasi_QR": m2_verify,
    "M2_Surat_Menyurat/05_AdminFakultas_Arsip_Jejak_Audit": m2_arsip,
    "M3_Monitoring_Alert/01_Mahasiswa_Dasbor_Studi_Alert": m3_mhs,
    "M3_Monitoring_Alert/02_Kaprodi_Daftar_Mahasiswa_Berisiko": m3_risk,
    "M3_Monitoring_Alert/03_Kaprodi_Detail_Alert_Eskalasi_Tindak_Lanjut": m3_detail,
    "M4_KRS_Penjadwalan/01_Mahasiswa_Pengisian_KRS_Validasi": m4_krs,
    "M4_KRS_Penjadwalan/02_DosenPA_Persetujuan_KRS": m4_pa,
    "M4_KRS_Penjadwalan/03_AdminFakultas_Peminat_Mata_Kuliah": m4_peminat,
    "M4_KRS_Penjadwalan/04_AdminFakultas_Penyusunan_Jadwal_Bentrok": m4_jadwal,
}
