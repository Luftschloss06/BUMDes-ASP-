#!/usr/bin/env python3
"""Anonimisasi dan pembersihan data lama (Excel) SEBELUM masuk ke database.
Pemakaian:  SALT=<rahasia> python3 anonimkan_dan_bersihkan.py data_lama.xlsx keluaran/
Hasil     : stg_pelanggan.csv, stg_pemakaian.csv, laporan_kualitas.txt, dan
            peta_anonim.csv (kode asli -> kode semu; SIMPAN TERPISAH, jangan masuk repository atau database)."""
import csv, datetime, hashlib, os, re, sys
from collections import Counter
import openpyxl

SALT = os.environ.get('SALT')
if not SALT: sys.exit('Set variabel SALT dulu, contoh: SALT=acak-panjang python3 ...')
BULAN = {'januari':1,'februari':2,'maret':3,'april':4,'mei':5,'juni':6,'juli':7,'agustus':8,
         'september':9,'oktober':10,'november':11,'desember':12}
LUNAS = {'lunas','l','ok','v','sudah'}
def semu(prefix, asli, n=6): return f'{prefix}-' + hashlib.sha256((SALT + str(asli)).encode()).hexdigest()[:n].upper()
def angka(v):
    if v is None or v == '': return None
    if isinstance(v, (int, float)): return int(v)
    s = re.sub(r'[^\d\-]', '', str(v)); return int(s) if s not in ('', '-') else None
def periode(v):
    s = str(v).strip().lower()
    m = re.match(r'^(\d{4})-(\d{1,2})$', s)
    if m: return int(m[1]), int(m[2])
    m = re.match(r'^([a-z]+)\s+(\d{4})$', s)
    if m and m[1] in BULAN: return int(m[2]), BULAN[m[1]]
    return None
def tanggal(v):
    if not v: return None
    if isinstance(v, (datetime.date, datetime.datetime)): return (v.date() if isinstance(v, datetime.datetime) else v).isoformat()
    for f in ('%d/%m/%Y', '%Y-%m-%d', '%d-%m-%Y'):
        try: return datetime.datetime.strptime(str(v).strip(), f).date().isoformat()
        except ValueError: pass
    return None

src, out = sys.argv[1], sys.argv[2]; os.makedirs(out, exist_ok=True)
ws = openpyxl.load_workbook(src, read_only=True, data_only=True).active
rows = list(ws.iter_rows(values_only=True)); head = [str(h).strip().lower() for h in rows[0]]
col = {h: i for i, h in enumerate(head)}
pel, pem, peta, seen, stat = {}, [], {}, set(), Counter()
for no, r in enumerate(rows[1:], start=2):
    g = lambda k: r[col[k]] if k in col else None
    asli = str(g('kode') or '').strip(); cat = []
    ks = semu('PLG', asli); peta[asli] = ks
    kat = str(g('kategori') or '').strip()
    if not kat: cat.append('kategori kosong')
    pel.setdefault(ks, {'kode_semu': ks, 'nama_semu': 'Pelanggan ' + ks[4:], 'kategori': kat or None})
    p = periode(g('periode')); aw, ak = angka(g('meter awal')), angka(g('meter akhir'))
    if p is None: cat.append('periode tidak terbaca')
    if aw is None or ak is None: cat.append('meter kosong')
    elif ak < aw: cat.append('meter akhir < meter awal')
    if p and (ks, p) in seen: cat.append('duplikat pelanggan-periode')
    if p: seen.add((ks, p))
    st = str(g('status') or '').strip().lower(); status = 'lunas' if st in LUNAS else 'belum_bayar'
    tb = tanggal(g('tgl bayar'))
    if status == 'lunas' and not tb: cat.append('lunas tanpa tanggal bayar')
    pem.append({'baris_sumber': no, 'kode_semu': ks, 'tahun': p[0] if p else None, 'bulan': p[1] if p else None,
                'meter_awal': aw, 'meter_akhir': ak, 'total_asli': angka(g('total')), 'status': status,
                'tgl_bayar': tb, 'petugas_semu': semu('PTG', g('petugas'), 4), 'catatan_validasi': '; '.join(cat),
                'status_muat': 'ditolak' if cat else 'valid'})
    for c in cat: stat[c] += 1
def tulis(nama, daftar, kolom):
    with open(os.path.join(out, nama), 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, fieldnames=kolom); w.writeheader(); w.writerows(daftar)
tulis('stg_pelanggan.csv', pel.values(), ['kode_semu', 'nama_semu', 'kategori'])
tulis('stg_pemakaian.csv', pem, list(pem[0].keys()))
pm = os.path.join(out, 'peta_anonim.csv')
with open(pm, 'w', newline='', encoding='utf-8') as f:
    w = csv.writer(f); w.writerow(['kode_asli', 'kode_semu']); w.writerows(peta.items())
os.chmod(pm, 0o600)
valid = sum(1 for x in pem if x['status_muat'] == 'valid')
with open(os.path.join(out, 'laporan_kualitas.txt'), 'w', encoding='utf-8') as f:
    f.write(f'Baris sumber: {len(pem)}\nPelanggan unik: {len(pel)}\nValid: {valid}\nDitolak: {len(pem)-valid}\n')
    for k, v in stat.most_common(): f.write(f'  {k}: {v}\n')
print(open(os.path.join(out, 'laporan_kualitas.txt'), encoding='utf-8').read())
