"""Tambahkan Indikator Kinerja (IK) resmi ke src/database/seeders/data/kurikulum_si_2026.json.

Sumber: docs/dataseeder/"CPL & Indikator Kinerja.pdf" (ekspor SIAKAD: 11 CPL, 43 IK).
- setiap CPL memperoleh daftar IK-nya (CPL yang belum ada di JSON ditambahkan),
- setiap CPMK dipetakan ke IK paling sesuai (kemiripan kata) pada tiap CPL yang didukungnya.

Pemakaian:
    python3 -I scripts/rps/enrich_ik_2026.py "docs/dataseeder/CPL & Indikator Kinerja.pdf" \
        src/database/seeders/data/kurikulum_si_2026.json
"""

import json
import re
import subprocess
import sys

STOP = set('dan atau yang untuk dalam dengan serta secara pada dari ke di mampu mahasiswa sebagai'.split())
# CPL yang namanya belum ada / berbeda dari rumusan resmi SIAKAD.
NAMES = {
    'CPL03': ('Infrastruktur Komputer dan Jaringan', 'PENGETAHUAN'),
    'CPL04': ('Basis Data dan Sistem Informasi Bisnis', 'PENGETAHUAN'),
    'CPL06': ('Metodologi Penelitian dan Analisis Data', 'KETERAMPILAN_UMUM'),
}


def parse_pdf(path):
    text = subprocess.run(['pdftotext', '-layout', path, '-'], check=True, capture_output=True, text=True).stdout
    lines = [l for l in text.splitlines() if not re.match(r'^\s*(\d+/\d+/\d+,|https://)', l) and 'Panduan' not in l]
    cpls, cur, i = [], None, 0
    while i < len(lines):
        line = lines[i]
        m = re.match(r'^\s*(CPL\d\d)\s{2,}(.*)$', line)
        if m:
            desc = [m.group(2).strip()]
            i += 1
            while i < len(lines) and 'No urut' not in lines[i]:
                if lines[i].strip():
                    desc.append(lines[i].strip())
                i += 1
            cur = {'code': m.group(1), 'description': ' '.join(desc), 'ik': []}
            cpls.append(cur)
        elif 'Rubrik 0/4' in line and cur:
            desc, code = line.replace('Rubrik 0/4', '').strip(), None
            i += 1
            while i < len(lines) and not any(k in lines[i] for k in ('Rubrik', 'CAPAIAN', 'INDIKATOR')):
                s = lines[i].strip()
                if s and s != 'IK':
                    parts = re.split(r'\s{2,}', s)
                    if code is None and re.match(r'^(IK)?[0-9A-Z.]+$', parts[0]):
                        code, parts = parts[0], parts[1:]
                    if parts:
                        desc += ' ' + ' '.join(parts)
                i += 1
            code = code if code.startswith('IK') else 'IK' + code
            cur['ik'].append({'code': code, 'description': re.sub(r'\s+', ' ', desc)})
            continue
        i += 1
    return cpls


def words(text):
    return {w for w in re.findall(r'[a-z]+', (text or '').lower()) if len(w) > 3 and w not in STOP}


def main(pdf, json_path):
    official = {c['code']: c for c in parse_pdf(pdf)}
    data = json.load(open(json_path))
    existing = {c['code']: c for c in data['cpl']}

    cpls = []
    for code, cpl in official.items():
        row = existing.get(code) or {'code': code}
        if code in NAMES:
            row['name'], row['category'] = NAMES[code]
        row['description'] = cpl['description']  # rumusan resmi SIAKAD
        row['ik'] = cpl['ik']
        cpls.append(row)
    data['cpl'] = cpls

    for mk in data['mata_kuliah']:
        for cpmk in mk['cpmk']:
            text = words(cpmk['description'] + ' ' + ' '.join(s['description'] for s in cpmk['sub_cpmk']))
            cpmk['ik'] = [
                max(official[c]['ik'], key=lambda ik: len(text & words(ik['description'])))['code']
                for c in cpmk['cpl'] if c in official
            ]

    data['sumber_ik'] = 'CPL & Indikator Kinerja (SIAKAD UEU, 3 Nov 2026): 11 CPL, 43 IK. Pemetaan CPMK-IK otomatis (kemiripan kata), perlu divalidasi prodi.'
    json.dump(data, open(json_path, 'w'), ensure_ascii=False, indent=1)
    open(json_path, 'a').write('\n')
    print(len(cpls), 'CPL;', sum(len(c['ik']) for c in cpls), 'IK;', sum(len(m['cpmk']) for m in data['mata_kuliah']), 'CPMK dipetakan')


if __name__ == '__main__':
    main(*sys.argv[1:3])
