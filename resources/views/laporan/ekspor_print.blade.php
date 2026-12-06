<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>{{ $title }} - {{ $lembaga['nama'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; color: #141e17; font-size: 10.5px; margin: 24px; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: flex-end; gap: 8px; padding: 8px 0 14px; }
        .toolbar button, .toolbar a { border: 0; cursor: pointer; text-decoration: none; font-size: 12px; font-weight: 600; padding: 9px 16px; border-radius: 8px; }
        .toolbar .primary { background: #1e3527; color: #ffffff; }
        .toolbar .secondary { background: #e6f1e5; color: #1e3527; }
        .kop { text-align: center; border-bottom: 2px solid #1e3527; padding-bottom: 10px; margin-bottom: 14px; }
        .kop .sub { font-size: 9.5px; letter-spacing: 1px; text-transform: uppercase; font-weight: bold; }
        .kop .desa { font-size: 12px; font-weight: bold; color: #1e3527; }
        .kop .bumdes { font-size: 15px; font-weight: bold; color: #1e3527; margin: 2px 0; }
        .kop .alamat { font-size: 8.5px; color: #424843; }
        .doc-header { background: #ebf7eb; padding: 8px 12px; border-radius: 6px; text-align: center; margin-bottom: 12px; }
        .doc-header h2 { margin: 0; font-size: 12.5px; color: #1e3527; text-transform: uppercase; }
        .doc-header p { margin: 3px 0 0; font-size: 9.5px; color: #424843; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #e0ebdf; color: #141e17; text-align: left; padding: 6px 7px; font-size: 9px; border: 1px solid #c2c8c1; }
        td { padding: 6px 7px; border: 1px solid #c2c8c1; font-size: 9px; vertical-align: top; }
        tfoot td { background: #d0e6c4; font-weight: bold; }
        .text-right { text-align: right; }
        .empty { text-align: center; color: #737973; font-style: italic; }
        .sign-grid { width: 100%; margin-top: 30px; text-align: center; border: none; }
        .sign-grid td { border: none; width: 33.33%; vertical-align: top; font-size: 9.5px; }
        .sign-space { height: 52px; }
        .footer-audit { margin-top: 22px; padding-top: 8px; border-top: 1px dashed #737973; font-size: 8.5px; color: #424843; }
        code { font-family: "DejaVu Sans Mono", monospace; }
        @page { size: A4 portrait; margin: 14mm; }
        @media print {
            body { margin: 0; }
            .toolbar { display: none; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="primary" onclick="window.print()" type="button">Cetak / Simpan PDF</button>
        <a class="secondary" href="{{ route('ekspor-laporan') }}">Kembali</a>
    </div>

    <div class="kop">
        <div class="sub">{{ $lembaga['kabupaten'] }}</div>
        <div class="desa">{{ $lembaga['desa'] }}</div>
        <div class="bumdes">BADAN USAHA MILIK DESA “{{ strtoupper($lembaga['nama']) }}”</div>
        <div class="alamat">{{ $lembaga['sk'] }}</div>
    </div>

    <div class="doc-header">
        <h2>{{ $title }}</h2>
        <p>Cakupan: <strong>{{ $report['unit_label'] }}</strong> • Periode: <strong>{{ $report['period_label'] }}</strong></p>
    </div>

    <table>
        <thead>
            <tr>
                @foreach($report['columns'] as $column)
                    <th class="{{ str_contains($column, '(RP)') ? 'text-right' : '' }}">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td class="{{ str_starts_with((string) $cell, 'Rp') || str_contains((string) $cell, 'Rp') ? 'text-right' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($report['columns']) }}">Tidak ada data pada periode dan unit usaha ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($report['footer']))
            <tfoot>
                @foreach($report['footer'] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td class="{{ str_contains((string) $cell, 'Rp') || str_contains((string) $cell, 'Seimbang') ? 'text-right' : '' }}">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tfoot>
        @endif
    </table>

    @if($includeSignatories)
        <table class="sign-grid">
            <tr>
                @foreach($signatories as $signatory)
                    <td>
                        {{ $signatory['prefix'] }}<br/><strong>{{ $signatory['role'] }}</strong>
                        <div class="sign-space"></div>
                        <u><strong>{{ $signatory['name'] }}</strong></u>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @if($includeHash)
        <div class="footer-audit">
            <strong>SI-BUMDes Kemendesa Auth</strong> • Sandi Verifikasi SHA-256: <code>{{ $auditHash }}</code>
            • Jumlah baris: {{ count($report['rows']) }} • Dicetak pada {{ $generatedAt }}
        </div>
    @endif

    <script>
        window.addEventListener('load', function () {
            window.setTimeout(function () { window.print(); }, 350);
        });
    </script>
</body>
</html>
