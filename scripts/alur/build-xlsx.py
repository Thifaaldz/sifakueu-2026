# Menyusun SIFAK_Kebutuhan_Data.xlsx + templat CSV dari scripts/alur/content.cjs.
# Jalankan: node -e "process.stdout.write(JSON.stringify(require('./scripts/alur/content.cjs')))" > content.json
#           python3 scripts/alur/build-xlsx.py content.json
import csv, json, os, sys
from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill, Border, Side
from openpyxl.worksheet.table import Table, TableStyleInfo

c = json.load(open(sys.argv[1]))
root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
out = os.path.join(root, 'docs/penjabaran-alur')
HEAD = PatternFill('solid', fgColor='0F2D33'); WARN = PatternFill('solid', fgColor='FEF3C7')
thin = Side(style='thin', color='D5E3E1'); BORDER = Border(left=thin, right=thin, top=thin, bottom=thin)
wrap = Alignment(wrap_text=True, vertical='top')

def header(ws, row, cols):
    for i, h in enumerate(cols, 1):
        cell = ws.cell(row=row, column=i, value=h)
        cell.font = Font(bold=True, color='FFFFFF'); cell.fill = HEAD; cell.alignment = Alignment(vertical='center', wrap_text=True); cell.border = BORDER

wb = Workbook()
ws = wb.active; ws.title = 'Kebutuhan Data'
ws['A1'] = 'Kebutuhan Data SIFAK M1–M7'; ws['A1'].font = Font(bold=True, size=14, color='0F2D33')
ws['A2'] = f"Jumlah 'Saat ini' = baris di DB tenant FASILKOM per {c['date']}. Kolom 'Perlu dilengkapi' = data yang masih tipis untuk uji coba nyata."
ws['A2'].font = Font(italic=True, color='5B6B70')
cols = ['Modul', 'Data', 'Isi / format', 'Sumber', 'Tabel', 'Saat ini', 'Wajib', 'Perlu dilengkapi']
header(ws, 4, cols)
r = 5
groups = [(m['code'] + ' ' + m['name'], m['data']) for m in c['modules']] + [('MT ' + c['platform']['title'], c['platform']['data'])]
for mod, rows in groups:
    for d, isi, src, tbl, now, req in rows:
        need = 'Ya' if ('perlu' in now or 'ditambah' in now) else ''
        vals = [mod, d, isi, src, tbl, now, 'Ya' if req else 'Opsional', need]
        for i, v in enumerate(vals, 1):
            cell = ws.cell(row=r, column=i, value=v); cell.alignment = wrap; cell.border = BORDER
            if need: cell.fill = WARN
        r += 1
t = Table(displayName='KebutuhanData', ref=f'A4:H{r-1}'); t.tableStyleInfo = TableStyleInfo(name='TableStyleLight1', showRowStripes=False)
ws.add_table(t)
for col, w in zip('ABCDEFGH', [26, 26, 52, 22, 26, 18, 10, 14]): ws.column_dimensions[col].width = w
ws.freeze_panes = 'C5'

ws = wb.create_sheet('Perlu Dilengkapi')
header(ws, 1, ['Data', 'Saat ini', 'Tindakan', 'Templat'])
tpl = {'Ruangan': 'Templat_Ruangan', 'Mahasiswa': 'Templat_Mahasiswa', 'KRS/KHS': 'Templat_KRS_KHS', 'Jenis surat': '— (input di menu Jenis Surat)'}
for i, (h, now, b) in enumerate(c['gaps'], 2):
    for j, v in enumerate([h, now, b, tpl.get(h, '')], 1):
        cell = ws.cell(row=i, column=j, value=v); cell.alignment = wrap; cell.border = BORDER
for col, w in zip('ABCD', [16, 14, 70, 32]): ws.column_dimensions[col].width = w

ws = wb.create_sheet('Jumlah Saat Ini')
header(ws, 1, ['Data', 'Jumlah'])
for i, (v, l) in enumerate(c['stats'], 2):
    ws.cell(row=i, column=1, value=l).border = BORDER
    ws.cell(row=i, column=2, value=int(v)).border = BORDER
ws.column_dimensions['A'].width = 20; ws.column_dimensions['B'].width = 12

names = {'krs_khs': 'Templat_KRS_KHS', 'publikasi': 'Templat_Publikasi', 'ruangan': 'Templat_Ruangan', 'mahasiswa': 'Templat_Mahasiswa'}
os.makedirs(os.path.join(out, 'templat-csv'), exist_ok=True)
for key, t in c['templates'].items():
    ws = wb.create_sheet(names[key])
    ws['A1'] = t['note']; ws['A1'].font = Font(italic=True, color='5B6B70')
    header(ws, 3, t['columns'])
    for i, row in enumerate(t['rows'], 4):
        for j, v in enumerate(row, 1):
            ws.cell(row=i, column=j, value=v).border = BORDER
    for j, h in enumerate(t['columns'], 1):
        ws.column_dimensions[ws.cell(row=3, column=j).column_letter].width = max(14, min(48, max(len(str(x[j-1])) for x in t['rows'] + [t['columns']]) + 4))
    ws.freeze_panes = 'A4'
    with open(os.path.join(out, 'templat-csv', f'{key}.csv'), 'w', newline='', encoding='utf-8') as f:
        w = csv.writer(f); w.writerow(t['columns']); w.writerows(t['rows'])

wb.save(os.path.join(out, 'SIFAK_Kebutuhan_Data.xlsx'))
print('saved', os.path.join(out, 'SIFAK_Kebutuhan_Data.xlsx'))
