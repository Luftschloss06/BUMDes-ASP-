<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuditLogSeeder extends Seeder
{
    /**
     * Seed 842 entri Audit Log berantai SHA-256:
     * - Total Aktivitas: 842
     * - Aktivitas Hari Ini (2024-10-24): 28
     * - Koreksi Data (update): 14
     * - Pembatalan (void): 3
     * - Integritas Log SHA-256 Chain: 100% Valid
     */
    public function run(): void
    {
        $bumdesCode = 'TMS-5301-PROV';

        if (AuditLog::forTenant($bumdesCode)->count() > 0) {
            return;
        }

        $now = now()->toDateTimeString();
        $prevHash = str_repeat('0', 64);
        $records = [];

        // 6 Entri Utama Halaman Pertama (identik dengan desain UI)
        $featured = [
            [
                'log_code' => 'LOG-2024-1024-0892',
                'logged_date' => '2024-10-24',
                'logged_time' => '09:15:32',
                'actor_key' => 'hartono',
                'actor_name' => 'Bpk. Hartono',
                'actor_role' => 'Pengelola',
                'actor_initials' => 'BH',
                'actor_ip' => '182.253.114.28',
                'action_category' => 'update',
                'action_label' => 'Koreksi Data',
                'object_ref' => '#TRX-TRT-20241024-001',
                'unit_key' => 'pam',
                'unit_name' => 'PAM Tirta Mandiri',
                'summary_html' => 'Koreksi nominal tagihan air dari <span class="line-through text-outline">Rp 1.850.000</span> menjadi <span class="font-body-semibold text-primary">Rp 1.950.000</span>',
                'summary_plain' => 'Koreksi nominal tagihan air dari Rp 1.850.000 menjadi Rp 1.950.000',
                'reason_note' => '"Penambahan 1 pelanggan terlewat rekapan pagi (Bpk. Subroto / RT 03 nominal Rp 100.000). Nota fisik kuitansi pelengkap #KWT-094 telah diverifikasi."',
                'previous_state' => [
                    'Nominal Transaksi' => 'Rp 1.850.000',
                    'Status Jurnal' => 'Posted (Kas Masuk)',
                    'Keterangan Awal' => 'Rekapan PAM RW 01',
                ],
                'new_state' => [
                    'Nominal Baru' => 'Rp 1.950.000',
                    'Status Jurnal' => 'Posted (Terkoreksi)',
                    'Keterangan Baru' => 'Rekapan PAM RW 01 (+1 Warga)',
                ],
                'changed_properties_count' => 1,
                'sort_order' => 1,
            ],
            [
                'log_code' => 'LOG-2024-1024-0891',
                'logged_date' => '2024-10-24',
                'logged_time' => '08:42:10',
                'actor_key' => 'bambang',
                'actor_name' => 'Bambang S.',
                'actor_role' => 'Direktur',
                'actor_initials' => 'BS',
                'actor_ip' => '182.253.114.12',
                'action_category' => 'void',
                'action_label' => 'Pembatalan (Void)',
                'object_ref' => '#TRX-015',
                'unit_key' => 'sembako',
                'unit_name' => 'Toko Sembako Desa',
                'summary_html' => 'Pembatalan transaksi penjualan sembako sebesar Rp 430.000',
                'summary_plain' => 'Pembatalan transaksi penjualan sembako sebesar Rp 430.000',
                'reason_note' => '"Kuitansi tercetak ganda pada mesin kasir offline. Otorisasi void disetujui Direktur BUMDes dan diterbitkan jurnal pembalik otomatis."',
                'previous_state' => [
                    'Nominal Faktur' => 'Rp 430.000',
                    'Status Transaksi' => 'Aktif (Terposting)',
                    'Jurnal Terkait' => 'JRN-20241024-0084',
                ],
                'new_state' => [
                    'Nominal Faktur' => 'Rp 0 (Void)',
                    'Status Transaksi' => 'Dibatalkan / Reversed',
                    'Jurnal Pembalik' => 'JRN-20241024-0085 (Auto)',
                ],
                'changed_properties_count' => 2,
                'sort_order' => 2,
            ],
            [
                'log_code' => 'LOG-2024-1024-0890',
                'logged_date' => '2024-10-24',
                'logged_time' => '08:12:05',
                'actor_key' => 'siti',
                'actor_name' => 'Siti Aminah',
                'actor_role' => 'Kasir Unit',
                'actor_initials' => 'SA',
                'actor_ip' => '182.253.114.99',
                'action_category' => 'create',
                'action_label' => 'Pemasukan Baru',
                'object_ref' => '#TRX-TRT-20241024-002',
                'unit_key' => 'pam',
                'unit_name' => 'PAM Tirta Mandiri',
                'summary_html' => 'Penerimaan pembayaran retribusi saluran RW 02 (Nominal: Rp 2.450.000)',
                'summary_plain' => 'Penerimaan pembayaran retribusi saluran RW 02 (Nominal: Rp 2.450.000)',
                'reason_note' => 'Otomatis posting jurnal ke Kas Operasional (1-101) & Pendapatan Air (4-101) setelah validasi setoran loket.',
                'previous_state' => [
                    'Status Dokumen' => 'Belum Tercatat',
                    'Saldo Kas Unit' => 'Rp 18.420.000',
                    'Nomor Jurnal' => '-',
                ],
                'new_state' => [
                    'Status Dokumen' => 'Terverifikasi Kasir',
                    'Saldo Kas Unit' => 'Rp 20.870.000',
                    'Nomor Jurnal' => 'JRN-20241024-0087',
                ],
                'changed_properties_count' => 1,
                'sort_order' => 3,
            ],
            [
                'log_code' => 'LOG-2024-1023-0888',
                'logged_date' => '2024-10-23',
                'logged_time' => '16:40:19',
                'actor_key' => 'hartono',
                'actor_name' => 'Bpk. Hartono',
                'actor_role' => 'Pengelola',
                'actor_initials' => 'BH',
                'actor_ip' => '182.253.114.28',
                'action_category' => 'coa',
                'action_label' => 'Perubahan Akun',
                'object_ref' => '#COA-1-102',
                'unit_key' => 'holding',
                'unit_name' => 'Induk Holding BUMDes',
                'summary_html' => 'Pembaruan nama akun COA 1-102 dari "Bank BPD DIY Unit" menjadi "Bank BPD DIY - Giro Operasional"',
                'summary_plain' => 'Pembaruan nama akun COA 1-102 dari "Bank BPD DIY Unit" menjadi "Bank BPD DIY - Giro Operasional"',
                'reason_note' => 'Otorisasi perubahan per Surat Keputusan Pengurus No. 12/SK/BUMD/X/2024 guna penyelarasan bagan akun SAK-ETAP.',
                'previous_state' => [
                    'Kode Akun' => '1-102',
                    'Nama Akun' => 'Bank BPD DIY Unit',
                    'Klasifikasi' => 'Aset Lancar (Kas & Bank)',
                ],
                'new_state' => [
                    'Kode Akun' => '1-102',
                    'Nama Akun' => 'Bank BPD DIY - Giro Operasional',
                    'Klasifikasi' => 'Aset Lancar (Kas & Bank)',
                ],
                'changed_properties_count' => 1,
                'sort_order' => 4,
            ],
            [
                'log_code' => 'LOG-2024-1023-0887',
                'logged_date' => '2024-10-23',
                'logged_time' => '14:22:01',
                'actor_key' => 'bambang',
                'actor_name' => 'Bambang S.',
                'actor_role' => 'Direktur',
                'actor_initials' => 'BS',
                'actor_ip' => '182.253.114.12',
                'action_category' => 'config',
                'action_label' => 'Konfigurasi Unit',
                'object_ref' => '#UNT-2025-06',
                'unit_key' => 'wisata',
                'unit_name' => 'Wisata Sumber Air',
                'summary_html' => 'Pembaruan skema bagi hasil PADes dari 20% menjadi 25% efektif 1 Jan 2025',
                'summary_plain' => 'Pembaruan skema bagi hasil PADes dari 20% menjadi 25% efektif 1 Jan 2025',
                'reason_note' => 'Disahkan lewat Musyawarah Desa Khusus RKPDes 2025 dan Berita Acara Kesepakatan Pengawas BUMDes.',
                'previous_state' => [
                    'Alokasi PADes' => '20% Laba Bersih',
                    'Cadangan Modal' => '55%',
                    'Tanggal Efektif' => '01 Jan 2024',
                ],
                'new_state' => [
                    'Alokasi PADes' => '25% Laba Bersih',
                    'Cadangan Modal' => '50%',
                    'Tanggal Efektif' => '01 Jan 2025',
                ],
                'changed_properties_count' => 2,
                'sort_order' => 5,
            ],
            [
                'log_code' => 'LOG-2024-1023-0885',
                'logged_date' => '2024-10-23',
                'logged_time' => '00:00:02',
                'actor_key' => 'system',
                'actor_name' => 'Sistem Otomatis',
                'actor_role' => 'Ledger Engine',
                'actor_initials' => 'SYS',
                'actor_ip' => '127.0.0.1',
                'action_category' => 'depreciation',
                'action_label' => 'Penyusutan Otomatis',
                'object_ref' => '#JRN-AUTO-202410',
                'unit_key' => 'all',
                'unit_name' => 'Semua Unit Usaha',
                'summary_html' => 'Kalkulasi penyusutan aset tetap berkala bulanan mesin pompa PAM dan peralatan kantor',
                'summary_plain' => 'Kalkulasi penyusutan aset tetap berkala bulanan mesin pompa PAM dan peralatan kantor',
                'reason_note' => 'Total beban depresiasi terposting: Rp 6.250.000 ke jurnal penyesuaian otomatis periode Oktober 2024.',
                'previous_state' => [
                    'Akumulasi Penyusutan' => 'Rp 43.750.000',
                    'Periode Terakhir' => 'September 2024',
                    'Status Posting' => 'Terjadwal (Cron)',
                ],
                'new_state' => [
                    'Akumulasi Penyusutan' => 'Rp 50.000.000',
                    'Periode Terakhir' => 'Oktober 2024',
                    'Status Posting' => 'Terposting (JRN-AUTO-202410)',
                ],
                'changed_properties_count' => 2,
                'sort_order' => 6,
            ],
        ];

        foreach ($featured as $item) {
            $hash = AuditLog::computeEntryHash([
                'bumdes_code' => $bumdesCode,
                'log_code' => $item['log_code'],
                'logged_date' => $item['logged_date'],
                'logged_time' => $item['logged_time'],
                'actor_name' => $item['actor_name'],
                'action_category' => $item['action_category'],
                'object_ref' => $item['object_ref'],
                'summary_plain' => $item['summary_plain'],
            ], $prevHash);

            $records[] = [
                'bumdes_code' => $bumdesCode,
                'log_code' => $item['log_code'],
                'logged_date' => $item['logged_date'],
                'logged_time' => $item['logged_time'],
                'actor_key' => $item['actor_key'],
                'actor_name' => $item['actor_name'],
                'actor_role' => $item['actor_role'],
                'actor_initials' => $item['actor_initials'],
                'actor_ip' => $item['actor_ip'],
                'action_category' => $item['action_category'],
                'action_label' => $item['action_label'],
                'object_ref' => $item['object_ref'],
                'unit_key' => $item['unit_key'],
                'unit_name' => $item['unit_name'],
                'summary_html' => $item['summary_html'],
                'summary_plain' => $item['summary_plain'],
                'reason_note' => $item['reason_note'],
                'previous_state' => json_encode($item['previous_state'], JSON_UNESCAPED_UNICODE),
                'new_state' => json_encode($item['new_state'], JSON_UNESCAPED_UNICODE),
                'changed_properties_count' => $item['changed_properties_count'],
                'previous_hash' => $prevHash,
                'sha256_hash' => $hash,
                'merkle_root' => '#MTR-2024-Q4-019',
                'sort_order' => $item['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $prevHash = $hash;
        }

        // Generate 836 entri historis tambahan sehingga:
        // - Total Aktivitas = 842 (6 + 836)
        // - Aktivitas Hari Ini (2024-10-24) = 28 (3 featured + 25 tambahan)
        // - Koreksi Data (update) = 14 (1 featured + 13 tambahan)
        // - Pembatalan (void) = 3 (1 featured + 2 tambahan)
        $actors = [
            ['key' => 'siti', 'name' => 'Siti Aminah', 'role' => 'Kasir Unit', 'init' => 'SA', 'ip' => '182.253.114.99'],
            ['key' => 'hartono', 'name' => 'Bpk. Hartono', 'role' => 'Pengelola', 'init' => 'BH', 'ip' => '182.253.114.28'],
            ['key' => 'bambang', 'name' => 'Bambang S.', 'role' => 'Direktur', 'init' => 'BS', 'ip' => '182.253.114.12'],
            ['key' => 'system', 'name' => 'Sistem Otomatis', 'role' => 'Ledger Engine', 'init' => 'SYS', 'ip' => '127.0.0.1'],
        ];

        $units = [
            ['key' => 'pam', 'name' => 'PAM Tirta Mandiri', 'prefix' => 'TRT'],
            ['key' => 'sembako', 'name' => 'Toko Sembako Desa', 'prefix' => 'SMK'],
            ['key' => 'wisata', 'name' => 'Wisata Sumber Air', 'prefix' => 'WST'],
            ['key' => 'pengeringan', 'name' => 'Unit Pengeringan Gabah', 'prefix' => 'GBH'],
        ];

        for ($i = 1; $i <= 836; $i++) {
            // 25 entri pertama di tanggal 2024-10-24 -> total hari ini = 28
            if ($i <= 25) {
                $dateStr = '2024-10-24';
            } elseif ($i <= 220) {
                $day = 18 + (($i - 26) % 5); // 18 - 22 Okt 2024 (dalam 7 hari terakhir)
                $dateStr = sprintf('2024-10-%02d', $day);
            } elseif ($i <= 650) {
                $day = 1 + (($i - 221) % 17); // 1 - 17 Okt 2024 (dalam 30 hari terakhir)
                $dateStr = sprintf('2024-10-%02d', $day);
            } else {
                $day = 1 + (($i - 651) % 28); // September 2024
                $dateStr = sprintf('2024-09-%02d', $day);
            }

            $timeStr = sprintf('%02d:%02d:%02d', 7 + ($i % 11), ($i * 7) % 60, ($i * 11) % 60);
            $seq = str_pad((string) (884 - $i > 0 ? 884 - $i : $i), 4, '0', STR_PAD_LEFT);
            $dateCompact = str_replace('-', '', substr($dateStr, 5));
            $logCode = "LOG-2024-{$dateCompact}-{$seq}-{$i}";

            $unit = $units[$i % count($units)];
            $actor = $actors[$i % count($actors)];

            // 13 entri update -> total Koreksi Data = 14 (termasuk 2 di hari ini untuk pintasan "Koreksi Hari Ini")
            // 2 entri void -> total Pembatalan (Void) = 3
            if (in_array($i, [2, 14, 30, 55, 80, 110, 145, 190, 240, 310, 400, 520, 680], true)) {
                $category = 'update';
                $label = 'Koreksi Data';
                $actor = $actors[1]; // Bpk. Hartono
                $oldNom = number_format(500000 + ($i * 15000), 0, ',', '.');
                $newNom = number_format(550000 + ($i * 15000), 0, ',', '.');
                $summaryPlain = "Koreksi nominal transaksi {$unit['name']} dari Rp {$oldNom} menjadi Rp {$newNom}";
                $summaryHtml = "Koreksi nominal transaksi {$unit['name']} dari <span class='line-through text-outline'>Rp {$oldNom}</span> menjadi <span class='font-body-semibold text-primary'>Rp {$newNom}</span>";
                $reason = 'Penyesuaian selisih pencatatan bukti kas fisik terverifikasi pengelola.';
                $prevState = ['Nominal Awal' => "Rp {$oldNom}", 'Status' => 'Posted'];
                $newState = ['Nominal Terkoreksi' => "Rp {$newNom}", 'Status' => 'Posted (Terkoreksi)'];
            } elseif (in_array($i, [8, 95], true)) {
                $category = 'void';
                $label = 'Pembatalan (Void)';
                $actor = $actors[2]; // Bambang S.
                $nom = number_format(325000 + ($i * 10000), 0, ',', '.');
                $summaryPlain = "Pembatalan transaksi {$unit['name']} sebesar Rp {$nom}";
                $summaryHtml = "Pembatalan transaksi {$unit['name']} sebesar Rp {$nom}";
                $reason = 'Pembatalan nota transaksi atas persetujuan Direktur BUMDes disertai jurnal pembalik.';
                $prevState = ['Nominal' => "Rp {$nom}", 'Status' => 'Aktif'];
                $newState = ['Nominal' => 'Rp 0 (Void)', 'Status' => 'Dibatalkan'];
            } else {
                $category = 'create';
                $label = 'Pemasukan Baru';
                $nom = number_format(750000 + (($i % 25) * 50000), 0, ',', '.');
                $summaryPlain = "Pencatatan penerimaan operasional {$unit['name']} (Nominal: Rp {$nom})";
                $summaryHtml = $summaryPlain;
                $reason = 'Otomatis posting jurnal berpasangan SAK-ETAP setelah validasi kasir.';
                $prevState = ['Status' => 'Draft Kasir', 'Nominal' => '-'];
                $newState = ['Status' => 'Terverifikasi & Terposting', 'Nominal' => "Rp {$nom}"];
            }

            $objRef = sprintf('#TRX-%s-%s-%03d', $unit['prefix'], str_replace('-', '', $dateStr), ($i % 99) + 1);

            $hash = AuditLog::computeEntryHash([
                'bumdes_code' => $bumdesCode,
                'log_code' => $logCode,
                'logged_date' => $dateStr,
                'logged_time' => $timeStr,
                'actor_name' => $actor['name'],
                'action_category' => $category,
                'object_ref' => $objRef,
                'summary_plain' => $summaryPlain,
            ], $prevHash);

            $records[] = [
                'bumdes_code' => $bumdesCode,
                'log_code' => $logCode,
                'logged_date' => $dateStr,
                'logged_time' => $timeStr,
                'actor_key' => $actor['key'],
                'actor_name' => $actor['name'],
                'actor_role' => $actor['role'],
                'actor_initials' => $actor['init'],
                'actor_ip' => $actor['ip'],
                'action_category' => $category,
                'action_label' => $label,
                'object_ref' => $objRef,
                'unit_key' => $unit['key'],
                'unit_name' => $unit['name'],
                'summary_html' => $summaryHtml,
                'summary_plain' => $summaryPlain,
                'reason_note' => $reason,
                'previous_state' => json_encode($prevState, JSON_UNESCAPED_UNICODE),
                'new_state' => json_encode($newState, JSON_UNESCAPED_UNICODE),
                'changed_properties_count' => 1,
                'previous_hash' => $prevHash,
                'sha256_hash' => $hash,
                'merkle_root' => '#MTR-2024-Q4-019',
                'sort_order' => 10 + $i,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $prevHash = $hash;
        }

        foreach (array_chunk($records, 200) as $chunk) {
            DB::table('audit_logs')->insert($chunk);
        }
    }
}
