<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Keuangan — BUMDes Tirta Mandiri Sejahtera</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #141e17; margin: 24px; }
        .header { border-bottom: 2px solid #1e3527; padding-bottom: 12px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 18px; color: #1e3527; }
        .header p { margin: 4px 0 0; color: #424843; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #c2c8c1; padding: 7px 8px; text-align: left; }
        th { background-color: #e0ebdf; font-weight: bold; }
        .text-right { text-align: right; }
        .voided { color: #ba1a1a; text-decoration: line-through; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 12px;">
        <button onclick="window.print()" style="padding: 8px 14px; background: #1e3527; color: #fff; border: none; border-radius: 6px; cursor: pointer;">
            Cetak / Simpan sebagai PDF
        </button>
    </div>

    <div class="header">
        <h1>BUMDes Tirta Mandiri Sejahtera — Buku Kas Besar Unit Terpadu</h1>
        <p>Laporan Daftar Transaksi Keuangan | Periode: {{ $periodeLabel }} | Unit: {{ $unitLabel }} | Dicetak pada: {{ now()->format('d M Y, H:i') }} WIB</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>ID Transaksi</th>
                <th>Tanggal</th>
                <th>Unit Usaha</th>
                <th>Kategori Akun</th>
                <th>Uraian</th>
                <th class="text-right">Nominal (Rp)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksis as $i => $trx)
                <tr class="{{ $trx->status === 'voided' ? 'voided' : '' }}">
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $trx->nomor_transaksi }}</td>
                    <td>{{ $trx->tanggal_transaksi->format('d/m/Y H:i') }}</td>
                    <td>{{ $trx->unitUsaha->nama_singkat ?? '-' }}</td>
                    <td>{{ $trx->akunKeuangan->label_lengkap ?? '-' }}</td>
                    <td>
                        {{ $trx->uraian }}
                        @if($trx->alasan_pembatalan)
                            <br><small><em>*Alasan batal: {{ $trx->alasan_pembatalan }}</em></small>
                        @endif
                    </td>
                    <td class="text-right">{{ $trx->nominal_formatted }}</td>
                    <td>{{ $trx->status === 'success' ? 'Selesai' : 'Dibatalkan' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
