<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <title>Laporan Jurnal Otomatis SAK-ETAP - BUMDes Tirta Mandiri Sejahtera</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #141e17;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #1e3527;
            padding-bottom: 12px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .header h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
            color: #1e3527;
        }
        .header p {
            margin: 0;
            color: #424843;
            font-size: 11px;
        }
        .meta {
            margin-bottom: 14px;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        th, td {
            border: 1px solid #c2c8c1;
            padding: 6px 8px;
            vertical-align: top;
        }
        th {
            background-color: #1e3527;
            color: #ffffff;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .sub-line {
            background-color: #f6fbf6;
            font-size: 10px;
        }
        .signatures {
            margin-top: 32px;
            display: flex;
            justify-content: space-between;
            text-align: center;
        }
        .sig-box {
            width: 220px;
        }
        .sig-space {
            height: 60px;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 12px;">
        <button onclick="window.print()" style="padding: 8px 14px; background: #1e3527; color: #fff; border: none; border-radius: 6px; cursor: pointer;">
            Cetak / Simpan sebagai PDF
        </button>
    </div>

    <div class="header">
        <div>
            <h1>BUMDes TIRTA MANDIRI SEJAHTERA</h1>
            <p>Buku Jurnal Otomatis (Pembukuan Berpasangan) — Standar Akuntansi SAK-ETAP v2.4</p>
        </div>
        <div class="text-right">
            <strong>ID Sistem: TMS-5301-PROV</strong><br/>
            <span>Periode: {{ $periodLabel }}</span>
        </div>
    </div>

    <div class="meta">
        <strong>Filter Unit Usaha:</strong> {{ $activeUnit === 'ALL' ? 'Semua Unit Usaha' : $activeUnit }} &nbsp;|&nbsp;
        <strong>Total Entri:</strong> {{ $journals->count() }} Jurnal &nbsp;|&nbsp;
        <strong>Total Debit:</strong> Rp {{ number_format($totalDebit, 0, ',', '.') }} &nbsp;|&nbsp;
        <strong>Total Kredit:</strong> Rp {{ number_format($totalCredit, 0, ',', '.') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>No. Jurnal</th>
                <th>Tanggal</th>
                <th>No. Transaksi</th>
                <th>Uraian / Akun SAK-ETAP</th>
                <th class="text-right">Debit (Rp)</th>
                <th class="text-right">Kredit (Rp)</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($journals as $jrn)
                <tr>
                    <td><strong>{{ $jrn->journal_number }}</strong></td>
                    <td>{{ $jrn->formatted_date }}<br/><small>{{ $jrn->journal_time }} WIB</small></td>
                    <td>{{ $jrn->source_transaction_number }}<br/><small>{{ $jrn->unit_usaha }}</small></td>
                    <td>
                        <strong>{{ $jrn->description }}</strong><br/>
                        <small>Kode Audit: {{ $jrn->short_audit_hash }}</small>
                    </td>
                    <td class="text-right"><strong>{{ number_format($jrn->total_debit, 0, ',', '.') }}</strong></td>
                    <td class="text-right"><strong>{{ number_format($jrn->total_credit, 0, ',', '.') }}</strong></td>
                    <td class="text-center">{{ $jrn->status === 'REVERSED' ? 'Dibalikkan' : 'Seimbang' }}</td>
                </tr>
                @foreach ($jrn->details as $line)
                    <tr class="sub-line">
                        <td colspan="3"></td>
                        <td style="{{ $line->credit > 0 ? 'padding-left: 24px;' : '' }}">
                            <code>{{ $line->account_code }}</code> — {{ $line->account_name }} ({{ $line->classification }})
                        </td>
                        <td class="text-right">{{ $line->debit > 0 ? number_format($line->debit, 0, ',', '.') : '-' }}</td>
                        <td class="text-right">{{ $line->credit > 0 ? number_format($line->credit, 0, ',', '.') : '-' }}</td>
                        <td></td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th class="text-right" colspan="4">TOTAL MUTASI DEBIT &amp; KREDIT</th>
                <th class="text-right">Rp {{ number_format($totalDebit, 0, ',', '.') }}</th>
                <th class="text-right">Rp {{ number_format($totalCredit, 0, ',', '.') }}</th>
                <th class="text-center">SEIMBANG</th>
            </tr>
        </tfoot>
    </table>

    <div class="signatures">
        <div class="sig-box">
            <div>Mengetahui,<br/>Direktur BUMDes</div>
            <div class="sig-space"></div>
            <div><strong>( Bpk. Hartono )</strong></div>
        </div>
        <div class="sig-box">
            <div>Disusun Otomatis Oleh Sistem,<br/>Bendahara BUMDes</div>
            <div class="sig-space"></div>
            <div><strong>( Pengelola Keuangan )</strong></div>
        </div>
    </div>
</body>
</html>
