<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanTransaksiRinciController extends Controller
{
    use UnduhanXlsx;

    public function index(Request $request)
    {
        return view('laporan.transaksi-rinci', $this->buildPayload($request));
    }

    public function eksporExcel(Request $request): BinaryFileResponse|StreamedResponse
    {
        $payload = $this->buildPayload($request, false);
        $baseName = 'Laporan_Transaksi_Rinci_BUMDes_' . now()->format('Ymd_His');

        $headers = [
            'No', 'Tanggal', 'Jam', 'No. Transaksi', 'Referensi Bukti',
            'Unit Usaha', 'Kode & Akun COA', 'Keterangan Rinci',
            'Pemasukan (Rp)', 'Pengeluaran (Rp)', 'Pencatat', 'Status Audit',
        ];

        if ($this->bisaUnduhXlsx()) {
            $writer = (new XlsxWriter('Transaksi Rinci'))->setWidths([6, 14, 12, 22, 22, 26, 34, 46, 18, 18, 22, 18]);
            $writer->addTitleRow('LAPORAN TRANSAKSI RINCI - ' . mb_strtoupper($payload['profileName']), count($headers));
            $writer->addMetaRow('Wilayah', $payload['profileLocation'], count($headers));
            $writer->addMetaRow('Periode', $payload['activePeriod']['range'] ?? '-', count($headers));
            $writer->addMetaRow('Unit Usaha', $payload['unitOptions'][$payload['selectedUnit']] ?? '-', count($headers));
            $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));
            $writer->addEmptyRow();
            $writer->addHeaderRow($headers);

            foreach ($payload['allTransactions'] as $index => $trx) {
                $writer->addDataRow([
                    $index + 1,
                    $trx['tanggal'],
                    $trx['jam'],
                    $trx['no_transaksi'],
                    $trx['bukti'],
                    $trx['unit_nama'],
                    $trx['coa_kode'] . ' ' . $trx['coa_nama'],
                    $trx['keterangan'],
                    (float) ($trx['pemasukan'] ?? 0),
                    (float) ($trx['pengeluaran'] ?? 0),
                    $trx['pencatat'],
                    $trx['status_label'],
                ], [0, 8, 9]);
            }

            $writer->addEmptyRow();
            $totalRow = $writer->rowCount() + 1;
            $writer->addRow([
                ['v' => 'TOTAL', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => (float) $payload['kpi']['pemasukan_valid'], 's' => XlsxWriter::STYLE_TOTAL_NUMBER],
                ['v' => (float) $payload['kpi']['pengeluaran_beban'], 's' => XlsxWriter::STYLE_TOTAL_NUMBER],
                ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
                ['v' => $payload['kpi']['entri_valid'] . ' entri valid', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
            ]);
            $writer->merge("A{$totalRow}:H{$totalRow}");

            return $this->unduhXlsx($writer, $baseName . '.xlsx');
        }

        return response()->streamDownload(function () use ($payload) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [
                'No', 'Tanggal', 'Jam', 'No. Transaksi', 'Referensi Bukti',
                'Unit Usaha', 'Kode & Akun COA', 'Keterangan Rinci',
                'Pemasukan (Rp)', 'Pengeluaran (Rp)', 'Pencatat', 'Status Audit',
            ], ';');

            foreach ($payload['allTransactions'] as $index => $trx) {
                fputcsv($file, [
                    $index + 1,
                    $trx['tanggal'],
                    $trx['jam'],
                    $trx['no_transaksi'],
                    $trx['bukti'],
                    $trx['unit_nama'],
                    $trx['coa_kode'] . ' ' . $trx['coa_nama'],
                    $trx['keterangan'],
                    $trx['pemasukan'] ?? 0,
                    $trx['pengeluaran'] ?? 0,
                    $trx['pencatat'],
                    $trx['status_label'],
                ], ';');
            }

            fclose($file);
        }, $baseName . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function buildPayload(Request $request, bool $paginate = true): array
    {
        Carbon::setLocale('id');
        $anchor = $this->anchorDate();
        $profile = DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first();
        $latestUpdatedAt = DB::table('transaksi_keuangans')->where('bumdes_code', Tenant::code())->max('updated_at');
        $periodMode = (string) $request->input('period_mode', 'bulanan');
        $periodMode = in_array($periodMode, ['harian', 'bulanan', 'khusus', 'tahunan'], true) ? $periodMode : 'bulanan';
        [$start, $end] = $this->periodRange($request, $periodMode, $anchor);

        $units = DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->orderBy('id')->get(['id', 'nama_unit', 'ikon']);
        $unitOptions = ['all' => 'Konsolidasi Semua Unit Usaha (' . $units->count() . ' Unit)'];
        foreach ($units as $unit) {
            $unitOptions[(string) $unit->id] = $unit->nama_unit;
        }

        $selectedUnit = (string) $request->input('unit', 'all');
        $selectedUnit = array_key_exists($selectedUnit, $unitOptions) ? $selectedUnit : 'all';
        $selectedJenis = (string) $request->input('jenis', 'all');
        $selectedJenis = in_array($selectedJenis, ['all', 'in', 'out'], true) ? $selectedJenis : 'all';

        $coaRows = DB::table('akun_keuangans')->where('bumdes_code', Tenant::code())->orderBy('kode_akun')->get(['kode_akun', 'nama_akun']);
        $coaOptions = ['all' => 'Semua Akun Buku Besar', '4-000' => '4-000 Akun Pendapatan Usaha', '5-000' => '5-000 Akun Beban & Operasional'];
        foreach ($coaRows as $coa) {
            $coaOptions[$coa->kode_akun] = $coa->kode_akun . ' ' . $coa->nama_akun;
        }
        $selectedCoa = (string) $request->input('coa', 'all');
        $selectedCoa = array_key_exists($selectedCoa, $coaOptions) ? $selectedCoa : 'all';
        $searchQuery = trim((string) $request->input('q', ''));

        $query = DB::table('transaksi_keuangans as t')
            ->leftJoin('unit_usahas as u', 'u.id', '=', 't.unit_usaha_id')
            ->leftJoin('akun_keuangans as a', 'a.id', '=', 't.akun_keuangan_id')
            ->where('t.bumdes_code', Tenant::code())
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$start->toDateString(), $end->toDateString()])
            ->when($selectedUnit !== 'all', fn ($query) => $query->where('t.unit_usaha_id', (int) $selectedUnit))
            ->when($selectedJenis !== 'all', fn ($query) => $query->where('t.jenis_arus', $selectedJenis))
            ->when($selectedCoa !== 'all', function ($query) use ($selectedCoa) {
                if (str_ends_with($selectedCoa, '-000')) {
                    return $query->where('a.kode_akun', 'like', substr($selectedCoa, 0, 1) . '-%');
                }

                return $query->where('a.kode_akun', $selectedCoa);
            })
            ->when($searchQuery !== '', function ($query) use ($searchQuery) {
                $like = '%' . $searchQuery . '%';
                return $query->where(function ($query) use ($like) {
                    $query->where('t.nomor_transaksi', 'like', $like)
                        ->orWhere('t.nomor_kuitansi', 'like', $like)
                        ->orWhere('t.nomor_jurnal', 'like', $like)
                        ->orWhere('t.uraian', 'like', $like)
                        ->orWhere('t.pencatat_nama', 'like', $like)
                        ->orWhere('u.nama_unit', 'like', $like)
                        ->orWhere('a.kode_akun', 'like', $like)
                        ->orWhere('a.nama_akun', 'like', $like);
                });
            })
            ->orderByDesc('t.tanggal_transaksi')
            ->orderByDesc('t.id');

        $rows = $query->get();
        $allTransactions = $rows->map(fn ($row) => $this->transactionRow($row))->all();
        $validRows = array_filter($allTransactions, fn ($row) => !$row['is_void']);
        $validIncome = array_sum(array_column(array_filter($validRows, fn ($row) => $row['arus'] === 'in'), 'pemasukan'));
        $validExpense = array_sum(array_column(array_filter($validRows, fn ($row) => $row['arus'] === 'out'), 'pengeluaran'));
        $validCount = count($validRows);
        $voidCount = count($allTransactions) - $validCount;
        $surplus = $validIncome - $validExpense;
        $margin = $validIncome > 0 ? ($surplus / $validIncome) * 100 : 0;
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 6;
        $totalRecords = count($allTransactions);
        $totalPages = max(1, (int) ceil($totalRecords / $perPage));
        $currentPage = min($page, $totalPages);
        $transactions = $paginate
            ? array_slice($allTransactions, ($currentPage - 1) * $perPage, $perPage)
            : $allTransactions;
        $pageIncome = array_sum(array_column(array_filter($transactions, fn ($row) => !$row['is_void'] && $row['arus'] === 'in'), 'pemasukan'));
        $pageExpense = array_sum(array_column(array_filter($transactions, fn ($row) => !$row['is_void'] && $row['arus'] === 'out'), 'pengeluaran'));

        return [
            'profileName' => $profile?->nama_bumdes ?: 'Profil BUMDes belum tersedia',
            'profileLocation' => trim(implode(', ', array_filter([$profile?->nama_desa, $profile?->kecamatan, $profile?->kabupaten]))) ?: 'Wilayah belum tersedia',
            'dataUpdatedAt' => $latestUpdatedAt ? Carbon::parse($latestUpdatedAt)->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum ada transaksi',
            'periodTabs' => $this->periodTabs($anchor),
            'periodMode' => $periodMode,
            'activePeriod' => $this->activePeriod($periodMode, $start, $end, $anchor),
            'unitOptions' => $unitOptions,
            'jenisOptions' => [
                'all' => 'Semua Arus (Pemasukan & Pengeluaran)',
                'in' => 'Pemasukan Saja (Kas Masuk)',
                'out' => 'Pengeluaran Saja (Beban Keluar)',
            ],
            'coaOptions' => $coaOptions,
            'selectedUnit' => $selectedUnit,
            'selectedJenis' => $selectedJenis,
            'selectedCoa' => $selectedCoa,
            'searchQuery' => $searchQuery,
            'transactions' => $transactions,
            'allTransactions' => $allTransactions,
            'subtotalPemasukan' => $pageIncome,
            'subtotalPengeluaran' => $pageExpense,
            'totalRecordsDisplay' => $totalRecords,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'kpi' => [
                'pemasukan_valid' => $validIncome,
                'pengeluaran_beban' => $validExpense,
                'surplus_bersih' => $surplus,
                'margin_persen' => 'Margin ' . number_format($margin, 1, ',', '.') . '%',
                'entri_valid' => $validCount,
                'entri_void' => $voidCount,
            ],
            'proporsiUnit' => $this->unitShares($start, $end, $selectedUnit),
            'verifikator' => $this->verifikators($profile),
        ];
    }

    private function anchorDate(): Carbon
    {
        $latest = DB::table('transaksi_keuangans')->where('bumdes_code', Tenant::code())->max('tanggal_transaksi');
        return $latest ? Carbon::parse($latest) : Carbon::now();
    }

    private function periodRange(Request $request, string $mode, Carbon $anchor): array
    {
        if ($mode === 'harian') {
            return [$anchor->copy()->startOfDay(), $anchor->copy()->endOfDay()];
        }

        if ($mode === 'tahunan') {
            return [$anchor->copy()->startOfYear(), $anchor->copy()->endOfYear()];
        }

        if ($mode === 'khusus' && $request->filled(['start_date', 'end_date'])) {
            try {
                $start = Carbon::parse((string) $request->input('start_date'))->startOfDay();
                $end = Carbon::parse((string) $request->input('end_date'))->endOfDay();
                if ($start->lte($end)) {
                    return [$start, $end];
                }
            } catch (\Throwable) {
                // Fallback to current month when custom dates are invalid.
            }
        }

        return [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth()];
    }

    private function periodTabs(Carbon $anchor): array
    {
        return [
            'harian' => ['label' => 'Harian', 'range' => $anchor->translatedFormat('d M Y') . ' – ' . $anchor->translatedFormat('d M Y')],
            'bulanan' => ['label' => 'Bulanan (' . $anchor->translatedFormat('M Y') . ')', 'range' => $anchor->copy()->startOfMonth()->translatedFormat('d M Y') . ' – ' . $anchor->copy()->endOfMonth()->translatedFormat('d M Y')],
            'khusus' => ['label' => 'Rentang Khusus', 'range' => 'Pilih tanggal'],
            'tahunan' => ['label' => 'Tahun ' . $anchor->year, 'range' => $anchor->copy()->startOfYear()->translatedFormat('d M Y') . ' – ' . $anchor->copy()->endOfYear()->translatedFormat('d M Y')],
        ];
    }

    private function activePeriod(string $mode, Carbon $start, Carbon $end, Carbon $anchor): array
    {
        return [
            'label' => $this->periodTabs($anchor)[$mode]['label'],
            'range' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'periode_text' => $start->isSameYear($end)
                ? ($start->isSameMonth($end) ? $start->translatedFormat('F Y') : $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d F Y'))
                : $start->translatedFormat('d F Y') . ' – ' . $end->translatedFormat('d F Y'),
        ];
    }

    private function transactionRow(object $row): array
    {
        $date = Carbon::parse($row->tanggal_transaksi);
        $void = $row->status === 'voided';
        return [
            'tanggal' => $date->translatedFormat('d M Y'),
            'jam' => $date->format('H:i') . ' WIB',
            'no_transaksi' => $row->nomor_transaksi,
            'bukti' => $row->nomor_kuitansi ?: ($row->nomor_jurnal ?: '-'),
            'unit_nama' => $row->nama_unit ?: 'Unit tidak tercatat',
            'unit_icon' => $row->ikon ?: 'store',
            'unit_badge_class' => $row->jenis_arus === 'in' ? 'bg-secondary-fixed text-on-secondary-fixed' : 'bg-tertiary-fixed text-on-tertiary-fixed',
            'coa_kode' => $row->kode_akun ?: '-',
            'coa_nama' => $row->nama_akun ?: 'Akun tidak tercatat',
            'coa_sub' => $row->jenis_arus === 'in' ? 'Pendapatan Usaha' : 'Beban Operasional',
            'keterangan' => $row->uraian,
            'arus' => $row->jenis_arus,
            'pemasukan' => $row->jenis_arus === 'in' ? (float) $row->nominal : null,
            'pengeluaran' => $row->jenis_arus === 'out' ? (float) $row->nominal : null,
            'pencatat' => $row->pencatat_nama ?: 'Sistem',
            'is_void' => $void,
            'status_label' => $void ? 'Dibatalkan (Void)' : 'Tervalidasi',
        ];
    }

    private function unitShares(Carbon $start, Carbon $end, string $selectedUnit): array
    {
        $rows = DB::table('transaksi_keuangans as t')
            ->join('unit_usahas as u', 'u.id', '=', 't.unit_usaha_id')
            ->where('t.bumdes_code', Tenant::code())
            ->where('t.status', 'success')
            ->where('t.jenis_arus', 'in')
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$start->toDateString(), $end->toDateString()])
            ->when($selectedUnit !== 'all', fn ($query) => $query->where('t.unit_usaha_id', (int) $selectedUnit))
            ->groupBy('u.id', 'u.nama_unit')
            ->select('u.nama_unit', DB::raw('SUM(t.nominal) as nominal'))
            ->orderByDesc('nominal')
            ->get();
        $total = (float) $rows->sum('nominal');
        $colors = ['text-primary', 'text-secondary', 'text-tertiary-fixed-dim', 'text-primary-fixed', 'text-outline'];
        return $rows->values()->map(function ($row, $index) use ($total, $colors) {
            return ['nama' => $row->nama_unit, 'persen' => $total > 0 ? round(((float) $row->nominal / $total) * 100) : 0, 'dot' => $colors[$index % count($colors)]];
        })->all();
    }

    private function verifikators(?object $profile): array
    {
        return [
            ['peran' => 'Disusun Oleh: Pengelola', 'icon' => 'draw', 'icon_class' => 'text-secondary', 'hash' => 'Data transaksi sah', 'hash_class' => 'text-secondary', 'nama' => auth()->user()?->name ?: ($profile?->nama_pengelola ?: 'Pengelola BUMDes'), 'jabatan' => $profile?->jabatan_pengelola ?: 'Pengelola BUMDes', 'waktu' => now()->translatedFormat('d M Y, H:i') . ' WIB'],
            ['peran' => 'Diperiksa: Direktur', 'icon' => 'approval', 'icon_class' => 'text-primary', 'hash' => 'Menunggu pemeriksaan', 'hash_class' => 'text-primary', 'nama' => $profile?->direktur_utama ?: 'Direktur BUMDes', 'jabatan' => 'Pemeriksaan laporan', 'waktu' => 'Tahap berikutnya'],
            ['peran' => 'Diketahui: Pemdes', 'icon' => 'domain_verification', 'icon_class' => 'text-tertiary', 'hash' => 'Menunggu pengesahan', 'hash_class' => 'text-tertiary', 'nama' => $profile?->nama_desa ?: 'Pemerintah Desa', 'jabatan' => 'Penasihat & pengawas', 'waktu' => 'Tahap akhir'],
        ];
    }
}
