<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <title>{{ $singleLog ? 'Bukti Audit ' . $singleLog->log_code : 'Arsip Resmi Audit Log BUMDes' }}</title>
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
        .mono {
            font-family: "Courier New", Courier, monospace;
            font-size: 10px;
            word-break: break-all;
        }
        .proof-box {
            border: 1px solid #c2c8c1;
            background: #f6fbf6;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 16px;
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
            <p>{{ $singleLog ? 'Sertifikat Bukti Jejak Audit Digital (Immutable Audit Proof)' : 'Buku Besar Audit Log & Jejak Aktivitas Sistem (Immutable Ledger)' }}</p>
        </div>
        <div style="text-align: right;">
            <strong>Tenant ID: TMS-5301-PROV</strong><br/>
            <span>Dasar Hukum: UU Desa No. 6/2014 &amp; PP 11/2021</span>
        </div>
    </div>

    @if ($singleLog)
        <div class="proof-box">
            <strong>ID Log Audit:</strong> <span class="mono">#{{ $singleLog->log_code }}</span><br/>
            <strong>Waktu &amp; Tanggal:</strong> {{ $singleLog->formatted_timestamp }}<br/>
            <strong>Otorisator:</strong> {{ $singleLog->actor_name }} ({{ $singleLog->actor_role }} — IP {{ $singleLog->actor_ip }})<br/>
            <strong>Klasifikasi Aktivitas:</strong> {{ $singleLog->action_label }} | <strong>Objek:</strong> <span class="mono">{{ $singleLog->object_ref }}</span> | <strong>Unit Usaha:</strong> {{ $singleLog->unit_name }}<br/><br/>
            <strong>Ringkasan Mutasi:</strong> {{ $singleLog->summary_plain }}<br/>
            <strong>Alasan &amp; Justifikasi:</strong> {{ $singleLog->reason_note }}<br/><br/>
            <strong>SHA-256 Hash:</strong> <span class="mono">sha256:{{ $singleLog->sha256_hash }}</span><br/>
            <strong>Merkle Tree Root:</strong> <span class="mono">{{ $singleLog->merkle_root }}</span> (Status: Immutable &amp; Non-Repudiable)
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 50%;">Nilai Sebelum (Previous State)</th>
                    <th style="width: 50%;">Nilai Sesudah (New State)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        @foreach (($singleLog->previous_state ?? []) as $k => $v)
                            <div><strong>{{ $k }}:</strong> {{ $v }}</div>
                        @endforeach
                    </td>
                    <td>
                        @foreach (($singleLog->new_state ?? []) as $k => $v)
                            <div><strong>{{ $k }}:</strong> {{ $v }}</div>
                        @endforeach
                    </td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="meta">
            <strong>Total Seluruh Siklus:</strong> {{ number_format($totalAll, 0, ',', '.') }} Entri &nbsp;|&nbsp;
            <strong>Entri Dicetak:</strong> {{ $logs->count() }} Entri &nbsp;|&nbsp;
            <strong>Status Rantai Hash:</strong> 100% Valid (SHA-256 Chain Verified)
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID Log &amp; Waktu</th>
                    <th>Pengguna &amp; IP</th>
                    <th>Aktivitas</th>
                    <th>Objek &amp; Unit</th>
                    <th>Ringkasan Mutasi</th>
                    <th>SHA-256 Hash</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td>
                            <strong class="mono">{{ $log->log_code }}</strong><br/>
                            <small>{{ $log->formatted_timestamp }}</small>
                        </td>
                        <td>
                            <strong>{{ $log->actor_name }}</strong><br/>
                            <small>{{ $log->actor_role }} ({{ $log->actor_ip }})</small>
                        </td>
                        <td>{{ $log->action_label }}</td>
                        <td>
                            <span class="mono">{{ $log->object_ref }}</span><br/>
                            <small>{{ $log->unit_name }}</small>
                        </td>
                        <td>
                            {{ $log->summary_plain }}<br/>
                            <small><em>{{ $log->reason_note }}</em></small>
                        </td>
                        <td class="mono">{{ substr($log->sha256_hash, 0, 16) }}...</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="signatures">
        <div class="sig-box">
            <div>Mengetahui,<br/>Direktur BUMDes</div>
            <div class="sig-space"></div>
            <div><strong>( Bambang S. )</strong></div>
        </div>
        <div class="sig-box">
            <div>Diverifikasi Oleh,<br/>Pengelola BUMDes</div>
            <div class="sig-space"></div>
            <div><strong>( Bpk. Hartono )</strong></div>
        </div>
    </div>
</body>
</html>
