"""Bangun src/database/seeders/data/dosen_fasilkom_2026.json dari docs/dataseeder.

Sumber:
- "Data Dosen Fasilkom 05 Juni 2026.xlsx"      : NIDN, NUPTK, nama, jenis pegawai, pendidikan,
                                                 jabatan fungsional, serdos, homebase, status.
- "Penelitian Dosen SI (Google Schoolar).xlsx" : publikasi dosen SI 2022-2024 (judul, penulis,
                                                 tautan, jenis publikasi).
- data/dosen_fasilkom_2025.json (prototipe)     : scholar_id, h-index, bidang, riwayat mengajar.

Pemakaian (butuh LibreOffice untuk konversi xlsx -> csv):
    python3 -I scripts/dosen/build_dosen_2026.py docs/dataseeder src/database/seeders/data
"""

import csv
import json
import re
import subprocess
import sys
import tempfile
from pathlib import Path

HOMEBASE_PRODI = {
    'Fasilkom/Program Studi Teknik Informatika': 'IF',
    'Fasilkom/Program Studi Sistem Informasi': 'SI',
    'Fasilkom/PJJ Teknik Informatika': 'PJJIF',
    'Fasilkom/Program Studi Magister Ilmu Komputer': 'MIK',
}

PENDIDIKAN = {'Doktor': 'S3', 'Magister': 'S2', 'Sarjana': 'S1'}


def norm(name):
    """Nama tanpa gelar untuk pencocokan antar sumber."""
    name = (name or '').upper().replace('\n', ' ')
    name = name.split(',')[0]
    name = re.sub(r'\b(DR|IR|PROF|DRS|H|HJ)\.?\s+', '', name)
    name = re.sub(r'[^A-Z ]', ' ', name)
    return re.sub(r'\s+', ' ', name).strip()


def xlsx_to_csv(src, out):
    subprocess.run([
        'libreoffice', '--headless', '--convert-to',
        'csv:Text - txt - csv (StarCalc):44,34,76,1,,0,false,true,false,false,false,-1',
        '--outdir', str(out), str(src),
    ], check=True, capture_output=True)
    return sorted(out.glob(src.stem + '-*.csv'))


def clean(text):
    text = re.sub(r'\s+', ' ', (text or '').replace('\n', ' ')).strip()
    return None if text in ('', '-') else text


def main(src_dir, data_dir):
    src_dir, data_dir = Path(src_dir), Path(data_dir)
    prototipe = json.loads((data_dir / 'dosen_fasilkom_2025.json').read_text())
    proto_by_name = {norm(d['name']): d for d in prototipe['dosen']}

    with tempfile.TemporaryDirectory() as tmp:
        tmp = Path(tmp)
        [dosen_csv] = xlsx_to_csv(src_dir / 'Data Dosen Fasilkom 05 Juni 2026.xlsx', tmp)
        pub_csvs = xlsx_to_csv(src_dir / 'Penelitian Dosen SI (Google Schoolar).xlsx', tmp)

        dosen = []
        for row in csv.DictReader(dosen_csv.open(encoding='utf-8')):
            name = clean(row['Full Name'])
            if not name:
                continue
            proto = proto_by_name.get(norm(name), {})
            dosen.append({
                'name': name,
                'nidn': clean(row['NIDN']),
                'nuptk': clean(row['NUPTK']),
                'no_dosen': clean(row['NO. DOSEN']),
                'jenis_pegawai': clean(row['JENIS PEGAWAI']),
                'hubungan_kerja': clean(row['HUBUNGAN KERJA']),
                'pendidikan': PENDIDIKAN.get(clean(row['PENDIDIKAN TERAKHIR']), clean(row['PENDIDIKAN TERAKHIR'])),
                'jabatan_fungsional': clean(row['JAB. FUNGSIONAL AKADEMIK']),
                'serdos': clean(row['SERDOS']) == 'Sudah',
                'homebase': clean(row['UNIT HOMEBASE']),
                'prodi': HOMEBASE_PRODI.get(clean(row['UNIT HOMEBASE']), 'IF'),
                'aktif': clean(row['STATUS AKTIF']) == 'Aktif',
                'scholar_id': proto.get('scholar_id'),
                'h_index': proto.get('h_index'),
                'i10_index': proto.get('i10_index'),
                'bidang': proto.get('bidang', []),
                'mengajar': proto.get('mengajar', []),
                'publikasi_scholar': proto.get('publikasi', []),
                'publikasi': [],
            })

        by_name = {norm(d['name']): d for d in dosen}
        unmatched = set()
        for path in pub_csvs:
            year = int(re.search(r'(20\d\d)', path.stem).group(1))
            current = None
            rows = list(csv.reader(path.open(encoding='utf-8')))
            header = rows[0]
            link_col = header.index('Link Publikasi')
            jenis_col = header.index('Jenis Publikasi') if 'Jenis Publikasi' in header else None
            for row in rows[1:]:
                row += [''] * (len(header) - len(row))
                if clean(row[1]):
                    key = norm(row[1])
                    current = by_name.get(key) or next((d for n, d in by_name.items() if n.startswith(key + ' ')), None)
                    if current is None:
                        unmatched.add(clean(row[1]))
                title = clean(row[2]) if len(row) > 2 else None
                if current is None or not title:
                    continue
                authors = [clean(row[i]) for i in range(3, link_col, 2) if clean(row[i])]
                link = clean(row[link_col]) if (row[link_col] or '').startswith('http') else None
                jenis = clean(row[jenis_col]) if jenis_col is not None else None
                if any(p['title'].lower() == title.lower() for p in current['publikasi']):
                    continue
                current['publikasi'].append({'title': title, 'year': year, 'authors': authors, 'url': link, 'type': jenis})

    out = {
        'sumber': 'Data Dosen Fasilkom 05 Juni 2026.xlsx + Penelitian Dosen SI (Google Schoolar).xlsx (2022-2024) '
                  '+ prototipe profiling-dosen-2025 (scholar_id, bidang, riwayat mengajar). Dibangun oleh scripts/dosen/build_dosen_2026.py.',
        'mata_kuliah': prototipe['mata_kuliah'],
        'dosen': dosen,
    }
    (data_dir / 'dosen_fasilkom_2026.json').write_text(json.dumps(out, ensure_ascii=False, indent=1) + '\n')
    print(len(dosen), 'dosen;', sum(len(d['publikasi']) for d in dosen), 'publikasi xlsx;',
          sum(1 for d in dosen if d['scholar_id']), 'cocok prototipe;', 'tidak cocok:', sorted(unmatched))


if __name__ == '__main__':
    main(*sys.argv[1:3])
