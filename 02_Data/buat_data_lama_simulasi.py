"""Membuat lembar Excel 'data lama' SIMULASI (fiktif) yang sengaja berantakan seperti buku/Excel desa."""
import random, datetime, openpyxl
random.seed(16)
depan=['Budi','Siti','Agus','Dewi','Rahmat','Ani','Joko','Lina','Hendra','Rina','Samsul','Yuni']
belakang=['Santoso','Wijaya','Hidayat','Lestari','Pratama','Saputra','Nasution','Rahayu']
dusun=['Dusun I','Dusun II','Dusun III','Dusun IV']
bulan=['Januari','Februari','Maret','April']
wb=openpyxl.Workbook(); ws=wb.active; ws.title='Pembayaran Air'
ws.append(['No','Kode','Nama','Alamat','Telepon','Kategori','Periode','Meter Awal','Meter Akhir','Pakai','Tarif','Total','Status','Tgl Bayar','Petugas'])
n=0
for i in range(1,41):
    kode=f'A-{i:03d}'; nama=f'{random.choice(depan)} {random.choice(belakang)}'
    alamat=f'{random.choice(dusun)} RT {random.randint(1,6)}'; tel='08'+''.join(random.choice('0123456789') for _ in range(10))
    kat='Rumah Tangga' if i%5 else 'Warung'; meter=random.randint(50,400)
    for b in range(4):
        n+=1; pakai=random.randint(5,30); awal=meter; akhir=meter+pakai; meter=akhir
        tarif=2500 if kat=='Rumah Tangga' else 3500; total=10000+pakai*tarif
        lunas=random.random()<0.8; tgl=datetime.date(2026,b+1,random.randint(5,25))
        row=[n,kode,nama,alamat,tel,kat,f'{bulan[b]} 2026' if i%7 else f'2026-{b+1:02d}',awal,akhir,pakai,tarif,
             f'Rp {total:,}'.replace(',','.') if i%3==0 else total,
             random.choice(['Lunas','LUNAS','lunas','L']) if lunas else random.choice(['','Belum','blm','-']),
             (tgl.strftime('%d/%m/%Y') if i%2 else tgl) if lunas else None, random.choice(['Pak Ahmad','Bu Sari'])]
        ws.append(row)
# cacat sengaja
ws.append([n+1,'A-003','Budi Santoso','Dusun I RT 1','081200000000','Rumah Tangga','Maret 2026',300,290,-10,2500,0,'Belum',None,'Pak Ahmad'])  # meter mundur
ws.append(list(next(ws.iter_rows(min_row=3,max_row=3,values_only=True))))  # duplikat
ws.append([n+3,'A-099','Tanpa Kategori','Dusun II','','','Februari 2026',10,15,5,2500,22500,'Lunas','10/02/2026','Bu Sari'])
wb.save('data_lama_simulasi.xlsx'); print('baris data:',ws.max_row-1)
