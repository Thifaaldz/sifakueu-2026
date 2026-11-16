"""Ekstraksi RPS Kurikulum 2026 Prodi Sistem Informasi ke JSON seeder.

Sumber: folder hasil unduhan Drive "docs/seeder RPS 2026/<unduhan>/<KODE - Nama MK>/" yang berisi
satu RPS_*.pdf, folder PDF/ dan WORD/ (modul per pertemuan, soal UTS/UAS, kuis).

Pemakaian (butuh pdfplumber dan pdftotext/poppler):
    python3 scripts/rps/parse_rps_2026.py "docs/seeder RPS 2026/drive-download-..." \
        src/database/seeders/data/kurikulum_si_2026.json

Format RPS tidak seragam: sebagian besar memakai tabel mingguan (kolom dideteksi dari celah
horizontal posisi kata), sebagian lagi memakai uraian berlabel per "Minggu N". Hasil ekstraksi
otomatis dikoreksi lewat OVERRIDES di bawah bila dokumen sumber tidak terbaca sempurna.
"""

import difflib
import json
import logging
import re
import subprocess
import sys
from pathlib import Path

import pdfplumber

logging.getLogger("pdfminer").setLevel(logging.ERROR)

# --------------------------------------------------------------------------------------------
# Utilitas teks
# --------------------------------------------------------------------------------------------

def clean(text):
    if text is None:
        return None
    text = text.replace("­", "").replace("​", "")
    text = re.sub(r"(\w)- (\w)", lambda m: m.group(1) + "-" + m.group(2) if m.group(2)[0].isupper() else m.group(1) + m.group(2), text)
    text = re.sub(r"\s+", " ", text).strip()
    return text or None


def join_lines(lines):
    """Gabungkan potongan baris sel; pemenggalan kata 'xxx-' di akhir baris disambung."""
    out = ""
    for part in lines:
        part = part.strip()
        if not part:
            continue
        if out.endswith("-") and not out.endswith(" -") and part[:1].islower():
            out = out[:-1] + part
        elif out.endswith("-") and not out.endswith(" -"):
            out = out + part
        else:
            out = (out + " " + part) if out else part
    return clean(out)


# --------------------------------------------------------------------------------------------
# Tabel rencana mingguan (deteksi kolom berbasis posisi kata)
# --------------------------------------------------------------------------------------------

WEEK_HEAD = re.compile(r"^(Mg|Mgg|Mgu|Minggu|Pert\.?|Pertemuan)$", re.I)
SECTION_END = re.compile(
    r"^((\d{1,2}|[A-K])\.\s+[A-Z]|Bobot Penilaian\b|Rencana Evaluasi|RENCANA EVALUASI|Catatan\b|Keterangan\b|Rubrik\b|Detail Soal)"
)


def group_lines(words, tol=2.5):
    rows = []
    for w in sorted(words, key=lambda w: (w["top"], w["x0"])):
        if rows and abs(rows[-1][0]["top"] - w["top"]) <= tol:
            rows[-1].append(w)
        else:
            rows.append([w])
    return [sorted(r, key=lambda w: w["x0"]) for r in rows]


def find_gutters(words, min_gap=5):
    if not words:
        return []
    x_min = int(min(w["x0"] for w in words))
    x_max = int(max(w["x1"] for w in words)) + 1
    cov = [0] * (x_max + 2)
    for w in words:
        for x in range(int(w["x0"]), int(w["x1"]) + 1):
            cov[x] = 1
    cols, start, x = [], x_min, x_min
    while x <= x_max:
        if not cov[x]:
            gap = 0
            while x + gap <= x_max and not cov[x + gap]:
                gap += 1
            if gap >= min_gap and x > start:
                cols.append((start, x))
                start = x + gap
            x += max(gap, 1)
        else:
            x += 1
    cols.append((start, x_max))
    return cols


def col_index(cols, word):
    mid = (word["x0"] + min(word["x1"], word["x0"] + 12)) / 2
    for i, (a, b) in enumerate(cols):
        if a - 3 <= mid <= b + 3:
            return i
    return min(range(len(cols)), key=lambda i: abs(cols[i][0] - word["x0"]))


WEEK_TOKEN = re.compile(r"^(\d{1,2})([–\-](\d{1,2}))?$")


def weekly_table(pdf_path):
    """Kembalikan (labels, rows) dengan rows = list dict kolom->teks, atau None bila tidak ada tabel."""
    pages = []
    with pdfplumber.open(pdf_path) as pdf:
        active = False
        for page in pdf.pages:
            words = page.extract_words(x_tolerance=1.5)
            lines = group_lines(words)
            start = None
            for i, ln in enumerate(lines):
                text = " ".join(w["text"] for w in ln)
                if WEEK_HEAD.match(ln[0]["text"]) and re.search(r"Bobot|Penilaian|Indikator", text) and len(ln) >= 4:
                    start = i
                    break
            if start is None and not active:
                continue
            active = True
            body = lines[start:] if start is not None else lines
            # Potong di heading bagian berikutnya.
            cut = len(body)
            for i, ln in enumerate(body):
                text = " ".join(w["text"] for w in ln)
                if i > 0 and SECTION_END.match(text) and not WEEK_TOKEN.match(ln[0]["text"]):
                    cut = i
                    break
            pages.append((start is not None, body[:cut]))
            if cut < len(body):
                break

    if not pages:
        return None

    labels, rows, cols = None, [], None
    for has_header, lines in pages:
        words = [w for ln in lines for w in ln]
        page_cols = find_gutters(words)
        if cols is None or len(page_cols) == len(cols):
            cols = page_cols
        header_lines, body_lines = [], lines
        if has_header:
            # Header berakhir di celah vertikal pertama; baris sesudahnya bisa jadi lanjutan
            # baris minggu dari halaman sebelumnya.
            end = len(lines)
            for i in range(1, len(lines)):
                gap = lines[i][0]["top"] - max(w["bottom"] for w in lines[i - 1])
                if gap > 10 or WEEK_TOKEN.match(lines[i][0]["text"]) and col_index(cols, lines[i][0]) == 0:
                    end = i
                    break
            header_lines, body_lines = lines[:end], lines[end:]
            if labels is None:
                parts = [[] for _ in cols]
                for ln in header_lines:
                    for w in ln:
                        parts[col_index(cols, w)].append(w["text"])
                labels = [" ".join(p) for p in parts]
        for ln in body_lines:
            first = ln[0]
            if col_index(cols, first) == 0 and not (rows and not WEEK_TOKEN.match(first["text"]) and first["top"] < 120):
                if not WEEK_TOKEN.match(first["text"]):
                    # Teks di kolom minggu yang bukan nomor minggu = tabel sudah selesai.
                    return labels, [[join_lines(c) for c in r] for r in rows]
                rows.append([[] for _ in cols])
            if not rows:
                continue
            per_col = [[] for _ in cols]
            for w in ln:
                per_col[col_index(cols, w)].append(w["text"])
            for i, p in enumerate(per_col):
                if p:
                    rows[-1][i].append(" ".join(p))

    return labels, [[join_lines(c) for c in r] for r in rows]


# --------------------------------------------------------------------------------------------
# Uraian berlabel per "Minggu N"
# --------------------------------------------------------------------------------------------

PROSE_LABELS = [
    ("sub", r"Sub-CPMK"),
    ("indikator", r"Indikator"),
    ("kriteria", r"Kriteria\s*&\s*Bentuk\s*Penilaian"),
    ("bentuk", r"Bentuk\s*Pembelajaran"),
    ("metode", r"Metode\s*Pembelajaran"),
    ("tugas", r"Rencana\s*Tugas\s*Mahasiswa"),
    ("materi", r"Materi\s*Pembelajaran(\s*\[Pustaka\])?"),
    ("bobot", r"Bobot\s*Penilaian(\s*\(%\))?"),
]


def prose_weeks(raw):
    raw = raw.replace("\f", "\n")
    blocks = re.split(r"\n(?:Minggu|Pertemuan) (\d{1,2})(?:\s*[–\-]\s*(\d{1,2}))?(?:\s+[—–-][^\n]*)?[ \t]*\n", "\n" + raw)
    if len(blocks) < 10:
        return None
    pattern = re.compile("(" + "|".join(rf"(?<![\w-]){p}\s*:" for _, p in PROSE_LABELS) + ")")
    weeks = []
    for i in range(1, len(blocks) - 2, 3):
        week, week_to, body = int(blocks[i]), blocks[i + 1], blocks[i + 2]
        if weeks and week <= weeks[-1][0]:
            break
        body = re.split(r"\n(?:[A-K]\.\s+[A-Z]|Rekapitulasi|Catatan:)", body)[0]
        body = " ".join(body.split())
        fields, current = {}, None
        for part in pattern.split(body):
            if part is None:
                continue
            key = next((k for k, p in PROSE_LABELS if re.fullmatch(rf"{p}\s*:", part.strip())), None)
            if key:
                current = key
                continue
            if current and part.strip() and not re.fullmatch(r"\s*\[Pustaka\]\s*", part):
                fields[current] = clean(fields.get(current, "") + " " + part)
        weeks.append((week, int(week_to) if week_to else week, fields))
    return weeks


# --------------------------------------------------------------------------------------------
# Bagian depan RPS (CPL, CPMK, Sub-CPMK, deskripsi, pustaka, dsb.)
# --------------------------------------------------------------------------------------------

def pdftotext(path, layout=True):
    args = ["pdftotext"] + (["-layout"] if layout else []) + [str(path), "-"]
    return subprocess.run(args, check=True, capture_output=True, text=True).stdout

CODE_START = re.compile(r"^(Sub-?\s?CPMK[\s\-]?\d{1,2}(?:\.\d{1,2})?|Sub-?CPMK|Sub-|CPMK[\s\-]?\d{1,2}|CPL[\s\-]?\d{1,2})(?=\s|:|$)")


def norm_cpl(code):
    m = re.search(r"(\d{1,2})", code)
    return f"CPL{int(m.group(1)):02d}"


def norm_cpmk(code):
    m = re.search(r"CPMK[\s\-]?(\d{1,2})", code)
    return f"CPMK{m.group(1)}"


def norm_sub(code):
    m = re.search(r"CPMK[\s\-]?(\d{1,2}(?:\.\d{1,2})?)", code.replace(" ", ""))
    return f"Sub-CPMK{m.group(1)}" if m else None


def code_rows(layout):
    """Baris tabel 'Kode | Deskripsi' pada teks layout (sel kode boleh terpecah beberapa baris)."""
    rows, current = [], None
    for line in layout.replace("\f", "\n").split("\n"):
        stripped = line.strip()
        indent = len(line) - len(line.lstrip())
        incomplete = current is not None and re.fullmatch(r"Sub-?\s?(CPMK)?", current["code"])
        m = CODE_START.match(stripped) if indent <= 3 and not incomplete else None
        if m:
            rest = stripped[m.end():]
            desc_col = indent + m.end() + (len(rest) - len(rest.lstrip()))
            current = {"code": m.group(1), "lines": [stripped[m.end():].strip(" :")], "col": desc_col}
            rows.append(current)
            continue
        if not stripped:
            if current and current["lines"][-1] != "":
                current["lines"].append("")
            continue
        if current is None:
            continue
        if current["lines"][-1] == "" and len(current["lines"]) > 1:
            current = None
            continue
        left, right = line[: current["col"]].strip(), line[current["col"]:].strip()
        if left and not re.fullmatch(r"(CPMK[\s\-]?)?\d{1,2}(\.\d{1,2})?|CPMK\d*|CPL", left):
            current = None
            continue
        if left:
            current["code"] += left if current["code"].endswith("-") else " " + left
        current["lines"].append(right)
    out = []
    for r in rows:
        desc = join_lines([l for l in r["lines"] if l])
        if desc and len(desc) > 15 and re.search(r"[a-z]{4}", desc):
            out.append((re.sub(r"\s+", " ", r["code"]).strip(), desc))
    return out


HEADINGS = [
    "Identitas", "Otoritas", "Capaian Pembelajaran", "CPL", "Kemampuan Akhir", "Sub-CPMK", "Korelasi",
    "Deskripsi", "Bahan Kajian", "Materi Pembelajaran", "Pustaka", "Daftar Pustaka", "Referensi", "Media",
    "Dosen", "Mata Kuliah Prasyarat", "Prasyarat", "Penilaian", "Rencana", "RENCANA", "Evaluasi", "Rubrik",
    "Detail", "Lampiran", "Pengesahan", "Komponen", "KOMPONEN", "Bobot", "Metode", "Sistem Penilaian",
    "Tata Tertib", "Peta", "Matriks", "Ringkasan", "RINGKASAN", "Pemetaan", "Indikator", "Kontrak",
]
HEADING_RE = re.compile(
    r"^(?:(?:\d{1,2}|[A-K])(?:\.\d)?\.?\s+)?(?:" + "|".join(re.escape(h) for h in HEADINGS) + r")\b[^.]{0,90}$",
    re.I,
)


def is_heading(line):
    s = line.strip()
    return bool(s) and len(line) - len(line.lstrip()) <= 1 and bool(HEADING_RE.match(s)) and not re.match(r"^\d{1,2}\.\s+[a-z]", s)


def section(layout, title_re, stop_re=None):
    """Teks di bawah heading yang cocok title_re sampai heading berikutnya."""
    lines = layout.replace("\f", "\n").split("\n")
    for i, line in enumerate(lines):
        s = line.strip()
        if is_heading(line) and re.search(title_re, s, re.I):
            body = []
            inline = re.sub(r"^(?:(?:\d{1,2}|[A-K])(?:\.\d)?\.?\s+)?", "", s)
            inline = re.sub(title_re, "", inline, count=1, flags=re.I).strip(" :–-")
            for nxt in lines[i + 1:]:
                if is_heading(nxt) or (stop_re and re.search(stop_re, nxt.strip())):
                    break
                body.append(nxt)
            return inline, body
    return None, []


def paragraphs(body):
    paras, cur = [], []
    for line in body + [""]:
        if line.strip():
            cur.append(line)
        elif cur:
            paras.append(cur)
            cur = []
    return paras


def prose(body):
    keep = []
    for para in paragraphs(body):
        text = join_lines(para)
        if text and not re.match(r"^(\[Rekomendasi\]|Catatan|\(tanda|Karena hanya)", text):
            keep.append(text)
    return clean(" ".join(keep))


ITEM_RE = re.compile(r"^\s*(?:\d{1,2}[.)]|\[\w{1,4}\]|[UP]\d{1,2}[.)]?|[•\-–])\s+")


def items(body):
    out = []
    for line in body:
        if not line.strip():
            continue
        if ITEM_RE.match(line):
            out.append([ITEM_RE.sub("", line, count=1)])
        elif out:
            out[-1].append(line)
    return [t for t in (join_lines(i) for i in out) if t and not t.startswith("[Rekomendasi]")]


CODE_WORD = re.compile(r"^(Sub-?CPMK[\s\-]?\d{1,2}(\.\d{1,2})?:?|Sub-(CPMK)?|SubCPMK|CPMK[\s\-]?\d{1,2}:?|CPL[\s\-]?\d{1,2}:?)$")
CODE_TAIL = re.compile(r"^(CPMK)?[\-]?\d{1,2}(\.\d{1,2})?:?$|^CPMK$")


def code_tables(pdf_path, stop_page_text=None):
    """Baris tabel ber-kode (CPL/CPMK/Sub-CPMK) beserta kolom tambahan, dibaca dari posisi kata.

    Kembalikan list dict {code, desc, extras}. Kolom deskripsi = kolom dengan teks terbanyak.
    """
    results = []
    with pdfplumber.open(pdf_path) as pdf:
        for page in pdf.pages:
            words = page.extract_words(x_tolerance=1.5)
            lines = group_lines(words)
            text_lines = [" ".join(w["text"] for w in ln) for ln in lines]
            # Berhenti sebelum rencana mingguan: kode di sana bukan definisi.
            stop = len(lines)
            for i, (ln, t) in enumerate(zip(lines, text_lines)):
                if (WEEK_HEAD.match(ln[0]["text"]) and re.search(r"Bobot|Indikator", t) and len(ln) >= 4) or re.match(
                    r"^(Minggu|Pertemuan) 1$", t
                ):
                    stop = i
                    break
            margin = min((ln[0]["x0"] for ln in lines), default=0)
            runs, run, row, prev = [], [], None, None
            for ln in lines[:stop]:
                first = ln[0]
                gap = first["top"] - prev["bottom"] if prev else 0
                prev = max(ln, key=lambda w: w["bottom"])
                at_left = first["x0"] <= margin + 40
                is_code = at_left and CODE_WORD.match(first["text"]) and not (len(ln) > 1 and ln[1]["text"].startswith("("))
                split_code = (
                    row is not None
                    and len(row["lines"]) == 1
                    and re.fullmatch(r"Sub-?(CPMK)?", row["lines"][0][0]["text"])
                    and CODE_TAIL.match(first["text"])
                )
                if is_code and not split_code:
                    row = {"code_x": first["x0"], "lines": [ln]}
                    if run and abs(run[-1]["code_x"] - first["x0"]) > 3:
                        runs.append(run)
                        run = []
                    run.append(row)
                elif row is not None:
                    if gap > 12 and not split_code:
                        # Celah vertikal = baris tabel selesai; teks sesudahnya (catatan) diabaikan.
                        row = None
                        if first["x0"] <= run[-1]["code_x"] + 10:
                            runs.append(run)
                            run = []
                        continue
                    breaks = first["x0"] <= row["code_x"] + 2 and not CODE_TAIL.match(first["text"])
                    if breaks:
                        runs.append(run)
                        run, row = [], None
                    else:
                        row["lines"].append(ln)
            if run:
                runs.append(run)
            runs = [r for r in runs if r]

            for run in runs:
                code_right = 0
                for r in run:
                    for ln in r["lines"][:2]:
                        if CODE_WORD.match(ln[0]["text"]) or CODE_TAIL.match(ln[0]["text"]):
                            code_right = max(code_right, ln[0]["x1"])
                words_run = [w for r in run for ln in r["lines"] for w in ln if w["x0"] > code_right]
                cols = find_gutters(words_run, min_gap=7)
                for r in run:
                    code_parts, cells = [], [[] for _ in cols]
                    for ln in r["lines"]:
                        per = [[] for _ in cols]
                        for w in ln:
                            if w["x0"] <= code_right:
                                code_parts.append(w["text"])
                            elif cols:
                                per[col_index(cols, w)].append(w["text"])
                        for i, p in enumerate(per):
                            if p:
                                cells[i].append(" ".join(p))
                    rest = [join_lines(c) or "" for c in cells] or [""]
                    code = "".join(code_parts) if code_parts and code_parts[0].endswith("-") else " ".join(code_parts)
                    m = re.match(r"^(Sub-?\s?CPMK[\s\-]?\d{1,2}(?:\.\d{1,2})?|CPMK[\s\-]?\d{1,2}|CPL[\s\-]?\d{1,2})\s*:?\s*(.*)$", code)
                    if not m:
                        continue
                    code, spill = m.group(1), m.group(2)
                    di = max(range(len(rest)), key=lambda i: len(rest[i]))
                    desc = rest[di]
                    if spill and (di == 0 or not desc):
                        desc = clean(spill + " " + desc)
                    extras = [c for i, c in enumerate(rest) if i != di and c]
                    if desc and len(desc) > 15 and re.search(r"[a-z]{4}", desc):
                        results.append({"code": code, "desc": desc, "extras": extras})
    return results


# --------------------------------------------------------------------------------------------
# Perakitan data per mata kuliah
# --------------------------------------------------------------------------------------------

NOISE = [r"\bCPMK\s?\d", r"\bIK\d", r"√", r"\bCPL\d{2}\b", r"\s\d{1,2}(?:[–\-]\d{1,2})?\s", r"^[a-z]", r"\bKode\b", r"Bobot"]
BLOOM_TAIL = re.compile(r"\s*\((?:Bloom:\s*)?[CAP]\d(?:\s*[/,–-]\s*[CAP]?\d)*\)\.?$")


def score(desc):
    return sum(len(re.findall(p, desc)) for p in NOISE) * 100 - min(len(desc), 400) / 100


def strip_bloom(desc):
    desc = BLOOM_TAIL.sub("", desc or "").strip()
    return desc if desc.endswith(".") or not desc else desc + "."


def pick_codes(pdf_path, layout):
    cands = {}
    for c, d in code_rows(layout):
        cands.setdefault(c, []).append((d, []))
    for r in code_tables(pdf_path):
        cands.setdefault(r["code"], []).append((r["desc"], r["extras"]))
    out = {"cpl": {}, "cpmk": {}, "sub": {}}
    for raw_code, options in cands.items():
        if raw_code.startswith("Sub"):
            key, bucket = norm_sub(raw_code), "sub"
        elif raw_code.startswith("CPMK"):
            key, bucket = norm_cpmk(raw_code), "cpmk"
        else:
            key, bucket = norm_cpl(raw_code), "cpl"
        if not key:
            continue
        options = options + [o for o in out[bucket].get(key, {}).get("_options", [])]
        best = min(options, key=lambda o: score(o[0]))
        out[bucket][key] = {"desc": best[0], "extras": best[1], "_options": options}
    return out


def roman(value):
    value = value.upper()
    numerals = {"I": 1, "V": 5, "X": 10}
    total = 0
    for i, ch in enumerate(value):
        n = numerals[ch]
        total += -n if i + 1 < len(value) and numerals[value[i + 1]] > n else n
    return total


SUB_REF = re.compile(r"Sub-?\s?CPMK[\s\-:]*(\d{1,2}(?:\.\d{1,2})?)")


def label_key(label, index):
    if index == 0:
        return "week"
    l = label.lower()
    if "kemampuan" in l or l.startswith("sub"):
        return "sub"
    if "indikator" in l:
        return "indikator"
    if "kriteria" in l:
        return "kriteria"
    if "daring" in l:
        return "daring"
    if "luring" in l:
        return "luring"
    if "bentuk" in l and "metode" in l:
        return "metode"
    if "bentuk" in l:
        return "bentuk"
    if "metode" in l:
        return "metode"
    if "materi" in l:
        return "materi"
    if "tugas" in l or "mahasiswa" in l:
        return "tugas"
    if "bob" in l:
        return "bobot"
    return "lain"


def weekly_rows(pdf_path, raw):
    pw = prose_weeks(raw)
    if pw and len(pw) >= 14:
        return [(w, f) for w, _, f in pw]
    table = weekly_table(pdf_path)
    if not table:
        return []
    labels, rows = table
    keys = [label_key(l, i) for i, l in enumerate(labels)]
    out = {}
    for r in rows:
        fields = {}
        for k, v in zip(keys, r):
            if v and k != "week":
                fields[k] = clean((fields.get(k, "") + " " + v))
        week = int(WEEK_TOKEN.match(r[0].split()[0]).group(1))
        # Baris ganda akibat pindah halaman: simpan yang isinya paling lengkap.
        if week not in out or len(" ".join(fields.values())) > len(" ".join(out[week].values())):
            out[week] = fields
    return sorted(out.items())


def number(text):
    m = re.search(r"\d+(?:[.,]\d+)?", text or "")
    return float(m.group(0).replace(",", ".")) if m else 0.0


def bentuk_penilaian(kriteria):
    if not kriteria:
        return None
    m = re.search(r"(?:Teknik|Bentuk)\s*:\s*(.+)$", kriteria)
    return clean(m.group(1) if m else kriteria)


def refs(text):
    found = re.findall(r"\[([^\[\]]{1,80})\]", text or "")
    found = [f for f in found if f.strip().lower() not in ("pustaka", "rekomendasi") and not re.match(r"^(PB|PT|TM|BM|KM)\b", f)]
    return "; ".join(dict.fromkeys(found)) or None


def pokok(materi, sub_text):
    text = materi or sub_text or ""
    text = re.sub(r"\[[^\]]*\]", "", text)
    text = re.sub(r"^Pokok\s*\d+\s*:\s*", "", text.strip())
    text = clean(text) or "-"
    return text if len(text) <= 250 else text[:247].rsplit(" ", 1)[0] + "..."


def classify(week, fields):
    # Metode pembelajaran tidak dipakai: kolom itu sering mendaftar "Tugas, Kuis" sebagai aktivitas belajar.
    blob = " ".join(fields.get(k) or "" for k in ("sub", "kriteria", "tugas"))
    if re.search(r"\bUTS\b|Tengah Semester", blob) and week in (7, 8, 9):
        return "UTS"
    if re.search(r"\bUAS\b|Akhir Semester", blob) and week >= 15:
        return "UAS"
    for label, pattern in [("Kuis", r"\bKuis\b|\bQuiz\b"), ("Proyek", r"\bProyek\b|\bProject\b|Capstone"), ("Tugas", r"\bTugas\b"),
                           ("Praktikum", r"Praktikum|Unjuk kerja"), ("Presentasi", r"Presentasi")]:
        if re.search(pattern, fields.get("kriteria") or "") or re.search(pattern, blob):
            return label
    return "Penilaian lain"


def normalise_week(week, fields):
    sub_text = fields.get("sub") or ""
    bare = re.fullmatch(r"(\d{1,2}(?:\.\d{1,2})?)(?:\s*,\s*\d{1,2}(?:\.\d{1,2})?)*\.?", sub_text.strip())
    if bare:
        sub_text = f"Sub-CPMK{bare.group(1)}"
    ref = SUB_REF.search(sub_text)
    kind = classify(week, fields)
    # Seluruh RPS sumber memakai pola 16 minggu: minggu 8 UTS, minggu 16 UAS.
    is_exam = week in (8, 16)
    if is_exam:
        kind = "UTS" if week == 8 else "UAS"
    kemampuan = clean(re.sub(r"^\s*Sub-?\s?CPMK[\s\-:]*\d{1,2}(?:\.\d{1,2})?(?:\s*[,–-]\s*\d{1,2}(?:\.\d{1,2})?)*\s*[:—–-]?\s*", "", sub_text)) if sub_text else None
    if kemampuan:
        kemampuan = clean(re.sub(r"\(\s*Sub-?\s?CPMK[\s\-]?\d{1,2}(?:\.\d{1,2})?\s*\)", "", kemampuan))
        kemampuan = clean(re.sub(r"\(CPMK\d+\)\s*$", "", kemampuan))
    if kemampuan and re.fullmatch(r"[\d.,\s–\-&dan]+", kemampuan):
        kemampuan = None
    luring = fields.get("luring")
    if not luring and (fields.get("bentuk") or fields.get("metode")):
        luring = clean(" ".join(filter(None, [fields.get("bentuk"), fields.get("metode")])))
    return {
        "minggu_ke": week,
        "is_ujian": is_exam,
        "sub_cpmk": None if is_exam else (f"Sub-CPMK{ref.group(1)}" if ref else None),
        "tujuan_khusus": strip_bloom(kemampuan) if kemampuan and len(kemampuan) > 3 else None,
        "pokok_bahasan": "Ujian Tengah Semester (UTS)" if week == 8 else (
            "Ujian Akhir Semester (UAS)" if is_exam else pokok(fields.get("materi"), kemampuan)),
        "materi": fields.get("materi"),
        "indikator": fields.get("indikator"),
        "kriteria_penilaian": fields.get("kriteria"),
        "bentuk_penilaian": bentuk_penilaian(fields.get("kriteria")),
        "metode_pembelajaran": fields.get("metode") or fields.get("bentuk"),
        "pembelajaran_luring": luring,
        "pembelajaran_daring": fields.get("daring"),
        "pengalaman_belajar": fields.get("tugas"),
        "referensi": refs(fields.get("materi")),
        "bobot": number(fields.get("bobot")) if fields.get("bobot") and not re.fullmatch(r"[–\-—]", fields["bobot"].strip()) else 0.0,
        "_kind": kind,
        "_cpmk_hint": (re.findall(r"\(CPMK(\d+)\)", sub_text) or [None])[0],
    }


NAMES = {
    "CBI501": "Business Intelligence",
    "CBI502": "Manajemen Data Enterprise",
    "CBI601": "Rekayasa Data dan Otomatisasi Pipeline",
    "CBI603": "Analitik Keputusan dan Pemodelan Preskriptif",
    "CEG501": "Otomatisasi Proses Bisnis dan Robotika Proses",
    "CEG601": "Manajemen Layanan Teknologi Informasi",
    "CEG602": "Pengantar Perencanaan Strategi Informasi",
    "CEG701": "Arsitektur Enterprise Berbasis Cloud",
    "CEG702": "Manajemen Perubahan Digital dan Transformasi",
    "CIS201": "Pemodelan Proses Bisnis",
    "CIS202": "Rekayasa Kebutuhan Bisnis dan Sistem",
    "CIS301": "Sistem Informasi Enterprise",
    "CIS302": "Manajemen Sumber Daya Informasi",
    "CIS401": "Transformasi Digital",
    "CIS402": "Manajemen Proyek Sistem Informasi",
    "CIS403": "Arsitektur Enterprise",
    "CIS404": "Analisis dan Perancangan Sistem Informasi",
    "CIS501": "E-Bisnis",
    "CIS502": "Visualisasi Data dan Analitik Informasi",
    "CIS503": "Evaluasi Sistem Informasi",
    "CIS601": "Isu Sosial, Etika AI, dan Keprofesian Sistem Informasi",
    "CIS602": "Tata Kelola dan Manajemen Risiko Teknologi Informasi",
    "CIS603": "Integrasi dan Kustomisasi ERP",
    "CIS604": "Keamanan Siber dan Infrastruktur",
    "CIS701": "Capstone Project ERP",
    "CUX501": "Desain Sistem Interaktif",
    "CUX701": "Arsitektur Informasi dan Strategi Konten",
}

# Koreksi untuk sel yang terpotong pergantian halaman di PDF sumber.
OVERRIDES = {
    "CIS403": {
        "sub": {
            "Sub-CPMK15.8": "Mahasiswa mampu merancang Data Architecture (Fase C) meliputi model data konseptual organisasi.",
        },
    },
}


def module_files(course_dir):
    files = []
    for sub in ("PDF", "WORD"):
        for f in sorted((course_dir / sub).glob("*")):
            if f.suffix.lower() not in (".pdf", ".docx"):
                continue
            name = f.stem
            if re.search(r"\bUTS\b|_UTS_|^UTS|Soal_UTS", name, re.I):
                week = 8
            elif re.search(r"\bUAS\b|_UAS_|^UAS|Soal_UAS", name, re.I):
                week = 16
            elif m := re.search(r"Kuis_?Minggu_?(\d{1,2})", name, re.I):
                week = int(m.group(1))
            elif m := re.search(r"Pertemuan_(\d{1,2})", name):
                week = int(m.group(1))
            elif m := re.search(r"Modul_(\d{1,2})_", name):
                week = int(m.group(1))
            elif re.search(r"Kuis", name, re.I):
                week = None  # ditentukan dari minggu kuis di RPS
            else:
                raise ValueError(f"Minggu modul tidak dikenali: {f}")
            if re.search(r"Kunci_?Jawaban", name, re.I):
                kind = "kunci_jawaban"
            elif re.search(r"UTS|UAS", name) and not name.startswith("Modul"):
                kind = "soal_ujian"
            elif re.search(r"Kuis", name, re.I):
                kind = "kuis"
            else:
                kind = "modul"
            files.append({"week": week, "kind": kind, "path": f"{course_dir.name}/{sub}/{f.name}", "format": f.suffix.lower()[1:]})
    return files


def module_title(path, code):
    stem = Path(path).stem
    stem = re.sub(r"\.(docx|md)$", "", stem)
    stem = re.sub(r"\s*\(\d\)$", "", stem)
    stem = re.sub(rf"_?{code}_?", "_", stem)
    stem = re.sub(r"^_?(Modul_)?(Pertemuan_)?\d{1,2}_?(Pertemuan_\d{1,2})?_?", "", stem)
    stem = re.sub(r"^(UTS|UAS)_", "", stem) if not stem.startswith(("UTS_Soal", "UAS_Soal")) else stem
    text = stem.replace("_", " ").strip(" -")
    return (text[:1].upper() + text[1:]) if text else None


def parse_course(course_dir):
    code = course_dir.name.split()[0]
    pdf = next(course_dir.glob("RPS*.pdf"))
    layout, raw = pdftotext(pdf), pdftotext(pdf, layout=False)

    codes = pick_codes(pdf, layout)
    weeks = [normalise_week(w, f) for w, f in weekly_rows(pdf, raw)]

    # Identitas
    sks_match = re.search(r"Total\s*(\d)\s*sks", raw, re.I) or re.search(r"\b(\d)\s*\(?SKS\b", raw[:4000])
    prasyarat_text = None
    m = re.search(r"Prasyarat\s*\n?(.{0,260})", raw, re.S)
    if m:
        prasyarat_text = clean(re.split(r"\n\s*\n|Dosen Pengampu|Rumpun|Media Pembelajaran|Peminatan|\d{1,2}\.\s+[A-Z]", m.group(1))[0])
    prasyarat = sorted(set(re.findall(r"\b([A-Z]{3}\d{3})\b", prasyarat_text or "")) - {code})
    if not prasyarat:
        prasyarat_text = None

    _, body = section(layout, r"Deskripsi(\s+Singkat)?(\s+Mata\s+Kuliah|\s+MK)?\s*$")
    deskripsi = prose(body)

    _, body = section(layout, r"Bahan\s+Kajian")
    bahan = items(body)

    _, body = section(layout, r"Pustaka\s+Utama", stop_re=r"^Pustaka\s+Pendukung")
    utama = items(body)
    _, body = section(layout, r"Pustaka\s+Pendukung")
    pendukung = items(body)
    if not utama:
        _, body = section(layout, r"(Daftar\s+Pustaka|Referensi|Pustaka)\s*$")
        utama = items(body)

    inline, body = section(layout, r"Media\s+Pembelajaran")
    media = clean(re.sub(r"\[Rekomendasi\]", "", " ".join(filter(None, [inline, prose(body[:12])])))) if (inline or body) else None
    if media and len(media) > 600:
        media = media[:597].rsplit(" ", 1)[0] + "..."

    # CPL
    cpl = {}
    for key, item in codes["cpl"].items():
        desc, extras = item["desc"], item["extras"]
        name_hint = next((e for e in extras if not re.search(r"^(Prodi|Universitas|Fakultas|CPL|Utama)", e) and len(e) < 60), None)
        split = re.match(r"^(.{3,60}?)\s+(Mampu\b.*)$", desc)
        if split and not split.group(1).startswith("("):
            name_hint = name_hint or split.group(1)
            desc = split.group(2)
        desc = re.sub(r"^\(?Prodi\)?\s*", "", desc)
        cpl[key] = {"description": strip_bloom(desc), "name": name_hint}

    # CPMK
    cpmk = {}
    for key, item in codes["cpmk"].items():
        desc = item["desc"]
        if desc[:1].islower():
            continue  # potongan baris tabel Sub-CPMK, bukan definisi CPMK
        linked = re.findall(r"\bCPL[\s\-]?(\d{1,2})\b", " ".join(item["extras"]) + " " + desc[:20])
        desc = re.sub(r"^(CPL[\s\-]?\d{1,2}[\s,]*)+(—\s*)?", "", desc)
        cpmk[key] = {"description": strip_bloom(desc), "cpl": [f"CPL{int(x):02d}" for x in linked] or None}

    # Sub-CPMK definisi + dari baris mingguan
    subs = {}
    for key, item in codes["sub"].items():
        desc = strip_bloom(re.sub(r"\s+(IK\d{2}\.\d)\b", "", item["desc"]))
        hint = re.findall(r"CPMK[\s\-]?(\d{1,2})", " ".join(item["extras"]))
        subs[key] = {"description": desc, "cpmk_hint": hint[0] if hint else None}
    generated = 0
    for w in weeks:
        if w["is_ujian"]:
            continue
        if w["sub_cpmk"] and w["sub_cpmk"] not in subs:
            subs[w["sub_cpmk"]] = {"description": w["tujuan_khusus"], "cpmk_hint": w["_cpmk_hint"]}
        elif not w["sub_cpmk"] and w["tujuan_khusus"]:
            ratio = lambda k: difflib.SequenceMatcher(None, subs[k]["description"].lower(), w["tujuan_khusus"].lower()).ratio()
            same = max(subs, key=ratio, default=None)
            if same and ratio(same) < 0.6:
                same = None
            if not same:
                generated += 1
                while f"Sub-CPMK{generated}" in subs:
                    generated += 1
                same = f"Sub-CPMK{generated}"
                subs[same] = {"description": w["tujuan_khusus"], "cpmk_hint": w["_cpmk_hint"]}
            w["sub_cpmk"] = same

    for key, desc in OVERRIDES.get(code, {}).get("sub", {}).items():
        subs.setdefault(key, {"cpmk_hint": None})["description"] = desc

    used = {w["sub_cpmk"] for w in weeks}
    for key in [k for k, v in subs.items() if k not in used and re.search(r"evaluasi (tengah|akhir) semester|ujian|^(UTS|UAS)\b", v["description"] or "", re.I)]:
        del subs[key]

    files = module_files(course_dir)
    quiz_week = next((w["minggu_ke"] for w in weeks if w["_kind"] == "Kuis"), None)
    for f in files:
        if f["week"] is None:
            f["week"] = quiz_week

    return {
        "code": code,
        "dir": course_dir.name,
        "name": NAMES[code],
        "sks": int(sks_match.group(1)) if sks_match else 3,
        "semester": int(code[3]),
        "type": "wajib",
        "prasyarat": prasyarat,
        "prasyarat_text": prasyarat_text,
        "deskripsi": deskripsi,
        "bahan_kajian": bahan,
        "pustaka_utama": utama,
        "pustaka_pendukung": pendukung,
        "media": media,
        "cpl": cpl,
        "cpmk": cpmk,
        "sub": subs,
        "weeks": weeks,
        "files": files,
        "komponen": stated_components(raw, layout),
    }


# CPL prodi Kurikulum 2026 (nama domain, kategori, rumusan) disalin dari tabel CPL di RPS sumber.
# Rumusan dipilih dari versi yang dipakai mayoritas RPS; CPL04 dan CPL06 hanya muncul pada RPS
# CIS302/CIS501 yang masih memakai rumusan CPL lama.
CPL_2026 = {
    "CPL01": ("Nilai, Etika, dan Kewirausahaan (EMASKU)", "SIKAP",
              "Mampu menjunjung tinggi nilai-nilai moral, etika profesional, dan ketuhanan, serta bertanggung jawab dalam lingkungan kerja digital internasional sesuai dengan karakter EMASKU (Etis, Moral, Amanah, Santun, Kritis, dan Unggul)."),
    "CPL02": ("Fondasi Komputasi dan Matematika", "PENGETAHUAN",
              "Mampu merancang algoritma, menerapkan struktur data (linier/non-linier), serta menggunakan fondasi matematika komputasi (aljabar linier, matematika diskrit, dan statistika) untuk menyelesaikan persoalan komputasi secara efisien, terukur, dan optimal."),
    "CPL04": ("Metodologi Pengembangan Sistem", "PENGETAHUAN",
              "Mampu memahami dan menggunakan berbagai metodologi pengembangan sistem beserta alat pemodelan sistem serta menganalisis kebutuhan pengguna dalam membangun sistem informasi yang berkualitas untuk mencapai tujuan organisasi."),
    "CPL05": ("Rekayasa Perangkat Lunak & Antarmuka", "KETERAMPILAN_KHUSUS",
              "Mampu mengembangkan perangkat lunak berbasis objek (OOP), web, dan mobile dengan menerapkan prinsip interaksi manusia-komputer (HCI), metodologi pengembangan terstruktur/agile, serta praktik rekayasa perangkat lunak (analisis, desain, pengujian, dan pemeliharaan) secara profesional."),
    "CPL06": ("Etika Pengelolaan Informasi", "SIKAP",
              "Mampu memahami dan menerapkan kode etik organisasi dalam penggunaan informasi maupun data pada perancangan dan implementasi suatu sistem."),
    "CPL07": ("Proyek & Praktik Profesi", "KETERAMPILAN_UMUM",
              "Mampu mengelola proyek teknologi secara kolaboratif, berkomunikasi secara efektif kepada pemangku kepentingan teknis maupun non-teknis, mengimplementasikan solusi di lingkungan industri nyata melalui magang/proyek lapangan, serta menunjukkan sikap profesional, tanggung jawab, dan kepemimpinan dalam tim multidisiplin."),
    "CPL08": ("Analitik & Intelijen Bisnis", "KETERAMPILAN_KHUSUS",
              "Mampu merancang arsitektur Data Warehouse (Star/Snowflake Schema), mengimplementasikan proses ETL, serta mengonstruksi dashboard visualisasi dan model Business Intelligence (BI) untuk menghasilkan insight yang mendukung keputusan manajerial berbasis bukti."),
    "CPL09": ("Analisis Bisnis & Arsitektur Enterprise", "KETERAMPILAN_KHUSUS",
              "Mampu menggali, mengklarifikasi, dan mendokumentasikan kebutuhan bisnis (BRD/SRS), memodelkan proses bisnis (BPMN 2.0), serta merancang Enterprise Architecture (TOGAF) dan integrasi sistem ERP yang selaras dengan tujuan strategis organisasi."),
    "CPL10": ("Tata Kelola, Keamanan & Manajemen Proyek", "KETERAMPILAN_KHUSUS",
              "Mampu menerapkan tata kelola TI (COBIT/ISO), manajemen risiko (ISO 31000/NIST), keamanan siber enterprise, serta mengelola proyek SI menggunakan kerangka kerja terstandar (PMBOK/Agile/Scrum)."),
    "CPL11": ("Technopreneurship & Solusi Bisnis Digital", "KETERAMPILAN_KHUSUS",
              "Mampu mengidentifikasi peluang pasar digital, menyusun rencana bisnis (BMC), mengimplementasikan Minimum Viable Product (MVP), serta mengevaluasi efektivitas adopsi SI menggunakan model penerimaan teknologi (TAM/DeLone-McLean)."),
}


def stated_components(raw, layout):
    """Komponen penilaian yang dinyatakan eksplisit di RPS: kalimat 'Bobot Penilaian: UTS 20% + ... = 100%'
    atau tabel 'KOMPONEN DAN BOBOT PENILAIAN' dua kolom."""
    lines = layout.split("\n")
    for i, line in enumerate(lines):
        if re.match(r"^\s*(\d{1,2}\.\s*)?KOMPONEN DAN BOBOT PENILAIAN\s*$", line):
            items = []
            for row in lines[i + 1 : i + 30]:
                m = re.match(r"^\s*(.+?)\s{3,}(\d+(?:[.,]\d+)?)\s*%?\s*$", row)
                if m and m.group(1).strip().lower().startswith("total"):
                    break
                if m:
                    items.append({"komponen": clean(m.group(1)), "bobot": float(m.group(2).replace(",", "."))})
            if items and abs(sum(x["bobot"] for x in items) - 100) < 0.01:
                return items
    flat = " ".join(raw.split())
    m = re.search(r"Bobot Penilaian\s*:\s*([^=\[]{5,250}?)=\s*100\s*%", flat) or re.search(
        r"Bobot Penilaian\s*:\s*((?:UTS|UAS)[^\[]{5,250}?)(?:\[|$)", flat
    )
    if not m:
        return None
    text = re.sub(r"\([^)]*\)", "", m.group(1))
    parts = re.findall(r"([A-Z][A-Za-z/ ]{1,30}?)\s+(\d+(?:[.,]\d+)?)\s*%", text)
    items = [{"komponen": clean(n), "bobot": float(v.replace(",", "."))} for n, v in parts]
    return items if items and abs(sum(i["bobot"] for i in items) - 100) < 0.01 else None


def build(courses):
    candidates = {key for c in courses.values() for key in c["cpl"]}
    cpl = [
        {"code": key, "name": name, "category": category, "description": description}
        for key, (name, category, description) in CPL_2026.items()
        if key in candidates
    ]

    mata_kuliah = []
    for code, c in sorted(courses.items()):
        weeks = c["weeks"]
        subs = c["sub"]
        cpmks = c["cpmk"]
        cpmk_keys = list(cpmks)
        course_cpls = [k for k in c["cpl"] if k in CPL_2026]

        def owner(sub_key):
            m = re.match(r"Sub-CPMK(\d{1,2})\.\d", sub_key)
            if m and f"CPMK{m.group(1)}" in cpmks:
                return f"CPMK{m.group(1)}"
            hint = subs[sub_key].get("cpmk_hint")
            if hint:
                for k in cpmk_keys:
                    if int(k[4:]) == int(hint):
                        return k
            return cpmk_keys[0]

        sub_bobot = {k: 0.0 for k in subs}
        for w in weeks:
            if w["sub_cpmk"] in sub_bobot:
                sub_bobot[w["sub_cpmk"]] += w["bobot"]

        cpmk_out = []
        for idx, (key, item) in enumerate(cpmks.items()):
            own_subs = [k for k in subs if owner(k) == key]
            cpmk_out.append({
                "code": key,
                "description": item["description"],
                "cpl": [x for x in (item["cpl"] or course_cpls) if x in CPL_2026] or course_cpls,
                "bobot": round(sum(sub_bobot[k] for k in own_subs), 2),
                "sub_cpmk": [
                    {
                        "code": k,
                        "description": subs[k]["description"],
                        "indikator": next((w["indikator"] for w in weeks if w["sub_cpmk"] == k and w["indikator"]), None),
                        "bobot": round(sub_bobot[k], 2),
                    }
                    for k in own_subs
                ],
            })

        komponen = {}
        for w in weeks:
            if w["bobot"]:
                kind = w["_kind"] if w["_kind"] != "Penilaian lain" else "Partisipasi/Latihan"
                komponen[kind] = komponen.get(kind, 0) + w["bobot"]

        bahan = c["bahan_kajian"] or list(dict.fromkeys(w["pokok_bahasan"] for w in weeks if not w["is_ujian"]))

        files_by_week = {}
        for f in c["files"]:
            files_by_week.setdefault(f["week"], []).append({
                "path": f["path"],
                "kind": f["kind"],
                "format": f["format"],
                "title": module_title(f["path"], code),
            })

        pertemuan = []
        for w in weeks:
            row = {k: v for k, v in w.items() if not k.startswith("_")}
            if not row["tujuan_khusus"] and row["sub_cpmk"] in subs:
                row["tujuan_khusus"] = subs[row["sub_cpmk"]]["description"]
            row["pokok_bahasan"] = re.sub(r"\s+([.,;])", r"\1", row["pokok_bahasan"])
            row["modul"] = files_by_week.get(w["minggu_ke"], [])
            pertemuan.append(row)

        mata_kuliah.append({
            "code": code,
            "name": c["name"],
            "sks": c["sks"],
            "semester": c["semester"],
            "type": c["type"],
            "prasyarat": c["prasyarat"] if c["prasyarat"] else [],
            "sumber_rps": c["dir"],
            "cpl": course_cpls,
            "cpmk": cpmk_out,
            "rps": {
                "code": f"RPS-SI26-{code}",
                "deskripsi": c["deskripsi"],
                "bahan_kajian": bahan,
                "pustaka_utama": c["pustaka_utama"],
                "pustaka_pendukung": c["pustaka_pendukung"],
                "media_pembelajaran": {"keterangan": c["media"]} if c["media"] else None,
                "komponen_penilaian": c["komponen"] or [{"komponen": k, "bobot": round(v, 2)} for k, v in komponen.items()],
                "pertemuan": pertemuan,
            },
        })
    return cpl, mata_kuliah


def main():
    source, target = Path(sys.argv[1]), Path(sys.argv[2])
    courses = {}
    for course_dir in sorted(p for p in source.iterdir() if p.is_dir()):
        print(f"- {course_dir.name}", file=sys.stderr)
        courses[course_dir.name.split()[0]] = parse_course(course_dir)
    cpl, mata_kuliah = build(courses)
    data = {
        "sumber": "Dokumen RPS, modul pertemuan, dan soal ujian Prodi Sistem Informasi 2026 (docs/seeder RPS 2026). "
        "Diekstraksi otomatis oleh scripts/rps/parse_rps_2026.py; isian bertanda [Rekomendasi] di dokumen sumber tidak diambil.",
        "kurikulum": {"code": "KUR-SI-2026", "name": "Kurikulum Sistem Informasi 2026", "year": 2026},
        "cpl": cpl,
        "mata_kuliah": mata_kuliah,
    }
    target.write_text(json.dumps(data, ensure_ascii=False, indent=1) + "\n")
    print(f"{len(mata_kuliah)} MK -> {target}", file=sys.stderr)


if __name__ == "__main__":
    main()
