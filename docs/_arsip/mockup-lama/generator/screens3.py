from ui import *
from screens1 import MHS, DSN, ADM, KPR


# ---------------- M5 Profiling Dosen ----------------
def m5_profil():
    c = header("Pengajaran / Profil Dosen", "Profil Dosen", "Data bibliometrik disinkronkan dari Google Scholar, SINTA, dan Scopus.", btn("Sinkronkan Publikasi") + btn("Unduh Laporan PDF", "pr"))
    head = ('<div class="row" style="gap:18px"><div class="av" style="width:72px;height:72px;font-size:22px">HW</div><div style="flex:1"><h2 style="font-size:19px">Dr. Hendra Wijaya, M.Kom.</h2>'
            '<div class="muted">NIDN 0315088102 · Lektor Kepala · Teknik Informatika</div><div class="mt8">' + "".join(f'<span class="pill">{t}</span>' for t in
                                                                                                                       ["Kecerdasan Buatan", "Pemrosesan Bahasa Alami", "Information Retrieval", "Machine Learning"]) + '</div></div>'
            '<div class="grid g3" style="gap:10px;width:360px">' + "".join(f'<div style="text-align:center;padding:10px;background:#f9fafb;border-radius:10px"><div style="font-size:20px;font-weight:700">{v}</div><div class="muted small">{l}</div></div>'
                                                                          for v, l in [("14", "h-index Scholar"), ("S2", "SINTA"), ("38", "Publikasi")]) + '</div></div>')
    pubs = table(["Judul publikasi", "Tahun", "Sumber", "Sitasi"], [
        ["TF-IDF and Cosine Similarity for Lecturer–Course Matching", 2025, badge("Scopus Q2", "info"), 21],
        ["Indonesian Thesis Topic Recommendation using BERT Embeddings", 2024, badge("SINTA 2", "ok"), 14],
        ["Hybrid Retrieval for Academic Repository Search", 2023, badge("Scopus Q3", "info"), 9],
        ["Klasifikasi Abstrak Skripsi dengan Naive Bayes", 2022, badge("SINTA 3", "ok"), 17]])
    teach = "".join(f'<div class="row between" style="padding:8px 0;border-bottom:1px solid #f3f4f6"><span>{a}</span><span class="muted small">{b}</span></div>' for a, b in [
        ("Kecerdasan Buatan", "8 semester"), ("Pemrosesan Bahasa Alami", "6 semester"), ("Machine Learning", "5 semester"), ("Algoritma & Pemrograman", "4 semester")])
    pref = ('<div class="f"><label>Preferensi mata kuliah</label><div>' + "".join(f'<span class="pill">{t}</span>' for t in ["Kecerdasan Buatan Lanjut", "NLP", "Deep Learning"]) + '<span class="pill" style="color:#1d4ed8">+ tambah</span></div></div>'
            + field("Beban maksimal", "12 SKS / semester") + '<div class="f"><label>Sertifikasi</label><div><span class="pill">Serdos 2015</span><span class="pill">TensorFlow Developer</span><span class="pill">AWS ML Specialty</span></div></div>')
    c += f'<div class="card bd mb16">{head}</div>'
    c += '<div class="grid g21">' + card("Publikasi (38)", pubs, pad=False) + '<div class="grid">' + card("Riwayat mengajar", teach) + card("Preferensi & sertifikasi", pref) + '</div></div>'
    return shell("dosen", "Profil Dosen (M5)", *DSN, c), 980


def m5_plotting():
    c = header("KRS & Jadwal (M4) / Plotting Dosen", "Plotting Dosen Pengampu", "Rekomendasi Top-N berbasis TF-IDF + cosine similarity dan skor berbobot tenant.")
    mk = ('<div class="in sel" style="height:auto;padding:10px 12px"><div><b>IF4103 · Metodologi Penelitian</b><div class="muted small">152 peminat · 4 kelas · 2 SKS</div></div></div>'
          '<div class="muted small mt8">Deskripsi MK: metode penelitian ilmiah, kajian literatur sistematis, desain eksperimen, penulisan ilmiah…</div>')
    cols = ["#1d4ed8", "#16a34a", "#d97706", "#7c3aed"]
    def stack(parts, pen):
        tot = sum(parts)
        return ('<div class="row" style="gap:0;height:10px;border-radius:6px;overflow:hidden;width:220px">' + "".join(f'<span style="width:{p*2.2}px;background:{c_};height:100%"></span>' for p, c_ in zip(parts, cols)) + '</div>'
                + (f'<div class="small dn">penalti overload −{pen}</div>' if pen else ''))
    rows = [[f"<b>#{r}</b>", f"<b>{n}</b><div class='muted small'>{d}</div>", f'<b style="font-size:15px">{s}</b>', stack(p, pen), f'{beban}', btn("Pilih", "sm pr" if r == 1 else "sm")]
            for r, n, d, s, p, pen, beban in [
                (1, "Dr. Maya Sari, M.T.", "cos 0,71 · Rekayasa Perangkat Lunak", 84.6, (30, 22, 13, 20), 0, "8/12 SKS"),
                (2, "Ir. Joko Susilo, M.T.", "cos 0,64 · Sistem Informasi", 79.2, (27, 25, 10, 18), 0, "10/12 SKS"),
                (3, "Dr. Hendra Wijaya, M.Kom.", "cos 0,58 · Kecerdasan Buatan", 71.5, (25, 15, 15, 20), 4, "14/12 SKS"),
                (4, "Rudi Hartono, M.Kom.", "cos 0,41 · Jaringan Komputer", 58.0, (18, 20, 8, 12), 0, "6/12 SKS"),
                (5, "Sinta Purnama, M.Cs.", "cos 0,33 · Keamanan Informasi", 52.3, (14, 18, 10, 10), 0, "9/12 SKS")]]
    leg = "".join(f'<span class="row small" style="gap:5px;margin-right:12px"><span style="width:10px;height:10px;border-radius:3px;background:{c_}"></span>{l}</span>' for l, c_ in
                  zip(["Rumpun & publikasi (40%)", "Riwayat mengajar (25%)", "Sertifikasi (15%)", "Preferensi (20%)"], cols))
    top = card("Top-5 rekomendasi · IF4103 Kelas C", '<div class="row wrap" style="padding:12px 16px;border-bottom:1px solid #f3f4f6">' + leg + '</div>' +
               table(["Rank", "Dosen", "Skor", "Kontribusi kriteria", "Beban", ""], rows), pad=False)
    just = ('<div class="banner warn"><div><b>Skor di bawah ambang (60)</b><div class="small">Anda memilih <b>Rudi Hartono, M.Kom.</b> (skor 58,0). Justifikasi tertulis wajib diisi.</div></div></div>'
            + '<div class="f"><label>Justifikasi <em>*</em></label><div class="ta">Dosen dengan skor lebih tinggi sudah penuh pada slot Kelas C (Kamis pagi). Rudi Hartono pernah mengampu MK serupa di program D3.</div><div class="hint">Minimal 30 karakter · tercatat di audit log</div></div>'
            + '<div class="row"><span class="sp"></span>' + btn("Batal") + btn("Tetapkan Dosen", "pr") + '</div>')
    c += '<div class="grid g12">' + '<div class="grid" style="align-content:start">' + card("Mata kuliah", mk) + card("Kelas", "".join(
        f'<div class="row between" style="padding:8px 0;border-bottom:1px solid #f3f4f6"><span>Kelas {k}</span>{badge(s, cl)}</div>' for k, s, cl in [("A", "Dr. Maya Sari", "ok"), ("B", "Ir. Joko Susilo", "ok"), ("C", "Belum", "warn"), ("D", "Belum", "warn")])) + '</div>' + \
         '<div class="grid">' + top + card("Penetapan · Kelas C", just) + '</div></div>'
    return shell("admin", "Plotting Dosen (M5)", *ADM, c), 1100


def m5_presensi():
    c = header("Pengajaran / Presensi Lokasi", "Presensi & Ketersediaan Konsultasi", "Lokasi hanya dibagikan kepada mahasiswa bimbingan dan uji Anda.")
    m = fake_map(760, 400, pins=[(330, 215, "#1d4ed8", "Posisi Anda · Gedung C Lt.4")],
                 extra='<circle cx="330" cy="190" r="70" fill="#1d4ed8" fill-opacity=".08" stroke="#1d4ed8" stroke-dasharray="4,4"/>')
    left = card("Lokasi saat ini", m, badge("Akurasi ±12 m", "info"), pad=False)
    right = ('<div class="banner ok"><div><b>Di dalam area kampus</b><div class="small">Radius geofence 150 m · Gedung C</div></div></div>'
             + '<div class="btn ok" style="width:100%;justify-content:center;height:44px">Presensi Masuk · 08:47</div>'
             + '<div class="f mt16"><label>Status ketersediaan</label><div class="row">' + btn("Tersedia", "sm pr") + btn("Sibuk", "sm") + btn("Di luar kampus", "sm") + '</div></div>'
             + field("Ruang konsultasi", "C.412 (Ruang Dosen TI)", "sel")
             + '<div class="f"><label>Jam konsultasi hari ini</label><div class="row wrap">' + "".join(f'<span class="pill">{t}</span>' for t in ["10:00–11:00", "13:00–14:00", "15:00–16:00"]) + '</div></div>'
             + '<div class="row between"><span>Kirim notifikasi ke 9 mahasiswa bimbingan</span><span class="tog on"></span></div>')
    hist = table(["Tanggal", "Masuk", "Keluar", "Lokasi"], [["24 Okt", "08:47", "—", "Gedung C"], ["23 Okt", "08:31", "16:10", "Gedung C"], ["22 Okt", "09:05", "15:42", "Gedung A"]])
    c += '<div class="grid g32">' + left + '<div class="grid">' + card("Presensi hari ini", right) + card("Riwayat", hist, pad=False) + '</div></div>'
    return shell("dosen", "Presensi Lokasi", *DSN, c), 900


def m5_peta_mhs():
    c = header("Tugas Akhir / Bimbingan & Lokasi", "Lokasi & Reservasi Bimbingan", "Hanya dosen pembimbing/penguji Anda yang ditampilkan.")
    m = fake_map(760, 420, pins=[(330, 215, "#16a34a", "Dr. Hendra W. · Tersedia"), (540, 120, "#d97706", "Dr. Maya S. · Sibuk")])
    dl = "".join(f'<div style="padding:12px;border:1px solid {"#1d4ed8" if i==0 else "#e5e7eb"};border-radius:10px;margin-bottom:8px;background:{"#eff6ff" if i==0 else "#fff"}"><div class="row between"><b>{a}</b>{badge(s, cl)}</div><div class="muted small mt8">{r} · {b}</div></div>'
                 for i, (a, r, b, s, cl) in enumerate([("Dr. Hendra Wijaya", "Pembimbing", "C.412 · presensi 08:47", "Tersedia", "ok"), ("Dr. Maya Sari", "Penguji Sempro", "Gedung E · rapat s.d. 11:00", "Sibuk", "warn")]))
    slots = '<div class="grid g3" style="gap:8px">' + "".join(f'<span class="btn sm {"pr" if t=="13:00" else ("dis" if t in ("10:00","15:30") else "")}" style="justify-content:center">{t}</span>' for t in ["10:00", "10:30", "13:00", "13:30", "15:00", "15:30"]) + '</div>'
    res = (field("Tanggal", "Jumat, 24 Oktober 2026") + '<div class="f"><label>Slot tersedia</label>' + slots + '</div>'
           + field("Topik bimbingan", "Revisi Bab 3 — desain eksperimen", req=True)
           + '<div class="btn pr" style="width:100%;justify-content:center">Ajukan Reservasi</div>'
           + '<div class="hint mt8">Dosen akan mengonfirmasi atau menjadwalkan ulang; Anda menerima notifikasi.</div>')
    c += '<div class="banner info"><div class="small">🔒 Privasi: lokasi dosen tidak ditampilkan kepada mahasiswa yang bukan bimbingan atau uji dosen tersebut.</div></div>'
    c += '<div class="grid" style="grid-template-columns:2fr 1fr">' + card("Peta kampus", m, pad=False) + '<div class="grid" style="align-content:start">' + card("Dosen saya", dl) + card("Reservasi · Dr. Hendra Wijaya", res) + '</div></div>'
    return shell("mahasiswa", "Bimbingan & Lokasi (M5)", *MHS, c), 1000


# ---------------- M6 Profiling Mahasiswa ----------------
def m6_cpl():
    c = header("Tugas Akhir / Profil & Rekomendasi", "Profil Saya & Rekomendasi Profil Lulusan", "SKS ditempuh 118/144 (82%) · rekomendasi aktif karena ≥ 50% kurikulum")
    axes = ["CPL-1", "CPL-2", "CPL-3", "CPL-4", "CPL-5", "CPL-6", "CPL-7", "CPL-8"]
    rd = radar(axes, [([.82, .74, .9, .6, .55, .78, .7, .85], "#1d4ed8", False), ([.8, .85, .85, .75, .7, .7, .8, .8], "#ea580c", True)], 340)
    leg = '<div class="row small" style="justify-content:center;gap:16px"><span class="row" style="gap:5px"><span style="width:14px;height:3px;background:#1d4ed8"></span>Skor Anda</span><span class="row" style="gap:5px"><span style="width:14px;height:3px;background:#ea580c"></span>Target: AI Engineer</span></div>'
    cpl = table(["CPL", "Deskripsi", "Skor"], [[f"<b style='white-space:nowrap'>{a}</b>", b, f'<div class="row" style="width:130px">{bar(v)}<b>{v}</b></div>'] for a, b, v in [
        ("CPL-1", "Analisis masalah komputasi", 82), ("CPL-2", "Rekayasa perangkat lunak", 74), ("CPL-3", "Kecerdasan buatan & data", 90), ("CPL-4", "Jaringan & infrastruktur", 60),
        ("CPL-5", "Keamanan informasi", 55), ("CPL-6", "Manajemen proyek TI", 78)]])
    prof = "".join(
        f'<div style="padding:14px;border-radius:10px;border:{"2px solid #1d4ed8;background:#eff6ff" if i==0 else "1px solid #e5e7eb"};margin-bottom:10px">'
        f'<div class="row between"><b>#{i+1} {n}</b><b style="font-size:18px;color:#1d4ed8">{s}%</b></div>{bar(s)}'
        f'<div class="small mt8"><b>Gap CPL:</b> {g}</div></div>'
        for i, (n, s, g) in enumerate([("AI / Machine Learning Engineer", 88, "CPL-4 −15, CPL-5 −15 → ambil <i>Keamanan Informasi</i>"),
                                       ("Data Scientist", 83, "CPL-2 −11, CPL-7 −10 → ambil <i>Statistika Lanjut</i>"),
                                       ("Software Engineer", 71, "CPL-2 −16, CPL-6 −7 → ambil <i>Arsitektur Perangkat Lunak</i>")]))
    c += '<div class="grid g3">' + card("Peta CPL", rd + leg) + card("Skor CPL (dari nilai MK × bobot pemetaan)", cpl, pad=False) + card("3 profil lulusan teratas", prof + '<div class="hint">Rekomendasi bersifat saran; keputusan tetap pada Anda.</div>') + '</div>'
    return shell("mahasiswa", "Profil & Rekomendasi (M6)", *MHS, c), 820


def m6_topik():
    c = header("Tugas Akhir / Profil & Rekomendasi / Topik TA", "Rekomendasi Topik TA & Calon Pembimbing", "Berdasarkan kecocokan teks (riwayat MK & minat) dan rumpun keilmuan dosen.")
    c += '<div class="tabs"><span>Profil Lulusan</span><span class="on">Topik TA & Pembimbing</span></div>'
    c += '<div class="card bd mb16"><div class="row"><b>Minat Anda:</b>' + "".join(f'<span class="pill">{t}</span>' for t in ["NLP", "Sistem rekomendasi", "Pendidikan"]) + '<span class="pill" style="color:#1d4ed8">ubah minat</span></div></div>'
    topics = [("Rekomendasi Dosen Pengampu dengan TF-IDF & Cosine Similarity", 0.86, ["Information Retrieval", "Rekomendasi"]),
              ("Klasifikasi Topik Skripsi dengan IndoBERT", 0.81, ["NLP", "Deep Learning"]),
              ("Deteksi Mahasiswa Berisiko Drop-out dengan Gradient Boosting", 0.74, ["Machine Learning", "Learning Analytics"]),
              ("Chatbot Layanan Akademik Berbasis RAG", 0.69, ["NLP", "LLM"])]
    tc = "".join(f'<div style="padding:14px 0;border-bottom:1px solid #f3f4f6"><div class="row between"><b>{a}</b>{badge(f"Kecocokan {int(s*100)}%", "ok" if s > .8 else "info")}</div>'
                 f'<div class="mt8">{"".join(f"<span class=pill>{t}</span>" for t in tags)}</div></div>' for a, s, tags in topics)
    sup = "".join(f'<div class="row" style="padding:12px 0;border-bottom:1px solid #f3f4f6"><div class="av">{"".join(w[0] for w in n.replace("Dr. ","").split()[:2])}</div><div style="flex:1"><b>{n}</b><div class="muted small">{r} · kuota {q}</div></div><div style="text-align:right"><b>{s}%</b><div class="small muted">cocok</div></div></div>'
                  for n, r, q, s in [("Dr. Hendra Wijaya", "Kecerdasan Buatan / NLP", "2 dari 10", 89), ("Dr. Maya Sari", "Rekayasa Perangkat Lunak", "5 dari 10", 77), ("Sinta Purnama, M.Cs.", "Keamanan Informasi", "1 dari 8", 64)])
    c += '<div class="grid g2">' + card("Usulan topik TA", tc) + card("Calon pembimbing", sup + '<div class="row mt12"><span class="sp"></span>' + btn("Ajukan Topik & Pembimbing", "pr") + '</div>') + '</div>'
    return shell("mahasiswa", "Profil & Rekomendasi (M6)", *MHS, c), 820


def m6_sebaran():
    c = header("Analitik / Sebaran Profil Lulusan", "Dasbor Sebaran Profil Lulusan", "Prodi Teknik Informatika · mahasiswa dengan SKS ≥ 50% kurikulum (n = 642)",
               '<div class="in sel" style="width:170px">Angkatan: semua</div>' + btn("Unduh"))
    parts = [("AI / ML Engineer", 168, "#1d4ed8"), ("Software Engineer", 201, "#16a34a"), ("Data Scientist", 112, "#d97706"), ("Network & Cloud Engineer", 89, "#7c3aed"), ("Cyber Security Analyst", 72, "#dc2626")]
    d = '<div class="row" style="gap:28px;align-items:center">' + donut(parts, 200, 30, "642") + f'<div style="flex:1">{legend(parts)}</div></div>'
    ang = bars_svg([("2019", 68), ("2020", 142), ("2021", 218), ("2022", 214)], color="#1d4ed8")
    gap = table(["CPL", "Rata-rata", "Mahasiswa di bawah target"], [[a, f'<div class="row" style="width:150px">{bar(v, "#d97706" if v < 70 else "#1d4ed8")}<b>{v}</b></div>', n] for a, v, n in [
        ("CPL-5 Keamanan informasi", 61, "248 (39%)"), ("CPL-4 Jaringan & infrastruktur", 66, "201 (31%)"), ("CPL-7 Statistika & data", 72, "133 (21%)"), ("CPL-2 Rekayasa PL", 78, "84 (13%)")]])
    c += '<div class="grid g2">' + card("Distribusi profil lulusan teratas", d) + card("Mahasiswa terprofil per angkatan", ang) + '</div><div class="mt16">' + card("CPL paling lemah (bahan evaluasi kurikulum)", gap, pad=False) + '</div>'
    return shell("kaprodi", "Sebaran Profil Lulusan", *KPR, c), 960


# ---------------- M7 Dokumen TA ----------------
def chapters(active):
    st = [("Judul & Abstrak", "Disetujui", "ok"), ("Bab 1 Pendahuluan", "Disetujui", "ok"), ("Bab 2 Tinjauan Pustaka", "Disetujui", "ok"),
          ("Bab 3 Metodologi", "Revisi", "warn"), ("Bab 4 Hasil & Pembahasan", "Draf", "gray"), ("Bab 5 Penutup", "Belum", "gray"), ("Daftar Isi", "Otomatis", "info"), ("Daftar Pustaka", "Disetujui", "ok")]
    return "".join(f'<div class="row between" style="padding:9px 10px;border-radius:8px;{"background:#eff6ff;" if a==active else ""}"><span class="{"bold" if a==active else ""}">{a}</span>{badge(s, c_)}</div>' for a, s, c_ in st)


def m7_editor():
    c = header("Tugas Akhir / Dokumen TA", "Dokumen Tugas Akhir", "Sistem Rekomendasi Dosen Pengampu Berbasis TF-IDF · Pembimbing: Dr. Hendra Wijaya",
               btn("Riwayat Versi") + btn("Simpan Versi", "pr"))
    prog = '<div style="padding:4px 10px 12px"><div class="row between small" style="margin-bottom:6px"><span>Bab disetujui</span><b>4/7</b></div>' + bar(57, "#16a34a") + '</div>'
    tool = '<div class="row" style="padding:8px 12px;border-bottom:1px solid #e5e7eb;gap:4px;background:#f9fafb">' + "".join(f'<span class="btn sm" style="border:0;background:transparent">{t}</span>' for t in ["B", "I", "U", "H2", "H3", "• Daftar", "1. Daftar", "Tabel", "Gambar", "Sitasi", "Rumus"]) + '<span class="sp"></span><span class="muted small">Tersimpan otomatis 10:42 · v3.4</span></div>'
    text = ('<div style="padding:24px 36px;font-family:\'DejaVu Serif\',serif;font-size:13.5px;line-height:1.85;min-height:520px">'
            '<h3 style="font-family:Inter;margin-bottom:10px">BAB 3 METODOLOGI PENELITIAN</h3><b style="font-family:Inter">3.1 Desain Penelitian</b><p>Penelitian ini menggunakan pendekatan eksperimen dengan membandingkan '
            '<span style="background:#fef3c7;border-bottom:2px solid #d97706">kinerja TF-IDF dan BM25 dalam memetakan publikasi dosen ke deskripsi mata kuliah</span>. Data publikasi diperoleh dari SINTA dan Google Scholar…</p>'
            '<b style="font-family:Inter">3.2 Pengumpulan Data</b><p>Data yang digunakan terdiri atas 412 judul dan abstrak publikasi dosen FASILKOM serta 86 deskripsi mata kuliah kurikulum 2024. '
            '<span style="background:#fef3c7;border-bottom:2px solid #d97706">Pra-pemrosesan meliputi case folding, tokenisasi, stopword removal, dan stemming Sastrawi.</span></p>'
            '<b style="font-family:Inter">3.3 Evaluasi</b><p>Evaluasi menggunakan precision@k dan nDCG terhadap penugasan aktual tiga semester terakhir…</p></div>')
    comm = "".join(f'<div style="padding:12px;border:1px solid #fde68a;background:#fffbeb;border-radius:10px;margin-bottom:10px"><div class="row between"><b class="small">Dr. Hendra Wijaya</b><span class="muted small">{t}</span></div><div class="mt8">{m}</div><div class="row mt8">' + btn("Balas", "sm") + btn("Tandai selesai", "sm") + '</div></div>'
                   for t, m in [("23 Okt", "Jelaskan alasan memilih BM25 sebagai pembanding, dan sebutkan parameternya (k1, b)."), ("23 Okt", "Sebutkan sumber kamus stopword dan versi Sastrawi yang dipakai.")])
    c += ('<div class="grid" style="grid-template-columns:250px 1fr 300px">' + card("Struktur dokumen", prog + chapters("Bab 3 Metodologi"), pad=False)
          + card("Bab 3 Metodologi · berbasis template FASILKOM", tool + text, badge("Revisi", "warn"), pad=False) + card("Komentar pembimbing (2)", comm) + '</div>')
    return shell("mahasiswa", "Dokumen TA (M7)", *MHS, c), 940


def m7_review():
    c = header("Bimbingan / Review Bab TA", "Review Bab · Rina Kartika", "Bab 3 Metodologi · versi 3.4 diunggah 24 Okt 2026 10:42")
    diff = ('<div style="padding:20px 28px;font-family:\'DejaVu Serif\',serif;font-size:13px;line-height:1.85">'
            '<b style="font-family:Inter">3.1 Desain Penelitian</b><p>Penelitian ini menggunakan pendekatan eksperimen dengan membandingkan kinerja TF-IDF '
            '<del style="background:#fee2e2;color:#991b1b">dan metode lain</del> <ins style="background:#dcfce7;color:#166534;text-decoration:none">dan BM25 (k1 = 1,2; b = 0,75) sebagai baseline karena banyak dipakai pada sistem temu kembali</ins> '
            'dalam memetakan publikasi dosen ke deskripsi mata kuliah.</p><b style="font-family:Inter">3.2 Pengumpulan Data</b><p>Pra-pemrosesan meliputi case folding, tokenisasi, stopword removal '
            '<ins style="background:#dcfce7;color:#166534;text-decoration:none">(kamus Tala, 758 kata)</ins>, dan stemming Sastrawi <ins style="background:#dcfce7;color:#166534;text-decoration:none">v1.0.1</ins>.</p></div>')
    ver = table(["Versi", "Waktu", "Perubahan"], [["<b>v3.4</b>", "24 Okt 10:42", "+3 −1 paragraf"], ["v3.3", "22 Okt 21:10", "+5 −2 paragraf"], ["v3.2", "19 Okt 15:03", "Bab baru dari template"]])
    act = ('<div class="f"><label>Komentar umum</label><div class="ta">Revisi sudah menjawab kedua komentar. Lanjutkan ke Bab 4.</div></div>'
           + '<div class="f"><label>Penilaian bab</label><div class="row">' + btn("Perlu Revisi", "sm") + btn("Setujui Bab", "sm pr") + '</div></div>'
           + '<div class="row"><span class="sp"></span>' + btn("Kirim Review", "ok") + '</div>')
    c += '<div class="grid g21">' + card("Perbandingan v3.3 → v3.4", '<div class="row" style="padding:10px 16px;border-bottom:1px solid #f3f4f6">' + badge("+ ditambah", "ok") + badge("− dihapus", "bad") + '</div>' + diff, pad=False) + \
         '<div class="grid" style="align-content:start">' + card("Keputusan", act) + card("Log revisi", ver, pad=False) + '</div></div>'
    return shell("dosen", "Review Bab TA", *DSN, c), 820


def m7_kompilasi():
    c = header("Tugas Akhir / Dokumen TA / Kompilasi", "Kompilasi Dokumen Utuh", "Gabungkan seluruh bab sesuai template menjadi PDF/DOCX.")
    chk = "".join(f'<div class="chk ok"><span class="ic">✓</span><div><b>{a}</b><small>{b}</small></div></div>' for a, b in [
        ("Seluruh bab disetujui pembimbing", "Judul, Bab 1–5, Daftar Pustaka"), ("Daftar isi, tabel, dan gambar", "Dibangkitkan otomatis dari heading"),
        ("Format sitasi APA 7", "48 referensi tervalidasi"), ("Kelengkapan halaman awal", "Pengesahan, pernyataan orisinalitas, abstrak ID/EN")])
    out = ('<div class="f"><label>Format keluaran</label><div class="row">' + btn("PDF", "sm pr") + btn("DOCX", "sm pr") + '</div></div>'
           + field("Template", "Template TA FASILKOM UEU 2026", "sel")
           + '<div class="btn pr" style="width:100%;justify-content:center;height:44px">Kompilasi Sekarang</div>'
           + '<div class="mt16" style="padding:12px;border-radius:10px;background:#f9fafb"><div class="row between small" style="margin-bottom:6px"><span>Memproses di antrean (LibreOffice)…</span><b>72%</b></div>' + bar(72) + '</div>')
    hist = table(["Berkas", "Dibuat", "Ukuran", ""], [["TA_RinaKartika_final_v1.pdf", "24 Okt 11:02", "3,8 MB", btn("Unduh", "sm")], ["TA_RinaKartika_final_v1.docx", "24 Okt 11:02", "2,1 MB", btn("Unduh", "sm")]])
    c += ('<div class="banner ok"><div><b>Siap dikompilasi.</b> Setelah kompilasi, dokumen dapat dilampirkan otomatis pada pendaftaran Sidang TA (M1).</div></div>'
          '<div class="grid g2">' + card("Pemeriksaan kelengkapan", chk) + '<div class="grid">' + card("Keluaran", out) + card("Hasil kompilasi", hist, pad=False) + '</div></div>')
    return shell("mahasiswa", "Dokumen TA (M7)", *MHS, c), 900


def m7_repo():
    c = header("Tugas Akhir / Repositori TA", "Repositori Tugas Akhir", "Dokumen final yang telah lulus sidang · akses sesuai hak pengguna")
    srch = ('<div class="card bd mb16"><div class="row"><div class="in" style="flex:1;height:44px">rekomendasi dosen tf-idf</div>' + btn("Cari", "pr") + '</div>'
            '<div class="row mt12 wrap">' + "".join(f'<div class="in sel" style="width:170px;height:32px">{t}</div>' for t in ["Prodi: semua", "Tahun: 2020–2026", "Pembimbing: semua", "Profil lulusan: semua"]) + '</div></div>')
    res = "".join(f'<div style="padding:16px 18px;border-bottom:1px solid #f3f4f6"><div class="row between"><b style="font-size:14px;color:#1d4ed8">{t}</b>{badge(acc, ac)}</div>'
                  f'<div class="muted small mt8">{a} · {p} · {y} · Pembimbing: {pb}</div><div class="mt8" style="line-height:1.6">{ab}</div>'
                  f'<div class="row mt8">{"".join(f"<span class=pill>{k}</span>" for k in kw)}</div></div>'
                  for t, a, p, y, pb, ab, kw, acc, ac in [
                      ("Sistem Rekomendasi Dosen Pengampu Menggunakan <mark>TF-IDF</mark> dan Cosine Similarity", "Andi Pratama", "Teknik Informatika", 2025, "Dr. Hendra Wijaya",
                       "Penelitian ini memetakan publikasi dosen ke deskripsi mata kuliah untuk menghasilkan <mark>rekomendasi dosen</mark> pengampu…", ["Information Retrieval", "Rekomendasi"], "Teks penuh", "ok"),
                      ("Pemetaan Kompetensi Dosen Berbasis Data Bibliometrik SINTA", "Lina Marlina", "Sistem Informasi", 2024, "Dr. Maya Sari",
                       "Data bibliometrik dari SINTA diolah dengan <mark>TF-IDF</mark> untuk mengelompokkan kompetensi dosen…", ["Bibliometrik", "Clustering"], "Abstrak saja", "warn"),
                      ("Rekomendasi Topik Skripsi dengan Pendekatan Content-Based Filtering", "Yoga Saputra", "Teknik Informatika", 2023, "Ir. Joko Susilo",
                       "Sistem merekomendasikan topik skripsi berdasarkan riwayat nilai dan minat mahasiswa…", ["Content-Based", "Pendidikan"], "Teks penuh", "ok")])
    c += srch + card("38 hasil", res, '<div class="in sel" style="width:150px;height:32px">Paling relevan</div>', pad=False)
    return shell("mahasiswa", "Repositori TA", *MHS, c), 900


def m7_admin_progres():
    c = header("Layanan / Progres Dokumen TA", "Pemantauan Progres Dokumen TA", "FASILKOM · Ganjil 2026/2027")
    c += f'<div class="grid g4 mb16">{stat("Mahasiswa TA aktif", "412", "")}{stat("Siap kompilasi", "57", "")}{stat("Revisi > 14 hari", "33", "perlu perhatian", "dn")}{stat("Masuk repositori", "128", "semester ini", "up")}</div>'
    def dots(n):
        cols = {"o": "#16a34a", "w": "#d97706", "g": "#e5e7eb"}
        return '<div class="row" style="gap:4px">' + "".join(f'<span style="width:22px;height:10px;border-radius:4px;background:{cols[ch]}"></span>' for ch in n) + '</div>'
    rows = [[f"<b>{a}</b><div class='muted small'>{p}</div>", b, dots(d), u, badge(s, cl)] for a, p, b, d, u, s, cl in [
        ("Rina Kartika", "TI", "Dr. Hendra Wijaya", "ooowggg", "2 hari lalu", "Revisi Bab 3", "warn"), ("Andi Pratama", "TI", "Ir. Joko Susilo", "ooooooo", "Hari ini", "Siap kompilasi", "ok"),
        ("Dewi Anggraini", "SI", "Dr. Maya Sari", "oowgggg", "18 hari lalu", "Revisi tertunda", "bad"), ("Fajar Nugroho", "TI", "Dr. Hendra Wijaya", "oooowgg", "5 hari lalu", "Review Bab 4", "info")]]
    c += card("Progres per mahasiswa", '<div class="row" style="padding:12px 16px;border-bottom:1px solid #f3f4f6;gap:14px">' + "".join(f'<span class="row small" style="gap:5px"><span style="width:14px;height:8px;border-radius:3px;background:{c_}"></span>{l}</span>' for l, c_ in [("Disetujui", "#16a34a"), ("Revisi/Review", "#d97706"), ("Belum", "#e5e7eb")]) +
              '<span class="muted small">Urutan: Judul · Bab 1–5 · Dapus</span></div>' + table(["Mahasiswa", "Pembimbing", "Status bab", "Aktivitas terakhir", "Status"], rows), pad=False)
    return shell("admin", "Progres Dokumen TA", *ADM, c), 760


# ---------------- Mobile ----------------
def mobile():
    def phone(inner, title):
        return (f'<div style="width:390px;height:844px;border-radius:44px;background:#111;padding:12px;box-shadow:0 20px 50px rgba(0,0,0,.25)">'
                f'<div style="width:100%;height:100%;border-radius:34px;background:#f4f5f7;overflow:hidden;position:relative">'
                f'<div class="row between" style="padding:14px 24px 6px;font-weight:600;font-size:12px"><span>09:41</span><span>●●● 5G ▮</span></div>'
                f'<div class="row" style="padding:8px 18px 12px;background:#fff;border-bottom:1px solid #e5e7eb"><span style="font-size:18px">☰</span><b style="font-size:15px">{title}</b><span class="sp"></span><div class="av" style="width:30px;height:30px;font-size:11px">RK</div></div>'
                f'<div style="padding:14px 16px">{inner}</div>'
                '<div class="row" style="position:absolute;bottom:0;left:0;right:0;background:#fff;border-top:1px solid #e5e7eb;padding:10px 18px 22px;justify-content:space-around">'
                + "".join(f'<div style="text-align:center;font-size:10px;color:{"#1d4ed8" if i==0 else "#6b7280"}"><div style="width:22px;height:22px;border-radius:6px;margin:0 auto 3px;background:{"#dbeafe" if i==0 else "#f3f4f6"}"></div>{t}</div>'
                          for i, t in enumerate(["Beranda", "KRS", "Sidang", "TA", "Surat"])) + '</div></div></div>')
    a = (f'<div class="grid g2" style="gap:10px">{stat("IPK", "3,42")}{stat("SKS", "118")}</div>'
         '<div class="banner warn mt12" style="font-size:12px"><div><b>Belum daftar Sempro</b><div>SKS sudah memenuhi syarat.</div></div></div>'
         '<div class="card bd"><b>Jadwal hari ini</b>' + "".join(f'<div class="row between small" style="padding:8px 0;border-bottom:1px solid #f3f4f6"><span>{x}</span><span class="muted">{y}</span></div>' for x, y in [("Kecerdasan Buatan Lanjut", "08:00 R.301"), ("Bimbingan TA", "13:00 C.412")]) + '</div>'
         '<div class="card bd mt12"><b>Progres TA</b><div class="mt8">' + bar(57, "#16a34a") + '</div><div class="small muted mt8">4/7 bab disetujui</div></div>')
    b = ('<div class="card" style="overflow:hidden">' + fake_map(360, 260, pins=[(160, 140, "#16a34a", "Dr. Hendra W.")]) + '</div>'
         '<div class="card bd mt12"><div class="row between"><b>Dr. Hendra Wijaya</b>' + badge("Tersedia", "ok") + '</div><div class="small muted mt8">C.412 · konsultasi 13:00–14:00</div>'
         '<div class="btn pr mt12" style="width:100%;justify-content:center">Reservasi Bimbingan</div></div>')
    c_ = ('<div class="chk ok"><span class="ic">✓</span><div><b>SKS 118</b><small>min. 110</small></div></div><div class="chk ok"><span class="ic">✓</span><div><b>IPK 3,42</b><small>min. 2,75</small></div></div>'
          '<div class="chk bad"><span class="ic">✕</span><div><b>Prasyarat</b><small>Metodologi Penelitian belum lulus</small></div></div><div class="btn pr dis" style="width:100%;justify-content:center">Kirim Pendaftaran</div>')
    body = ('<div style="min-height:100vh;background:linear-gradient(180deg,#eef2ff,#f4f5f7);padding:40px 50px"><h1 style="font-size:22px">Tampilan Responsif Mobile — Mahasiswa</h1>'
            '<p class="muted mb16">Kebutuhan non-fungsional: antarmuka responsif pada perangkat mobile.</p><div class="row" style="gap:40px;align-items:flex-start">'
            + phone(a, "Dasbor") + phone(b, "Lokasi Dosen") + phone(c_, "Daftar Sidang") + '</div></div>')
    return page(body), 1000, 1440, False


SCREENS_3 = {
    "M5_Profiling_Dosen/01_Dosen_Profil_Publikasi_Bibliometrik": m5_profil,
    "M5_Profiling_Dosen/02_AdminFakultas_Plotting_TopN_Justifikasi": m5_plotting,
    "M5_Profiling_Dosen/03_Dosen_Presensi_Geolocation": m5_presensi,
    "M5_Profiling_Dosen/04_Mahasiswa_Peta_Lokasi_Reservasi_Bimbingan": m5_peta_mhs,
    "M6_Profiling_Mahasiswa/01_Mahasiswa_Skor_CPL_Top3_Profil_Lulusan": m6_cpl,
    "M6_Profiling_Mahasiswa/02_Mahasiswa_Rekomendasi_Topik_Calon_Pembimbing": m6_topik,
    "M6_Profiling_Mahasiswa/03_Kaprodi_Dasbor_Sebaran_Profil_Lulusan": m6_sebaran,
    "M7_Dokumen_TA_Repositori/01_Mahasiswa_Editor_Bab_TA_Komentar": m7_editor,
    "M7_Dokumen_TA_Repositori/02_Dosen_Review_Bab_Log_Revisi": m7_review,
    "M7_Dokumen_TA_Repositori/03_Mahasiswa_Kompilasi_PDF_DOCX": m7_kompilasi,
    "M7_Dokumen_TA_Repositori/04_Repositori_TA_Pencarian": m7_repo,
    "M7_Dokumen_TA_Repositori/05_AdminFakultas_Progres_Dokumen_TA": m7_admin_progres,
    "99_Responsif_Mobile/01_Mahasiswa_Mobile_Dasbor_Lokasi_Sidang": mobile,
}
