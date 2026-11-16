"""Komponen dasar mockup SIFAK (gaya Filament: sidebar + topbar)."""
import os

CSS = """
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0}
:root{--p:#1d4ed8;--p50:#eff6ff;--p100:#dbeafe;--p700:#1e40af;--g50:#f9fafb;--g100:#f3f4f6;--g200:#e5e7eb;--g300:#d1d5db;
--g400:#9ca3af;--g500:#6b7280;--g600:#4b5563;--g700:#374151;--g900:#111827;--ok:#16a34a;--ok50:#f0fdf4;--bad:#dc2626;--bad50:#fef2f2;
--warn:#d97706;--warn50:#fffbeb;--org:#ea580c}
body{font-family:Inter,'Noto Sans','Ubuntu',sans-serif;font-size:13px;color:var(--g900);background:#f4f5f7}
.app{display:flex;min-height:100vh}
.side{width:248px;background:#fff;border-right:1px solid var(--g200);padding:18px 14px;flex-shrink:0}
.brand{display:flex;align-items:center;gap:10px;padding:0 6px 16px;border-bottom:1px solid var(--g100);margin-bottom:12px}
.logo{width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,#1d4ed8,#ea580c);color:#fff;font-weight:700;display:grid;place-items:center;font-size:14px}
.brand b{font-size:15px;display:block}.brand small{color:var(--g500);font-size:11px}
.grp{font-size:10.5px;text-transform:uppercase;letter-spacing:.06em;color:var(--g400);font-weight:600;margin:14px 8px 6px}
.mi{display:flex;align-items:center;gap:10px;padding:7px 10px;border-radius:8px;color:var(--g700);font-weight:500;margin-bottom:1px}
.mi i{width:18px;height:18px;border-radius:5px;background:var(--g100);display:inline-block;flex-shrink:0;position:relative}
.mi i:after{content:'';position:absolute;inset:5px;border-radius:2px;border:1.5px solid var(--g400)}
.mi.on{background:var(--p50);color:var(--p)}.mi.on i{background:var(--p100)}.mi.on i:after{border-color:var(--p)}
.mi .cnt{margin-left:auto;background:var(--bad);color:#fff;font-size:10px;border-radius:10px;padding:1px 6px}
.main{flex:1;min-width:0}
.top{height:60px;background:#fff;border-bottom:1px solid var(--g200);display:flex;align-items:center;padding:0 28px;gap:16px}
.search{flex:0 0 320px;height:36px;border:1px solid var(--g200);border-radius:8px;background:var(--g50);display:flex;align-items:center;padding:0 12px;color:var(--g400)}
.tenant{display:flex;align-items:center;gap:8px;padding:5px 10px;border:1px solid var(--g200);border-radius:8px;font-weight:500}
.dot{width:8px;height:8px;border-radius:50%;background:var(--ok);display:inline-block}
.sp{flex:1}.bell{width:34px;height:34px;border-radius:8px;border:1px solid var(--g200);position:relative;display:grid;place-items:center;color:var(--g500)}
.bell b{position:absolute;top:-4px;right:-4px;background:var(--bad);color:#fff;font-size:9px;border-radius:9px;padding:1px 5px}
.user{display:flex;align-items:center;gap:10px}.av{width:34px;height:34px;border-radius:50%;background:var(--p100);color:var(--p);font-weight:700;display:grid;place-items:center;font-size:12px}
.user small{display:block;color:var(--g500);font-size:11px}
.content{padding:24px 28px}
.crumb{color:var(--g500);font-size:12px;margin-bottom:6px}
.ph{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:20px;gap:16px}
.ph h1{font-size:22px;font-weight:700;letter-spacing:-.01em}.ph p{color:var(--g500);margin-top:4px}
.btn{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border-radius:8px;font-weight:600;font-size:13px;border:1px solid var(--g300);background:#fff;color:var(--g700);white-space:nowrap}
.btn.pr{background:var(--p);border-color:var(--p);color:#fff}.btn.ok{background:var(--ok);border-color:var(--ok);color:#fff}
.btn.bad{background:#fff;border-color:#fecaca;color:var(--bad)}.btn.sm{height:28px;padding:0 10px;font-size:12px}
.btn.dis{opacity:.45}
.card{background:#fff;border:1px solid var(--g200);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03)}
.card .hd{padding:14px 18px;border-bottom:1px solid var(--g100);display:flex;align-items:center;justify-content:space-between;gap:10px}
.card .hd h3{font-size:14px;font-weight:600}.card .hd small{color:var(--g500)}
.card .bd{padding:18px}
.grid{display:grid;gap:16px}.g2{grid-template-columns:1fr 1fr}.g3{grid-template-columns:repeat(3,1fr)}.g4{grid-template-columns:repeat(4,1fr)}
.g21{grid-template-columns:2fr 1fr}.g12{grid-template-columns:1fr 2fr}.g32{grid-template-columns:3fr 2fr}
.stat{padding:16px 18px}.stat .l{color:var(--g500);font-size:12px;font-weight:500}.stat .v{font-size:26px;font-weight:700;margin-top:6px}
.stat .d{font-size:11.5px;margin-top:4px}.up{color:var(--ok)}.dn{color:var(--bad)}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:11.5px;color:var(--g500);font-weight:600;padding:10px 14px;background:var(--g50);border-bottom:1px solid var(--g200)}
td{padding:11px 14px;border-bottom:1px solid var(--g100);vertical-align:middle}
tr:last-child td{border-bottom:0}
.b{display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;white-space:nowrap}
.b.ok{background:#dcfce7;color:#15803d}.b.bad{background:#fee2e2;color:#b91c1c}.b.warn{background:#fef3c7;color:#b45309}
.b.info{background:var(--p100);color:var(--p700)}.b.gray{background:var(--g100);color:var(--g600)}.b.org{background:#ffedd5;color:#c2410c}
.f{margin-bottom:14px}.f label{display:block;font-weight:600;font-size:12.5px;margin-bottom:6px;color:var(--g700)}
.f label em{color:var(--bad);font-style:normal}
.in{height:38px;border:1px solid var(--g300);border-radius:8px;padding:0 12px;display:flex;align-items:center;background:#fff;color:var(--g900)}
.in.ph0{color:var(--g400)}.in.err{border-color:var(--bad);box-shadow:0 0 0 3px #fee2e2}.in.okb{border-color:var(--ok)}
.in.sel:after{content:'▾';margin-left:auto;color:var(--g400)}
.ta{min-height:80px;border:1px solid var(--g300);border-radius:8px;padding:10px 12px;line-height:1.55}
.hint{font-size:11.5px;color:var(--g500);margin-top:5px}.hint.e{color:var(--bad)}.hint.o{color:var(--ok)}
.drop{border:1.5px dashed var(--g300);border-radius:10px;padding:16px;text-align:center;color:var(--g500);background:var(--g50)}
.chk{display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:8px;margin-bottom:8px}
.chk.ok{background:var(--ok50);border:1px solid #bbf7d0}.chk.bad{background:var(--bad50);border:1px solid #fecaca}
.chk .ic{width:20px;height:20px;border-radius:50%;color:#fff;display:grid;place-items:center;font-size:12px;font-weight:700;flex-shrink:0}
.chk.ok .ic{background:var(--ok)}.chk.bad .ic{background:var(--bad)}
.chk b{display:block}.chk small{color:var(--g600)}
.banner{display:flex;gap:12px;padding:12px 16px;border-radius:10px;margin-bottom:16px;align-items:flex-start}
.banner.bad{background:var(--bad50);border:1px solid #fecaca;color:#991b1b}.banner.warn{background:var(--warn50);border:1px solid #fde68a;color:#92400e}
.banner.ok{background:var(--ok50);border:1px solid #bbf7d0;color:#166534}.banner.info{background:var(--p50);border:1px solid var(--p100);color:var(--p700)}
.bar{height:8px;border-radius:8px;background:var(--g100);overflow:hidden}.bar span{display:block;height:100%;border-radius:8px;background:var(--p)}
.tabs{display:flex;gap:4px;border-bottom:1px solid var(--g200);margin-bottom:16px}
.tabs span{padding:9px 14px;font-weight:600;color:var(--g500);border-bottom:2px solid transparent;margin-bottom:-1px}
.tabs span.on{color:var(--p);border-color:var(--p)}
.muted{color:var(--g500)}.small{font-size:11.5px}.bold{font-weight:600}.mono{font-family:'DejaVu Sans Mono',monospace;font-size:12px}
.row{display:flex;align-items:center;gap:10px}.between{justify-content:space-between}.wrap{flex-wrap:wrap}
.mt8{margin-top:8px}.mt12{margin-top:12px}.mt16{margin-top:16px}.mb12{margin-bottom:12px}.mb16{margin-bottom:16px}
.tog{width:36px;height:20px;border-radius:20px;background:var(--g300);position:relative;flex-shrink:0}
.tog:after{content:'';position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff}
.tog.on{background:var(--p)}.tog.on:after{left:18px}
.kv{display:grid;grid-template-columns:150px 1fr;gap:8px 12px}.kv dt{color:var(--g500)}.kv dd{font-weight:500}
.pill{display:inline-block;padding:3px 10px;border-radius:999px;background:var(--g100);color:var(--g700);font-size:11.5px;margin:0 4px 4px 0}
.step{display:flex;align-items:center;gap:8px}.step .n{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:12px;background:var(--g200);color:var(--g600)}
.step.done .n{background:var(--ok);color:#fff}.step.cur .n{background:var(--p);color:#fff}.step .ln{flex:1;height:2px;background:var(--g200);min-width:30px}
.step.done .ln{background:var(--ok)}
"""

ICON_LETTER = {}

# Mode wireframe (WIREFRAME=1): tata letak sama, tampilan low-fidelity abu-abu.
WIREFRAME = os.environ.get("WIREFRAME") == "1"

WF_CSS = """
html{filter:grayscale(1)}
body{background:#fff}
.side,.top,.card,.in,.ta,.btn,.search,.tenant,.bell,.drop,.chk,.banner,th{border-color:#8a8a8a!important;border-width:1.5px!important}
.card,.btn,.in{box-shadow:none!important}
.card{border-radius:4px}.btn,.in,.search,.tenant,.bell{border-radius:3px}
.btn.pr,.btn.ok{background:#555!important;border-color:#555!important}
.logo{background:#fff!important;color:#555!important;border:1.5px solid #555;border-radius:3px;font-size:9px}
.logo:before{content:'LOGO'}.logo{font-size:0}.logo:before{font-size:8.5px}
.av{background:#fff!important;border:1.5px solid #555;color:#555!important}
.mi.on{background:#e6e6e6!important;color:#111!important}
.b{background:#fff!important;color:#333!important;border:1px solid #777}
.chk,.banner{background:#f4f4f4!important;color:#222!important}
.chk .ic{background:#555!important}
.bar span{background:#777!important}
.hero{background:#f2f2f2!important;color:#333!important;border-right:1.5px solid #8a8a8a}
.hero span{background:#fff!important;border:1px solid #8a8a8a}
.wf-ph{position:relative;display:block;background:#f2f2f2;border:1.5px solid #8a8a8a}
.wf-ph:before,.wf-ph:after{content:'';position:absolute;inset:0;background:linear-gradient(to top right,transparent calc(50% - 1px),#b5b5b5,transparent calc(50% + 1px))}
.wf-ph:after{background:linear-gradient(to top left,transparent calc(50% - 1px),#b5b5b5,transparent calc(50% + 1px))}
.wf-ph span{position:absolute;right:12px;bottom:12px;background:#fff;border:1.5px solid #8a8a8a;padding:6px 12px;font-weight:600;color:#444;z-index:1;text-align:center;font-size:12px}
.wf-pin{position:absolute;z-index:2;transform:translate(-50%,-100%);background:#fff;border:1.5px solid #444;padding:3px 8px;font-size:11px;font-weight:600;white-space:nowrap}
.wf-pin:before{content:'\\25BC';margin-right:5px}
"""


def page(body, width=1440):
    return f"""<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width={width}"><title>SIFAK</title><style>{CSS}{WF_CSS if WIREFRAME else ""}</style></head>
<body>{body}</body></html>"""


MENUS = {
    "superadmin": [("Panel Pusat", ["Dasbor Platform", "Tenant Universitas", "Domain & Subdomain", "Pengguna Pusat", "Audit Log"]),
                   ("Sistem", ["Antrean & Job", "Pengaturan"])],
    "mahasiswa": [("Beranda", ["Dasbor Saya"]),
                  ("Akademik", ["KRS (M4)", "Sidang (M1)", "Surat (M2)", "Alert Studi (M3)"]),
                  ("Tugas Akhir", ["Dokumen TA (M7)", "Bimbingan & Lokasi (M5)", "Profil & Rekomendasi (M6)", "Repositori TA"])],
    "dosen": [("Beranda", ["Dasbor Dosen"]),
              ("Pengajaran", ["Persetujuan KRS", "Jadwal Mengajar", "Profil Dosen (M5)", "Presensi Lokasi"]),
              ("Bimbingan", ["Mahasiswa Bimbingan", "Review Bab TA", "Hasil Sidang", "Reservasi Bimbingan", "Alert Mahasiswa PA"])],
    "admin": [("Beranda", ["Dasbor Fakultas"]),
              ("Sidang (M1)", ["Verifikasi Pendaftaran", "Jadwal Sidang"]),
              ("KRS & Jadwal (M4)", ["Peminat Mata Kuliah", "Plotting Dosen (M5)", "Jadwal Kuliah", "Ruangan"]),
              ("Layanan", ["Arsip Surat (M2)", "Katalog & Template", "Progres Dokumen TA"]),
              ("Master Data", ["Mahasiswa", "Dosen", "Kurikulum & CPL"])],
    "kaprodi": [("Beranda", ["Dasbor Prodi"]),
                ("Monitoring (M3)", ["Mahasiswa Berisiko", "Alert & Eskalasi"]),
                ("Persetujuan", ["Persetujuan Surat"]),
                ("Analitik", ["Sebaran Profil Lulusan", "Progres TA Prodi"])],
    "rektor": [("Eksekutif", ["Dasbor Universitas", "Perbandingan Fakultas", "Kelulusan & Studi", "Laporan"])],
}


def shell(role, active, user, sub, content, tenant="Universitas Esa Unggul", alerts=3):
    side = ['<aside class="side"><div class="brand"><div class="logo">S</div><div><b>SIFAK</b>'
            f'<small>{"Panel Pusat" if role == "superadmin" else tenant}</small></div></div>']
    for g, items in MENUS[role]:
        side.append(f'<div class="grp">{g}</div>')
        for it in items:
            cnt = ''
            on = ' on' if it == active else ''
            side.append(f'<div class="mi{on}"><i></i>{it}{cnt}</div>')
    side.append('</aside>')
    ten = ('<div class="tenant"><span class="dot"></span>sifak.id · Panel Pusat</div>' if role == "superadmin"
           else f'<div class="tenant"><span class="dot"></span>esaunggul.sifak.id</div>')
    ini = "".join(w[0] for w in user.split()[:2]).upper()
    top = (f'<header class="top"><div class="search">Cari…  <span class="small" style="margin-left:auto">Ctrl K</span></div>'
           f'{ten}<div class="sp"></div><div class="bell">●{f"<b>{alerts}</b>" if alerts else ""}</div>'
           f'<div class="user"><div class="av">{ini}</div><div><b>{user}</b><small>{sub}</small></div></div></header>')
    return page(f'<div class="app">{"".join(side)}<div class="main">{top}<div class="content">{content}</div></div></div>')


def header(crumb, title, desc="", actions=""):
    return (f'<div class="crumb">{crumb}</div><div class="ph"><div><h1>{title}</h1>'
            f'{f"<p>{desc}</p>" if desc else ""}</div><div class="row">{actions}</div></div>')


def card(title, body, extra="", pad=True, sub=""):
    s = f'<small>{sub}</small>' if sub else ''
    return (f'<div class="card"><div class="hd"><div><h3>{title}</h3>{s}</div><div class="row">{extra}</div></div>'
            f'<div class="{"bd" if pad else ""}">{body}</div></div>')


def stat(label, value, delta="", cls=""):
    return f'<div class="card stat"><div class="l">{label}</div><div class="v">{value}</div><div class="d {cls}">{delta}</div></div>'


def table(heads, rows):
    h = "".join(f"<th>{x}</th>" for x in heads)
    r = "".join("<tr>" + "".join(f"<td>{c}</td>" for c in row) + "</tr>" for row in rows)
    return f"<table><thead><tr>{h}</tr></thead><tbody>{r}</tbody></table>"


def badge(t, c="gray"):
    return f'<span class="b {c}">{t}</span>'


def btn(t, c=""):
    return f'<span class="btn {c}">{t}</span>'


def field(label, value, cls="", hint="", req=False, hcls=""):
    r = '<em>*</em>' if req else ''
    h = f'<div class="hint {hcls}">{hint}</div>' if hint else ''
    return f'<div class="f"><label>{label} {r}</label><div class="in {cls}">{value}</div>{h}</div>'


def bar(pct, color="var(--p)", h=8):
    return f'<div class="bar" style="height:{h}px"><span style="width:{pct}%;background:{color}"></span></div>'


def bars_svg(data, w=520, h=200, color="#1d4ed8", maxv=None, labels=True):
    maxv = maxv or max(v for _, v in data)
    n = len(data)
    bw = (w - 40) / n
    out = [f'<svg width="100%" viewBox="0 0 {w} {h+30}">']
    for i in range(5):
        y = 10 + (h - 10) * i / 4
        out.append(f'<line x1="30" x2="{w}" y1="{y}" y2="{y}" stroke="#eef0f3"/>')
        out.append(f'<text x="24" y="{y+4}" font-size="10" fill="#9ca3af" text-anchor="end">{round(maxv*(4-i)/4)}</text>')
    for i, (lab, v) in enumerate(data):
        bh = (h - 10) * v / maxv
        x = 36 + i * bw
        c = color[i] if isinstance(color, list) else color
        out.append(f'<rect x="{x+bw*.18}" y="{h-bh}" width="{bw*.64}" height="{bh}" rx="4" fill="{c}"/>')
        if labels:
            out.append(f'<text x="{x+bw/2}" y="{h+16}" font-size="10.5" fill="#6b7280" text-anchor="middle">{lab}</text>')
    out.append('</svg>')
    return "".join(out)


def donut(parts, size=170, thick=26, center=""):
    import math
    tot = sum(v for _, v, _ in parts)
    r = (size - thick) / 2
    c = 2 * math.pi * r
    off = 0
    o = [f'<svg width="{size}" height="{size}" viewBox="0 0 {size} {size}"><g transform="rotate(-90 {size/2} {size/2})">']
    for _, v, col in parts:
        L = c * v / tot
        o.append(f'<circle cx="{size/2}" cy="{size/2}" r="{r}" fill="none" stroke="{col}" stroke-width="{thick}" '
                 f'stroke-dasharray="{L-2} {c-L+2}" stroke-dashoffset="{-off}"/>')
        off += L
    o.append(f'</g><text x="50%" y="50%" text-anchor="middle" dy="6" font-size="20" font-weight="700" fill="#111827">{center}</text></svg>')
    return "".join(o)


def legend(parts):
    return "".join(f'<div class="row between mb12"><div class="row"><span style="width:10px;height:10px;border-radius:3px;background:{c}"></span>{l}</div><b>{v}</b></div>' for l, v, c in parts)


def radar(axes, series, size=300):
    import math
    cx = cy = size / 2
    R = size / 2 - 44
    n = len(axes)
    pt = lambda i, f: (cx + R * f * math.sin(2 * math.pi * i / n), cy - R * f * math.cos(2 * math.pi * i / n))
    o = [f'<svg width="{size}" height="{size}">']
    for k in (0.25, .5, .75, 1):
        ps = " ".join(f"{x:.1f},{y:.1f}" for x, y in (pt(i, k) for i in range(n)))
        o.append(f'<polygon points="{ps}" fill="none" stroke="#e5e7eb"/>')
    for i, a in enumerate(axes):
        x, y = pt(i, 1)
        o.append(f'<line x1="{cx}" y1="{cy}" x2="{x}" y2="{y}" stroke="#e5e7eb"/>')
        lx, ly = pt(i, 1.2)
        o.append(f'<text x="{lx}" y="{ly+4}" font-size="11" fill="#4b5563" text-anchor="middle" font-weight="600">{a}</text>')
    for vals, col, dash in series:
        ps = " ".join(f"{x:.1f},{y:.1f}" for x, y in (pt(i, v) for i, v in enumerate(vals)))
        o.append(f'<polygon points="{ps}" fill="{col}" fill-opacity="{0 if dash else .18}" stroke="{col}" stroke-width="2" {"stroke-dasharray=5,4" if dash else ""}/>')
    o.append('</svg>')
    return "".join(o)


def fake_map(w=760, h=420, pins=(), extra=""):
    if WIREFRAME:
        tags = "".join(f'<div class="wf-pin" style="left:{x / w * 100:.1f}%;top:{y / h * 100:.1f}%">{lab}</div>' for x, y, _, lab in pins)
        return (f'<div class="wf-ph" style="aspect-ratio:{w}/{h};width:100%">{tags}'
                '<span>PETA LOKASI<br><small>Leaflet / OpenStreetMap</small></span></div>')
    o = [f'<svg width="100%" viewBox="0 0 {w} {h}" style="display:block;border-radius:0 0 12px 12px;background:#eef2e6">']
    blocks = [(30, 30, 160, 110), (220, 30, 200, 70), (450, 30, 140, 120), (620, 30, 120, 90), (30, 170, 120, 100),
              (180, 130, 240, 140), (450, 180, 140, 90), (620, 150, 120, 140), (30, 300, 200, 100), (260, 300, 160, 100),
              (450, 300, 290, 100)]
    for x, y, bw, bh in blocks:
        o.append(f'<rect x="{x}" y="{y}" width="{bw}" height="{bh}" rx="6" fill="#e3e8d8"/>')
    o.append(f'<rect x="200" y="140" width="210" height="120" rx="8" fill="#dbe4f5" stroke="#9db4e6"/>'
             f'<text x="305" y="205" font-size="12" fill="#3b5aa8" text-anchor="middle" font-weight="600">Kampus Esa Unggul</text>'
             f'<text x="305" y="222" font-size="10.5" fill="#3b5aa8" text-anchor="middle">Gedung A–E · Kebon Jeruk</text>')
    for d in ("M0 155 H760", "M0 285 H760", "M200 0 V420", "M435 0 V420", "M605 0 V420", "M0 410 L760 20"):
        o.append(f'<path d="{d}" stroke="#fff" stroke-width="12" fill="none"/>')
    o.append('<path d="M0 285 H760" stroke="#f6d38a" stroke-width="6" fill="none"/>'
             '<text x="660" y="279" font-size="10" fill="#8a6d2e">Jl. Arjuna Utara</text>')
    o.append(extra)
    for x, y, col, lab in pins:
        o.append(f'<g><path d="M{x} {y} c-12 -16 -14 -22 -14 -28 a14 14 0 1 1 28 0 c0 6 -2 12 -14 28z" fill="{col}" stroke="#fff" stroke-width="2"/>'
                 f'<circle cx="{x}" cy="{y-28}" r="5" fill="#fff"/>'
                 f'<rect x="{x+16}" y="{y-44}" width="{len(lab)*6.6+16}" height="22" rx="6" fill="#fff" stroke="#e5e7eb"/>'
                 f'<text x="{x+24}" y="{y-29}" font-size="11" font-weight="600" fill="#111827">{lab}</text></g>')
    o.append('<g transform="translate(720,40)"><rect x="-14" y="-14" width="28" height="56" rx="6" fill="#fff" stroke="#e5e7eb"/>'
             '<text x="0" y="5" text-anchor="middle" font-size="16">+</text><text x="0" y="33" text-anchor="middle" font-size="16">−</text></g>'
             f'<text x="{w-8}" y="{h-8}" font-size="9" fill="#6b7280" text-anchor="end">Leaflet | © OpenStreetMap contributors</text></svg>')
    return "".join(o)
