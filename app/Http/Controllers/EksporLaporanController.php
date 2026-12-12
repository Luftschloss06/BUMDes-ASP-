<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EksporLaporanController extends Controller
{
    use UnduhanXlsx;
    /**
     * Katalog dokumen laporan yang dapat diekspor.
     */
    private function reportCatalog(): array
    {
        return [
            'laba_rugi' => [
                'key' => 'laba_rugi',
                'title' => 'Laporan Laba Rugi Komprehensif',
                'badge' => 'SAK-ETAP',
                'badge_class' => 'bg-surface-container text-primary',
                'description' => 'Ringkasan agregat pendapatan usaha, beban pokok, operasional, dan laba bersih final BUMDes.',
                'preview_title' => 'LAPORAN LABA RUGI KOMPREHENSIF',
                'file_prefix' => 'Laporan_Laba_Rugi',
            ],
            'buku_kas' => [
                'key' => 'buku_kas',
                'title' => 'Laporan Transaksi Rinci & Buku Kas Harian',
                'badge' => 'Buku Besar',
                'badge_class' => 'bg-surface-container-high text-on-surface-variant',
                'description' => 'Log arus mutasi kas fisik, penerimaan tunai, pengeluaran logistik, dan rekap bank per transaksi.',
                'preview_title' => 'LAPORAN BUKU KAS HARIAN & TRANSAKSI RINCI',
                'file_prefix' => 'Laporan_Buku_Kas_Harian',
            ],
            'tunggakan_pam' => [
                'key' => 'tunggakan_pam',
                'title' => 'Rekapitulasi Tagihan & Tunggakan PAM Air',
                'badge' => 'Unit PAM',
                'badge_class' => 'bg-surface-container-high text-on-surface-variant',
                'description' => 'Daftar meteran pelanggan, klasifikasi umur piutang dusun, status bayar kuitansi, denda.',
                'preview_title' => 'REKAPITULASI TAGIHAN & PIUTANG AIR PAM',
                'file_prefix' => 'Rekap_Tagihan_PAM',
            ],
            'jurnal_otomatis' => [
                'key' => 'jurnal_otomatis',
                'title' => 'Laporan Jurnal Otomatis Berpasangan',
                'badge' => 'Debet / Kredit',
                'badge_class' => 'bg-surface-container-high text-on-surface-variant',
                'description' => 'Rekonsiliasi kode akun akuntansi berpasangan yang tersimpan dalam riwayat audit internal.',
                'preview_title' => 'LAPORAN JURNAL OTOMATIS BERPASANGAN',
                'file_prefix' => 'Jurnal_Akuntansi_Otomatis',
            ],
            'deviden_pades' => [
                'key' => 'deviden_pades',
                'title' => 'Rekapitulasi Alokasi Deviden PADes (Musdes)',
                'badge' => 'Khusus Pemdes',
                'badge_class' => 'bg-tertiary-container text-on-tertiary',
                'description' => 'Kalkulasi porsi Pendapatan Asli Desa, cadangan modal, dana sosial, dan apresiasi pegawai BUMDes.',
                'preview_title' => 'REKAPITULASI PEMBAGIAN DEVIDEN PADES',
                'file_prefix' => 'Alokasi_Deviden_PADes',
            ],
        ];
    }

    /**
     * Halaman utama Ekspor Laporan Keuangan & Operasional.
     */
    public function index(Request $request): View
    {
        Carbon::setLocale('id');

        $context = $this->context($request);
        $report = $this->buildReport($context['report_type'], $context['unit'], $context['period']);

        return view('laporan.ekspor', [
            'reportOptions' => $this->reportCatalog(),
            'unitOptions' => $context['unit_options'],
            'periodeOptions' => $context['period_options'],
            'selectedReport' => $context['report_type'],
            'selectedUnit' => $context['unit'],
            'selectedPeriod' => $context['period'],
            'lembaga' => $this->lembaga(),
            'signatories' => $this->signatories(),
            'preview' => $this->previewPayload($report, $context),
        ]);
    }

    /**
     * Pratinjau dinamis (AJAX) agar angka lembar A4 selalu mengikuti data riil.
     */
    public function preview(Request $request): JsonResponse
    {
        Carbon::setLocale('id');

        $context = $this->context($request);
        $report = $this->buildReport($context['report_type'], $context['unit'], $context['period']);

        return response()->json($this->previewPayload($report, $context));
    }

    /**
     * Mengunduh dokumen: CSV/Excel kompatibel atau lembar cetak PDF resmi.
     */
    public function download(Request $request)
    {
        Carbon::setLocale('id');

        $validated = $request->validate([
            'report_type' => ['required', 'in:laba_rugi,buku_kas,tunggakan_pam,jurnal_otomatis,deviden_pades'],
            'unit' => ['required', 'string', 'max:60'],
            'periode' => ['required', 'string', 'max:40'],
            'format' => ['required', 'in:pdf,xlsx'],
            'include_signatories' => ['nullable', 'boolean'],
            'include_hash' => ['nullable', 'boolean'],
        ]);

        $context = $this->context($request);
        $report = $this->buildReport($context['report_type'], $context['unit'], $context['period']);
        $filename = $report['filename']($validated['format'] === 'pdf' ? 'pdf' : 'xlsx');

        if ($validated['format'] === 'xlsx') {
            if ($this->bisaUnduhXlsx()) {
                return $this->unduhXlsx($this->susunWorkbookLaporan($report), $filename);
            }

            return $this->streamCsv($report, $report['filename']('csv'));
        }

        return view('laporan.ekspor_print', [
            'title' => $report['preview_title'],
            'report' => $report,
            'lembaga' => $this->lembaga(),
            'signatories' => $this->signatories(),
            'includeSignatories' => (bool) ($validated['include_signatories'] ?? true),
            'includeHash' => (bool) ($validated['include_hash'] ?? true),
            'auditHash' => $report['hash'],
            'generatedAt' => now()->translatedFormat('d M Y, H:i') . ' WIB',
        ]);
    }

    /**
     * Menyusun konteks laporan: unit, periode, dan katalog terpilih.
     */
    private function context(Request $request): array
    {
        $unitOptions = $this->unitOptions();
        $periodOptions = $this->periodOptions();

        $catalog = $this->reportCatalog();

        $reportType = (string) $request->input('report_type', $request->input('report', 'laba_rugi'));
        if (! array_key_exists($reportType, $catalog)) {
            $reportType = 'laba_rugi';
        }

        $unit = (string) $request->input('unit', 'all');
        if (! array_key_exists($unit, $unitOptions)) {
            $unit = 'all';
        }

        $period = (string) $request->input('periode', 'semua');
        if (! array_key_exists($period, $periodOptions)) {
            $period = array_key_first($periodOptions);
        }

        return [
            'report_type' => $reportType,
            'unit' => $unit,
            'period' => $period,
            'unit_options' => $unitOptions,
            'period_options' => $periodOptions,
            'unit_label' => $unitOptions[$unit],
            'period_label' => $periodOptions[$period],
            'range' => $this->periodRange($period),
        ];
    }

    /**
     * Opsi unit usaha dari tabel riil (termasuk status nonaktif).
     */
    private function unitOptions(): array
    {
        $options = ['all' => 'Semua Unit Usaha (Konsolidasi)'];

        foreach (DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->orderBy('id')->get(['id', 'nama_unit', 'kategori', 'status']) as $unit) {
            $suffix = $unit->status === 'aktif' ? '' : ' — Nonaktif';
            $options[(string) $unit->id] = $unit->nama_unit . ' (' . $unit->kategori . ')' . $suffix;
        }

        return $options;
    }

    /**
     * Opsi periode dari bulan transaksi & tagihan riil, plus tahun buku.
     */
    private function periodOptions(): array
    {
        $months = DB::table('transaksi_keuangans')
            ->where('bumdes_code', Tenant::code())
            ->pluck('tanggal_transaksi')
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m'))
            ->merge(DB::table('tagihan_layanans')->where('bumdes_code', Tenant::code())->pluck('periode'))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $options = [];
        foreach ($months as $month) {
            $options[$month] = Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y');
        }

        $years = $months->map(fn ($month) => substr($month, 0, 4))->unique()->sortDesc();
        foreach ($years as $year) {
            $options['tahun-' . $year] = 'Tahun Buku ' . $year;
        }

        $options['semua'] = 'Semua Periode Tersedia';

        if ($options === ['semua' => 'Semua Periode Tersedia']) {
            $options = [now()->format('Y-m') => now()->translatedFormat('F Y')] + $options;
        }

        return $options;
    }

    /**
     * Rentang tanggal dari kode periode terpilih.
     */
    private function periodRange(string $period): array
    {
        if ($period === 'semua') {
            $dates = collect()
                ->merge(DB::table('transaksi_keuangans')->where('bumdes_code', Tenant::code())->pluck('tanggal_transaksi'))
                ->merge(DB::table('tagihan_layanans')->where('bumdes_code', Tenant::code())->pluck('created_at'))
                ->filter();

            $start = $dates->isNotEmpty() ? Carbon::parse($dates->min())->startOfDay() : now()->startOfMonth();
            $end = $dates->isNotEmpty() ? Carbon::parse($dates->max())->endOfDay() : now()->endOfMonth();

            return [
                'start' => $start,
                'end' => $end,
                'label' => 'Seluruh Periode (' . $start->translatedFormat('M Y') . ' – ' . $end->translatedFormat('M Y') . ')',
                'tag' => 'SemuaPeriode',
            ];
        }

        if (Str::startsWith($period, 'tahun-')) {
            $year = (int) Str::after($period, 'tahun-');
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = Carbon::create($year, 12, 31)->endOfDay();

            return [
                'start' => $start,
                'end' => $end,
                'label' => 'Tahun Buku ' . $year,
                'tag' => 'Tahun' . $year,
            ];
        }

        $month = Carbon::createFromFormat('!Y-m', $period);

        return [
            'start' => $month->copy()->startOfMonth(),
            'end' => $month->copy()->endOfMonth(),
            'label' => $month->translatedFormat('F Y'),
            'tag' => $month->translatedFormat('M') . $month->year,
        ];
    }

    /**
     * Data identitas lembaga dari profil BUMDes.
     */
    private function lembaga(): array
    {
        $profile = DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first();

        $wilayah = trim(implode(' • ', array_filter([
            $profile?->kabupaten ? 'Pemerintah ' . $profile->kabupaten : null,
            $profile?->kecamatan,
        ])));

        return [
            'nama' => $profile?->nama_bumdes ?: 'BUMDes Desa',
            'lokasi' => trim(implode(', ', array_filter([$profile?->kecamatan, $profile?->kabupaten]))) ?: 'Wilayah Desa',
            'desa' => strtoupper($profile?->nama_desa ?: 'DESA'),
            'kabupaten' => $wilayah ?: 'Pemerintah Desa',
            'sk' => 'SK Kemenkumham No. ' . ($profile?->nomor_ahu ?: '-') . ' • ' . ($profile?->alamat ?: ''),
            'standar' => 'SAK-ETAP & Permendesa 3/2021',
            'basis' => 'Accrual Basis',
        ];
    }

    /**
     * Tiga pihak penanda tangan dokumen (data pengguna & profil riil).
     */
    private function signatories(): array
    {
        $profile = DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first();

        $pengelola = $profile?->nama_pengelola ?: (auth()->user()?->name ?: 'Pengelola BUMDes');
        $direktur = $profile?->direktur_utama ?: 'Direktur BUMDes';
        $kades = DB::table('users')->where('role', 'pemdes')->value('name') ?: ('Pemerintah ' . ($profile?->nama_desa ?: 'Desa'));

        return [
            ['prefix' => 'Disiapkan Oleh,', 'role' => 'Pengelola BUMDes', 'name' => $pengelola],
            ['prefix' => 'Mengetahui,', 'role' => 'Direktur Utama', 'name' => $direktur],
            ['prefix' => 'Menyetujui,', 'role' => 'Kepala Desa', 'name' => $kades],
        ];
    }

    /**
     * Membangun isi dokumen berdasarkan jenis laporan, unit, dan periode.
     */
    private function buildReport(string $type, string $unit, string $period): array
    {
        $context = [
            'unit' => $unit,
            'period' => $period,
            'range' => $this->periodRange($period),
            'unit_label' => $this->unitOptions()[$unit],
            'period_label' => $this->periodOptions()[$period],
        ];

        $report = match ($type) {
            'buku_kas' => $this->buildBukuKas($context),
            'tunggakan_pam' => $this->buildTunggakan($context),
            'jurnal_otomatis' => $this->buildJurnal($context),
            'deviden_pades' => $this->buildDeviden($context),
            default => $this->buildLabaRugi($context),
        };

        $catalog = $this->reportCatalog()[$report['key']];
        $report['title'] = $catalog['title'];
        $report['preview_title'] = $catalog['preview_title'];
        $report['badge'] = $catalog['badge'];
        $report['file_prefix'] = $catalog['file_prefix'];
        $report['unit_label'] = $context['unit_label'];
        $report['period_label'] = $context['period_label'];
        $report['period_tag'] = $context['range']['tag'];
        $report['unit_tag'] = $unit === 'all' ? 'Konsolidasi' : 'Unit' . Str::studly(Str::limit(DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->where('id', (int) $unit)->value('nama_unit') ?: ('Unit ' . $unit), 24, ''));

        $report['hash'] = $this->auditHash($report);
        $entityTag = Str::studly(Str::limit($this->lembaga()['nama'], 40, ''));
        $report['filename'] = fn (string $ext) => $report['file_prefix'] . '_' . $report['unit_tag'] . '_' . $report['period_tag'] . '_' . $entityTag . '.' . $ext;

        return $report;
    }

    /**
     * Laporan Laba Rugi dari transaksi pendapatan & beban riil.
     */
    private function buildLabaRugi(array $context): array
    {
        $accounts = DB::table('akun_keuangans')
            ->where('bumdes_code', Tenant::code())
            ->orderByRaw("CASE WHEN jenis_arus = 'in' THEN 0 ELSE 1 END")
            ->orderBy('kode_akun')
            ->get(['kode_akun', 'nama_akun', 'jenis_arus', 'nama_akun_jurnal']);

        $totals = $this->transactionTotalsByAccount($context);

        $rows = [];
        $csvRows = [];
        $pendapatan = 0.0;
        $beban = 0.0;

        foreach ($accounts as $account) {
            $masuk = (float) ($totals[$account->kode_akun]['in'] ?? 0);
            $keluar = (float) ($totals[$account->kode_akun]['out'] ?? 0);
            $isIncomeAccount = $account->jenis_arus === 'in';

            // Baris pendapatan: akun aktif masuk, atau akun pendapatan tanpa mutasi.
            if ($masuk > 0 || ($keluar <= 0 && $isIncomeAccount)) {
                $pendapatan += $masuk;
                $rows[] = [
                    $account->kode_akun,
                    $account->nama_akun . ' — Pendapatan',
                    $this->rupiah($masuk),
                ];
                $csvRows[] = [$account->kode_akun, $account->nama_akun, 'Pendapatan', $masuk];
            }

            // Baris beban: akun aktif keluar, atau akun beban tanpa mutasi.
            if ($keluar > 0 || ($masuk <= 0 && ! $isIncomeAccount)) {
                $beban += $keluar;
                $rows[] = [
                    $account->kode_akun,
                    $account->nama_akun . ' — Beban',
                    $this->rupiah($keluar),
                ];
                $csvRows[] = [$account->kode_akun, $account->nama_akun, 'Beban', $keluar];
            }
        }

        $laba = $pendapatan - $beban;

        return [
            'key' => 'laba_rugi',
            'columns' => ['KODE REK', 'URAIAN AKUN', 'JUMLAH (RP)'],
            'rows' => $rows,
            'csv_rows' => $csvRows,
            'footer' => [
                ['', 'TOTAL PENDAPATAN OPERASIONAL', $this->rupiah($pendapatan)],
                ['', 'TOTAL BEBAN OPERASIONAL', $this->rupiah($beban)],
                ['', 'LABA BERSIH TAHUN BERJALAN', $this->rupiah($laba)],
            ],
            'csv_footer' => [
                ['', 'TOTAL PENDAPATAN OPERASIONAL', '', $pendapatan],
                ['', 'TOTAL BEBAN OPERASIONAL', '', $beban],
                ['', 'LABA BERSIH TAHUN BERJALAN', '', $laba],
            ],
            'summary' => [
                ['label' => 'Total Pendapatan Operasional', 'value' => $this->rupiah($pendapatan), 'class' => 'font-semibold text-primary'],
                ['label' => 'Beban Pokok & Operasional Usaha', 'value' => '(' . $this->rupiah($beban) . ')', 'class' => 'font-medium text-error'],
                ['label' => 'LABA BERSIH TAHUN BERJALAN', 'value' => $this->rupiah($laba), 'class' => 'text-primary font-bold', 'highlight' => true],
            ],
            'preview_rows' => $this->previewRows($rows, 5),
            'numeric' => ['pendapatan' => $pendapatan, 'beban' => $beban, 'laba' => $laba],
        ];
    }

    /**
     * Laporan Buku Kas dari transaksi keuangan riil.
     */
    private function buildBukuKas(array $context): array
    {
        $transactions = DB::table('transaksi_keuangans as t')
            ->leftJoin('unit_usahas as u', 'u.id', '=', 't.unit_usaha_id')
            ->leftJoin('akun_keuangans as a', 'a.id', '=', 't.akun_keuangan_id')
            ->where('t.bumdes_code', Tenant::code())
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$context['range']['start']->toDateString(), $context['range']['end']->toDateString()])
            ->when($context['unit'] !== 'all', fn ($query) => $query->where('t.unit_usaha_id', (int) $context['unit']))
            ->orderBy('t.tanggal_transaksi')
            ->orderBy('t.id')
            ->get([
                't.id',
                't.nomor_transaksi',
                't.tanggal_transaksi',
                't.jenis_arus',
                't.uraian',
                't.nominal',
                't.status',
                'u.nama_unit as nama_unit',
                'a.kode_akun',
                'a.nama_akun',
            ]);

        $rows = [];
        $csvRows = [];
        $masuk = 0.0;
        $keluar = 0.0;

        foreach ($transactions as $trx) {
            $isVoid = $trx->status === 'voided';
            $nominal = (float) $trx->nominal;

            if (! $isVoid) {
                if ($trx->jenis_arus === 'in') {
                    $masuk += $nominal;
                } else {
                    $keluar += $nominal;
                }
            }

            $tanggal = Carbon::parse($trx->tanggal_transaksi)->translatedFormat('d M Y');
            $uraian = $trx->uraian;
            $akun = ($trx->kode_akun ?: '-') . ' ' . ($trx->nama_akun ?: '');
            $status = $isVoid ? 'Dibatalkan (Void)' : 'Tervalidasi';
            $nominalTampil = $isVoid ? '-' : $this->rupiah($nominal);

            $rows[] = [
                $tanggal,
                $trx->nomor_transaksi,
                $uraian,
                $trx->nama_unit ?: '-',
                $akun,
                $trx->jenis_arus === 'in' ? $nominalTampil : '-',
                $trx->jenis_arus === 'out' ? $nominalTampil : '-',
                $status,
            ];
            $csvRows[] = [
                $tanggal,
                $trx->nomor_transaksi,
                $uraian,
                $trx->nama_unit ?: '-',
                $akun,
                (! $isVoid && $trx->jenis_arus === 'in') ? $nominal : 0,
                (! $isVoid && $trx->jenis_arus === 'out') ? $nominal : 0,
                $status,
            ];
        }

        $saldo = $masuk - $keluar;

        return [
            'key' => 'buku_kas',
            'columns' => ['TANGGAL', 'NO. TRANSAKSI', 'URAIAN', 'UNIT USAHA', 'AKUN COA', 'MASUK (RP)', 'KELUAR (RP)', 'STATUS'],
            'rows' => $rows,
            'csv_rows' => $csvRows,
            'footer' => [
                ['', '', 'TOTAL KAS MASUK', '', '', $this->rupiah($masuk), '', ''],
                ['', '', 'TOTAL KAS KELUAR', '', '', '', $this->rupiah($keluar), ''],
                ['', '', 'SALDO KAS PERIODE', '', '', $this->rupiah($saldo), '', ''],
            ],
            'csv_footer' => [
                ['', '', 'TOTAL KAS MASUK', '', '', $masuk, 0, ''],
                ['', '', 'TOTAL KAS KELUAR', '', '', 0, $keluar, ''],
                ['', '', 'SALDO KAS PERIODE', '', '', $saldo, 0, ''],
            ],
            'summary' => [
                ['label' => 'Total Kas Masuk', 'value' => $this->rupiah($masuk), 'class' => 'font-semibold text-primary'],
                ['label' => 'Total Kas Keluar', 'value' => '(' . $this->rupiah($keluar) . ')', 'class' => 'font-medium text-error'],
                ['label' => 'SALDO KAS PERIODE', 'value' => $this->rupiah($saldo), 'class' => 'text-primary font-bold', 'highlight' => true],
            ],
            'preview_rows' => $this->previewRows($rows, 5, [1, 2, 5], 6),
            'numeric' => ['masuk' => $masuk, 'keluar' => $keluar, 'saldo' => $saldo],
        ];
    }

    /**
     * Rekap tagihan PAM yang belum lunas dan telah jatuh tempo.
     */
    private function buildTunggakan(array $context): array
    {
        $tagihan = DB::table('tagihan_layanans as t')
            ->join('master_pelanggans as p', 'p.id', '=', 't.master_pelanggan_id')
            ->where('t.bumdes_code', Tenant::code())
            ->where('t.status', 'posted')
            ->whereNull('t.paid_at')
            ->whereDate('t.jatuh_tempo', '<', now()->toDateString())
            ->whereBetween('t.periode', [$context['range']['start']->format('Y-m'), $context['range']['end']->format('Y-m')])
            ->when($context['unit'] !== 'all', fn ($query) => $query->where('t.unit_usaha_id', (int) $context['unit']))
            ->orderBy('t.jatuh_tempo')
            ->orderBy('t.nomor_invoice')
            ->get([
                't.nomor_invoice',
                't.periode',
                't.total',
                't.denda',
                't.jatuh_tempo',
                'p.nama_pelanggan',
                'p.alamat_domisili',
            ]);

        $rows = [];
        $csvRows = [];
        $totalPokok = 0.0;
        $totalDenda = 0.0;
        $total = 0.0;

        foreach ($tagihan as $bill) {
            $pokok = (float) $bill->total - (float) $bill->denda;
            $denda = (float) $bill->denda;
            $nominal = (float) $bill->total;
            $hari = (int) Carbon::parse($bill->jatuh_tempo)->startOfDay()->diffInDays(now()->startOfDay());

            $totalPokok += $pokok;
            $totalDenda += $denda;
            $total += $nominal;

            $periode = Carbon::createFromFormat('!Y-m', $bill->periode)->translatedFormat('F Y');
            $jatuhTempo = Carbon::parse($bill->jatuh_tempo)->translatedFormat('d M Y');

            $rows[] = [
                $bill->nomor_invoice,
                $bill->nama_pelanggan,
                $bill->alamat_domisili ?: '-',
                $periode,
                $jatuhTempo,
                $hari . ' hari',
                $this->rupiah($pokok),
                $this->rupiah($denda),
                $this->rupiah($nominal),
            ];
            $csvRows[] = [
                $bill->nomor_invoice,
                $bill->nama_pelanggan,
                $bill->alamat_domisili ?: '-',
                $periode,
                $jatuhTempo,
                $hari,
                $pokok,
                $denda,
                $nominal,
            ];
        }

        return [
            'key' => 'tunggakan_pam',
            'columns' => ['NO. TAGIHAN', 'PELANGGAN', 'ALAMAT', 'PERIODE', 'JATUH TEMPO', 'TERLAMBAT', 'POKOK (RP)', 'DENDA (RP)', 'TOTAL (RP)'],
            'rows' => $rows,
            'csv_rows' => $csvRows,
            'footer' => [
                ['', '', '', '', '', 'TOTAL POKOK', $this->rupiah($totalPokok), '', ''],
                ['', '', '', '', '', 'TOTAL DENDA', '', $this->rupiah($totalDenda), ''],
                ['', '', '', '', '', 'TOTAL TUNGGAKAN', '', '', $this->rupiah($total)],
            ],
            'csv_footer' => [
                ['', '', '', '', '', 'TOTAL POKOK', $totalPokok, 0, 0],
                ['', '', '', '', '', 'TOTAL DENDA', 0, $totalDenda, 0],
                ['', '', '', '', '', 'TOTAL TUNGGAKAN', $totalPokok, $totalDenda, $total],
            ],
            'summary' => [
                ['label' => 'Jumlah Tagihan Tertunggak', 'value' => $tagihan->count() . ' Tagihan', 'class' => 'font-semibold text-primary'],
                ['label' => 'Total Denda Keterlambatan', 'value' => $this->rupiah($totalDenda), 'class' => 'font-medium text-error'],
                ['label' => 'TOTAL PIUTANG TERTUNGGAK', 'value' => $this->rupiah($total), 'class' => 'text-primary font-bold', 'highlight' => true],
            ],
            'preview_rows' => $this->previewRows($rows, 5, [0, 1, 8]),
            'numeric' => ['pokok' => $totalPokok, 'denda' => $totalDenda, 'total' => $total, 'count' => $tagihan->count()],
        ];
    }

    /**
     * Laporan jurnal double-entry dari catatan transaksi_jurnals.
     */
    private function buildJurnal(array $context): array
    {
        $journals = DB::table('transaksi_jurnals as j')
            ->join('transaksi_keuangans as t', 't.id', '=', 'j.transaksi_keuangan_id')
            ->where('j.bumdes_code', Tenant::code())
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$context['range']['start']->toDateString(), $context['range']['end']->toDateString()])
            ->when($context['unit'] !== 'all', fn ($query) => $query->where('t.unit_usaha_id', (int) $context['unit']))
            ->orderBy('t.tanggal_transaksi')
            ->orderBy('j.transaksi_keuangan_id')
            ->orderBy('j.urutan')
            ->get([
                't.tanggal_transaksi',
                't.nomor_transaksi',
                't.status',
                'j.kode_akun',
                'j.nama_akun',
                'j.debit',
                'j.kredit',
                'j.sub_keterangan',
            ]);

        $rows = [];
        $csvRows = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ($journals as $jurnal) {
            $isVoid = $jurnal->status === 'voided';
            $debit = (float) $jurnal->debit;
            $kredit = (float) $jurnal->kredit;

            if (! $isVoid) {
                $totalDebit += $debit;
                $totalKredit += $kredit;
            }

            $tanggal = Carbon::parse($jurnal->tanggal_transaksi)->translatedFormat('d M Y');
            $status = $isVoid ? 'Dibatalkan (Void)' : 'Tervalidasi';
            $debitTampil = $isVoid ? '-' : $this->rupiah($debit);
            $kreditTampil = $isVoid ? '-' : $this->rupiah($kredit);

            $rows[] = [
                $tanggal,
                $jurnal->nomor_transaksi,
                $jurnal->kode_akun,
                $jurnal->nama_akun . ($jurnal->sub_keterangan ? ' — ' . $jurnal->sub_keterangan : ''),
                $debitTampil,
                $kreditTampil,
                $status,
            ];
            $csvRows[] = [
                $tanggal,
                $jurnal->nomor_transaksi,
                $jurnal->kode_akun,
                $jurnal->nama_akun,
                $isVoid ? 0 : $debit,
                $isVoid ? 0 : $kredit,
                $status,
            ];
        }

        $seimbang = abs($totalDebit - $totalKredit) < 0.01;

        return [
            'key' => 'jurnal_otomatis',
            'columns' => ['TANGGAL', 'NO. TRANSAKSI', 'KODE AKUN', 'NAMA AKUN', 'DEBIT (RP)', 'KREDIT (RP)', 'STATUS'],
            'rows' => $rows,
            'csv_rows' => $csvRows,
            'footer' => [
                ['', '', '', 'TOTAL DEBIT', $this->rupiah($totalDebit), '', ''],
                ['', '', '', 'TOTAL KREDIT', '', $this->rupiah($totalKredit), ''],
                ['', '', '', 'STATUS KESEIMBANGAN', $seimbang ? 'Seimbang' : 'Selisih ' . $this->rupiah(abs($totalDebit - $totalKredit)), '', ''],
            ],
            'csv_footer' => [
                ['', '', '', 'TOTAL DEBIT', $totalDebit, 0, ''],
                ['', '', '', 'TOTAL KREDIT', 0, $totalKredit, ''],
                ['', '', '', 'STATUS KESEIMBANGAN', $seimbang ? 'Seimbang' : abs($totalDebit - $totalKredit), '', ''],
            ],
            'summary' => [
                ['label' => 'Total Debit', 'value' => $this->rupiah($totalDebit), 'class' => 'font-semibold text-primary'],
                ['label' => 'Total Kredit', 'value' => $this->rupiah($totalKredit), 'class' => 'font-semibold text-secondary'],
                ['label' => 'STATUS KESEIMBANGAN', 'value' => $seimbang ? 'Seimbang' : 'Selisih ' . $this->rupiah(abs($totalDebit - $totalKredit)), 'class' => $seimbang ? 'text-primary font-bold' : 'text-error font-bold', 'highlight' => true],
            ],
            'preview_rows' => $this->previewRows($rows, 5, [2, 3, 4], 5),
            'numeric' => ['debit' => $totalDebit, 'kredit' => $totalKredit, 'seimbang' => $seimbang],
        ];
    }

    /**
     * Alokasi deviden PADes dihitung dari laba bersih riil periode terpilih.
     */
    private function buildDeviden(array $context): array
    {
        $labaRugi = $this->buildLabaRugi($context);
        $laba = max(0.0, (float) $labaRugi['numeric']['laba']);

        $alokasi = [
            ['Pendapatan Asli Desa (PADes)', 30],
            ['Cadangan Modal BUMDes', 25],
            ['Dana Sosial & Pemberdayaan', 10],
            ['Pengembangan Modal Usaha', 25],
            ['Apresiasi Pegawai & Pengurus', 10],
        ];

        $rows = [];
        $csvRows = [];
        $total = 0.0;

        foreach ($alokasi as [$komponen, $persen]) {
            $nominal = round($laba * $persen / 100, 2);
            $total += $nominal;

            $rows[] = [$komponen, $persen . '%', $this->rupiah($nominal)];
            $csvRows[] = [$komponen, $persen . '%', $nominal];
        }

        return [
            'key' => 'deviden_pades',
            'columns' => ['KOMPONEN ALOKASI', 'PERSENTASE', 'NOMINAL (RP)'],
            'rows' => $rows,
            'csv_rows' => $csvRows,
            'footer' => [
                ['TOTAL ALOKASI DEVIVEN', '100%', $this->rupiah($total)],
            ],
            'csv_footer' => [
                ['TOTAL ALOKASI DEVIVEN', '100%', $total],
            ],
            'summary' => [
                ['label' => 'Laba Bersih Dasar Alokasi', 'value' => $this->rupiah($laba), 'class' => 'font-semibold text-primary'],
                ['label' => 'Porsi Pendapatan Asli Desa', 'value' => $this->rupiah($laba * 0.30), 'class' => 'font-semibold text-secondary'],
                ['label' => 'TOTAL ALOKASI DEVIVEN', 'value' => $this->rupiah($total), 'class' => 'text-primary font-bold', 'highlight' => true],
            ],
            'preview_rows' => $this->previewRows($rows, 5),
            'numeric' => ['laba' => $laba, 'total' => $total],
        ];
    }

    /**
     * Total nominal per akun COA dan jenis arus pada rentang & unit terpilih.
     *
     * @return array<string, array{in?: float, out?: float}>
     */
    private function transactionTotalsByAccount(array $context): array
    {
        $rows = DB::table('transaksi_keuangans as t')
            ->join('akun_keuangans as a', 'a.id', '=', 't.akun_keuangan_id')
            ->where('t.bumdes_code', Tenant::code())
            ->where('t.status', 'success')
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$context['range']['start']->toDateString(), $context['range']['end']->toDateString()])
            ->when($context['unit'] !== 'all', fn ($query) => $query->where('t.unit_usaha_id', (int) $context['unit']))
            ->groupBy('a.kode_akun', 't.jenis_arus')
            ->select('a.kode_akun', 't.jenis_arus', DB::raw('SUM(t.nominal) as total'))
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[$row->kode_akun][$row->jenis_arus] = (float) $row->total;
        }

        return $totals;
    }

    /**
     * Ambil beberapa baris untuk pratinjau mini-table.
     */
    private function previewRows(array $rows, int $limit, array $columns = [0, 1, 2], ?int $fallbackColumn = null): array
    {
        return collect($rows)->take($limit)->map(function (array $row) use ($columns, $fallbackColumn) {
            $amount = (string) ($row[$columns[2]] ?? '');
            if ($fallbackColumn !== null && in_array(trim($amount), ['', '-'], true)) {
                $amount = (string) ($row[$fallbackColumn] ?? '');
            }

            return [
                'code' => (string) ($row[$columns[0]] ?? ''),
                'label' => (string) ($row[$columns[1]] ?? ''),
                'amount' => $amount,
            ];
        })->values()->all();
    }

    /**
     * Payload JSON untuk pratinjau dokumen.
     */
    private function previewPayload(array $report, array $context): array
    {
        return [
            'title' => $report['preview_title'],
            'period_text' => 'Periode: ' . $context['period_label'] . ' (' . $context['unit_label'] . ')',
            'summary' => $report['summary'],
            'rows' => $report['preview_rows'],
            'meta' => [
                'filename_pdf' => ($report['filename'])('pdf'),
                'filename_xlsx' => ($report['filename'])('xlsx'),
                'hash' => $report['hash'],
                'generated_at' => now()->translatedFormat('d M Y, H:i') . ' WIB',
                'row_count' => count($report['rows']),
            ],
        ];
    }

    /**
     * Unduh CSV ber-BOM UTF-8 (kompatibel Excel).
     */
    /**
     * Susun workbook Excel (.xlsx) untuk laporan yang diekspor.
     */
    private function susunWorkbookLaporan(array $report): XlsxWriter
    {
        $columns = array_values($report['columns']);
        $kolomAngka = [];

        foreach ($columns as $index => $nama) {
            if (stripos($nama, '(RP)') !== false) {
                $kolomAngka[] = $index;
            }
        }

        $writer = (new XlsxWriter($report['file_prefix']))->setWidths($this->lebarKolom(count($columns)));
        $writer->addTitleRow($report['preview_title'], count($columns));
        $writer->addMetaRow('Lembaga', $this->lembaga()['nama'], count($columns));
        $writer->addMetaRow('Unit Usaha', $report['unit_label'], count($columns));
        $writer->addMetaRow('Periode', $report['period_label'], count($columns));
        $writer->addMetaRow('Kode Verifikasi Audit', $report['hash'], count($columns));
        $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($columns));
        $writer->addEmptyRow();
        $writer->addHeaderRow($columns);

        foreach ($report['csv_rows'] as $row) {
            $writer->addDataRow($row, $kolomAngka);
        }

        foreach ($report['csv_footer'] as $row) {
            $cells = [];

            foreach (array_values($row) as $index => $value) {
                $angka = in_array($index, $kolomAngka, true) && is_numeric($value);

                $cells[] = $angka
                    ? ['v' => (float) $value, 's' => XlsxWriter::STYLE_TOTAL_NUMBER]
                    : ['v' => (string) $value, 's' => XlsxWriter::STYLE_TOTAL_LABEL];
            }

            $writer->addRow($cells);
        }

        $writer->addEmptyRow();
        $writer->addNoteRow(
            'Jumlah baris data: ' . count($report['csv_rows']) . '. Dokumen dibentuk otomatis dari jurnal resmi BUMDes.',
            count($columns)
        );

        return $writer;
    }

    /**
     * Lebar kolom proporsional sederhana untuk laporan tabel.
     *
     * @return list<float>
     */
    private function lebarKolom(int $jumlah): array
    {
        $lebar = [22.0, 34.0, 20.0, 24.0, 26.0, 18.0, 18.0, 18.0, 18.0, 18.0, 18.0, 18.0];

        return array_slice(array_pad($lebar, $jumlah, 18.0), 0, $jumlah);
    }

    /**
     * Cadangan CSV bila ekstensi zip tidak tersedia.
     */
    private function streamCsv(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $put = fn (array $row) => fputcsv($out, $row, ';');

            $put([$this->lembaga()['nama']]);
            $put([$report['preview_title']]);
            $put(['Unit Usaha', $report['unit_label']]);
            $put(['Periode', $report['period_label']]);
            $put(['Jumlah Baris', count($report['rows'])]);
            $put(['Kode Verifikasi Audit', $report['hash']]);
            $put([]);

            $put($report['columns']);
            foreach ($report['csv_rows'] as $row) {
                $put($row);
            }
            foreach ($report['csv_footer'] as $row) {
                $put($row);
            }

            $put([]);
            $put(['Dicetak pada', now()->translatedFormat('d M Y H:i') . ' WIB']);

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Hash audit deterministik dari isi laporan.
     */
    private function auditHash(array $report): string
    {
        $payload = $report['key'] . '|' . $report['unit_label'] . '|' . $report['period_label'] . '|' . json_encode($report['csv_rows']);

        return strtoupper(substr(hash('sha256', $payload), 0, 16));
    }

    private function rupiah(float|int $value): string
    {
        $sign = $value < 0 ? '-' : '';

        return $sign . 'Rp ' . number_format(abs($value), 0, ',', '.');
    }
}
