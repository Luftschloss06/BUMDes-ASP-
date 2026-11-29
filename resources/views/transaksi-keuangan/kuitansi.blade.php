<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Kuitansi {{ $transaksi->nomor_kuitansi ?? $transaksi->nomor_transaksi }}</title>
    <style>
        body { font-family: 'Inter', Arial, sans-serif; color: #141e17; margin: 28px; background: #f1fcf0; }
        .receipt { max-width: 680px; margin: 0 auto; background: #fff; border: 1.5px solid #1e3527; border-radius: 12px; padding: 28px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1e3527; padding-bottom: 14px; margin-bottom: 18px; }
        .title h1 { margin: 0; font-size: 18px; color: #1e3527; }
        .title p { margin: 3px 0 0; font-size: 12px; color: #424843; }
        .badge { background: #d0e6c4; color: #1e3527; padding: 6px 12px; border-radius: 999px; font-weight: bold; font-size: 12px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px; font-size: 13px; }
        .label { color: #737973; font-size: 11px; display: block; }
        .value { font-weight: 600; color: #141e17; }
        .amount-box { background: #ebf7eb; border-radius: 8px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; margin: 16px 0; }
        .amount-box .nominal { font-size: 22px; font-weight: 700; color: #1e3527; }
        .footer { display: flex; justify-content: space-between; margin-top: 28px; font-size: 12px; }
        @media print { body { background: #fff; margin: 0; } .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="max-width: 680px; margin: 0 auto 12px; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #1e3527; color: #fff; border: none; border-radius: 6px; cursor: pointer;">
            Cetak Kuitansi Resmi
        </button>
    </div>

    <div class="receipt">
        <div class="header">
            <div class="title">
                <h1>BUMDes Tirta Mandiri Sejahtera</h1>
                <p>{{ $transaksi->unitUsaha->nama_unit ?? 'Unit Usaha BUMDes' }} • Balai Desa Sukamaju</p>
            </div>
            <div class="badge">KUITANSI #{{ $transaksi->nomor_kuitansi ?? 'KWT-0992' }}</div>
        </div>

        <div class="grid">
            <div>
                <span class="label">Nomor Transaksi</span>
                <span class="value">{{ $transaksi->nomor_transaksi }}</span>
            </div>
            <div>
                <span class="label">Tanggal &amp; Waktu</span>
                <span class="value">{{ $transaksi->tanggal_transaksi->translatedFormat('l, d M Y H:i') }} WIB</span>
            </div>
            <div>
                <span class="label">Diterima Dari / Entitas</span>
                <span class="value">{{ $transaksi->pelanggan_nama ?? '-' }} ({{ $transaksi->pelanggan_kode ?? '-' }})</span>
            </div>
            <div>
                <span class="label">Metode Pembayaran</span>
                <span class="value">{{ $transaksi->metode_pembayaran }}</span>
            </div>
        </div>

        <div>
            <span class="label">Untuk Pembayaran / Uraian</span>
            <p style="margin: 4px 0 0; font-size: 13px; line-height: 1.5;">{{ $transaksi->uraian }}</p>
        </div>

        <div class="amount-box">
            <div>
                <span class="label">Jumlah Nominal ({{ $transaksi->akunKeuangan->label_lengkap ?? '' }})</span>
                <span style="font-size: 12px; color: #516449;">Status: {{ $transaksi->status === 'voided' ? 'DIBATALKAN (VOID)' : 'LUNAS / TERVALIDASI' }}</span>
            </div>
            <div class="nominal">{{ $transaksi->nominal_rupiah }}</div>
        </div>

        <div class="footer">
            <div>
                <span class="label">No. Jurnal Buku Besar</span>
                <strong>{{ $transaksi->nomor_jurnal }}</strong>
            </div>
            <div style="text-align: right;">
                <span class="label">Petugas Kasir / Pengelola</span>
                <br><br>
                <strong>{{ $transaksi->pencatat_nama }}</strong><br>
                <span style="color: #737973;">{{ $transaksi->pencatat_kode }}</span>
            </div>
        </div>
    </div>
</body>
</html>
