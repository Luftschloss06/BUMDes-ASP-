<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Models\JurnalOtomatis;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JurnalOtomatisController extends Controller
{
    use UnduhanXlsx;
    /**
     * Daftar opsi periode laporan yang tersedia (diambil dari data riil).
     */
    private function availablePeriods(): array
    {
        $periods = JurnalOtomatis::query()
            ->select('period_code')
            ->distinct()
            ->orderByDesc('period_code')
            ->pluck('period_code')
            ->filter()
            ->values();

        $options = [];
        foreach ($periods as $code) {
            $label = $code;
            if (preg_match('/^(\d{4})-(\d{2})$/', (string) $code, $m)) {
                $label = Carbon::create((int) $m[1], (int) $m[2], 1)->translatedFormat('F Y');
            }
            $options[(string) $code] = $label;
        }

        if ($options === []) {
            $options[now()->format('Y-m')] = now()->translatedFormat('F Y');
        }

        $options['ALL'] = 'Semua Periode';

        return $options;
    }

    /**
     * Daftar opsi unit usaha BUMDes (diambil dari data riil).
     */
    private function availableUnits(): array
    {
        $units = JurnalOtomatis::query()
            ->select('unit_usaha')
            ->distinct()
            ->orderBy('unit_usaha')
            ->pluck('unit_usaha')
            ->filter()
            ->values();

        $options = ['ALL' => 'Semua Unit Usaha'];
        foreach ($units as $unit) {
            $options[(string) $unit] = (string) $unit;
        }

        return $options;
    }

    /**
     * Membangun base query terfilter berdasarkan periode dan unit usaha.
     */
    private function scopedBaseQuery(string $period, string $unit): Builder
    {
        $query = JurnalOtomatis::query();

        if ($period !== 'ALL') {
            $query->where('period_code', $period);
        }

        if ($unit !== 'ALL') {
            $query->where('unit_usaha', $unit);
        }

        return $query;
    }

    /**
     * Menampilkan halaman Monitoring Jurnal Otomatis (Read-Only Audit View).
     */
    public function index(Request $request): View
    {
        $periods = $this->availablePeriods();
        $units = $this->availableUnits();

        $activePeriod = (string) $request->query('period', array_key_first($periods));
        if (!array_key_exists($activePeriod, $periods)) {
            $activePeriod = array_key_first($periods);
        }

        $activeUnit = (string) $request->query('unit', 'ALL');
        if (!array_key_exists($activeUnit, $units)) {
            $activeUnit = 'ALL';
        }

        $activeStatus = strtoupper((string) $request->query('status', 'ALL'));
        if (!in_array($activeStatus, ['ALL', 'BALANCED', 'REVERSED'], true)) {
            $activeStatus = 'ALL';
        }

        $searchQuery = trim((string) $request->query('search', ''));
        $accountCodeFilter = trim((string) $request->query('account_code', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $baseQuery = $this->scopedBaseQuery($activePeriod, $activeUnit);

        // Ringkasan Neraca Saldo Jurnal
        $totalJournals = (clone $baseQuery)->count();
        $balancedCount = (clone $baseQuery)->where('status', 'BALANCED')->count();
        $reversedCount = (clone $baseQuery)->where('status', 'REVERSED')->count();
        $totalDebit = (int) (clone $baseQuery)->sum('total_debit');
        $totalCredit = (int) (clone $baseQuery)->sum('total_credit');
        $ledgerDifference = abs($totalDebit - $totalCredit);
        $isLedgerBalanced = ($ledgerDifference === 0);

        // Query tabel dengan rincian double-entry
        $tableQuery = (clone $baseQuery)
            ->with('details')
            ->orderBy('sort_order')
            ->orderByDesc('journal_date')
            ->orderByDesc('journal_time');

        if ($activeStatus !== 'ALL') {
            $tableQuery->where('status', $activeStatus);
        }

        if ($searchQuery !== '') {
            $tableQuery->where(function (Builder $q) use ($searchQuery) {
                $q->where('journal_number', 'like', "%{$searchQuery}%")
                    ->orWhere('source_transaction_number', 'like', "%{$searchQuery}%")
                    ->orWhere('description', 'like', "%{$searchQuery}%")
                    ->orWhere('sub_description', 'like', "%{$searchQuery}%")
                    ->orWhere('unit_usaha', 'like', "%{$searchQuery}%")
                    ->orWhereHas('details', function (Builder $dq) use ($searchQuery) {
                        $dq->where('account_code', 'like', "%{$searchQuery}%")
                            ->orWhere('account_name', 'like', "%{$searchQuery}%");
                    });
            });
        }

        if ($accountCodeFilter !== '') {
            $tableQuery->whereHas('details', function (Builder $dq) use ($accountCodeFilter) {
                $dq->where('account_code', 'like', "%{$accountCodeFilter}%");
            });
        }

        if ($dateFrom !== '') {
            $tableQuery->whereDate('journal_date', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $tableQuery->whereDate('journal_date', '<=', $dateTo);
        }

        $journals = $tableQuery->paginate(5)->withQueryString();
        $activePeriodLabel = $periods[$activePeriod];

        return view('jurnal-otomatis.index', compact(
            'journals',
            'periods',
            'units',
            'activePeriod',
            'activePeriodLabel',
            'activeUnit',
            'activeStatus',
            'searchQuery',
            'accountCodeFilter',
            'dateFrom',
            'dateTo',
            'totalJournals',
            'balancedCount',
            'reversedCount',
            'totalDebit',
            'totalCredit',
            'ledgerDifference',
            'isLedgerBalanced'
        ));
    }

    /**
     * Mengekspor Jurnal Otomatis (termasuk rincian akun Debit & Kredit) ke file Excel (.xlsx).
     */
    public function exportXlsx(Request $request): BinaryFileResponse|StreamedResponse
    {
        $activePeriod = (string) $request->query('period', 'ALL');
        $activeUnit = (string) $request->query('unit', 'ALL');
        $activeStatus = strtoupper((string) $request->query('status', 'ALL'));
        $searchQuery = trim((string) $request->query('search', ''));

        $query = $this->scopedBaseQuery($activePeriod, $activeUnit)
            ->with('details')
            ->orderBy('sort_order')
            ->orderByDesc('journal_date');

        if (in_array($activeStatus, ['BALANCED', 'REVERSED'], true)) {
            $query->where('status', $activeStatus);
        }

        if ($searchQuery !== '') {
            $query->where(function (Builder $q) use ($searchQuery) {
                $q->where('journal_number', 'like', "%{$searchQuery}%")
                    ->orWhere('source_transaction_number', 'like', "%{$searchQuery}%")
                    ->orWhere('description', 'like', "%{$searchQuery}%");
            });
        }

        $journals = $query->get();
        $baseName = 'Jurnal_Otomatis_SAK_ETAP_' . $activePeriod . '_' . now()->format('Ymd');

        if ($this->bisaUnduhXlsx()) {
            $headers = [
                'Nomor Jurnal',
                'Tanggal',
                'Waktu (WIB)',
                'No. Transaksi Sumber',
                'Unit Usaha',
                'Uraian Transaksi',
                'Kode Akun',
                'Nama Akun Standar SAK-ETAP',
                'Debit (Rp)',
                'Kredit (Rp)',
                'Status Jurnal',
                'Audit Hash',
            ];

            $writer = (new XlsxWriter('Jurnal Otomatis'))->setWidths([22, 15, 14, 24, 24, 42, 13, 34, 16, 16, 18, 16]);
            $writer->addTitleRow('JURNAL OTOMATIS SAK-ETAP', count($headers));
            $writer->addMetaRow('Periode', $activePeriod === 'ALL' ? 'Semua Periode' : $activePeriod, count($headers));
            $writer->addMetaRow('Unit Usaha', $activeUnit === 'ALL' ? 'Semua Unit Usaha' : $activeUnit, count($headers));
            $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));
            $writer->addMetaRow('Jumlah Jurnal', $journals->count() . ' jurnal', count($headers));
            $writer->addEmptyRow();
            $writer->addHeaderRow($headers);

            foreach ($journals as $jrn) {
                foreach ($jrn->details as $det) {
                    $writer->addDataRow([
                        $jrn->journal_number,
                        $jrn->formatted_date,
                        $jrn->journal_time,
                        $jrn->source_transaction_number,
                        $jrn->unit_usaha,
                        $jrn->description,
                        $det->account_code,
                        $det->account_name,
                        (float) $det->debit,
                        (float) $det->credit,
                        $jrn->status === 'REVERSED' ? 'Dibalikkan / Void' : 'Seimbang',
                        $jrn->short_audit_hash,
                    ], [8, 9]);
                }
            }

            return $this->unduhXlsx($writer, $baseName . '.xlsx');
        }

        // Fallback CSV jika ZipArchive tidak tersedia
        $csvName = $baseName . '.csv';

        return response()->streamDownload(function () use ($journals) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor Jurnal', 'Tanggal', 'Waktu', 'No. Transaksi Sumber', 'Unit Usaha', 'Keterangan', 'Kode Akun', 'Nama Akun', 'Debit', 'Kredit', 'Status', 'Audit Hash']);
            foreach ($journals as $jrn) {
                foreach ($jrn->details as $det) {
                    fputcsv($out, [
                        $jrn->journal_number,
                        $jrn->formatted_date,
                        $jrn->journal_time,
                        $jrn->source_transaction_number,
                        $jrn->unit_usaha,
                        $jrn->description,
                        $det->account_code,
                        $det->account_name,
                        $det->debit,
                        $det->credit,
                        $jrn->status === 'REVERSED' ? 'Dibalikkan / Void' : 'Seimbang',
                        $jrn->audit_hash,
                    ]);
                }
            }
            fclose($out);
        }, $csvName);
    }

    /**
     * Halaman Cetak PDF Resmi Laporan Jurnal Otomatis (SAK-ETAP / Audit Musdes & BPD).
     */
    public function printPdf(Request $request): View
    {
        $periods = $this->availablePeriods();
        $activePeriod = (string) $request->query('period', 'ALL');
        $activeUnit = (string) $request->query('unit', 'ALL');
        $activeStatus = strtoupper((string) $request->query('status', 'ALL'));

        $query = $this->scopedBaseQuery($activePeriod, $activeUnit)
            ->with('details')
            ->orderBy('sort_order')
            ->orderByDesc('journal_date');

        if (in_array($activeStatus, ['BALANCED', 'REVERSED'], true)) {
            $query->where('status', $activeStatus);
        }

        $journals = $query->get();
        $totalDebit = (int) $journals->sum('total_debit');
        $totalCredit = (int) $journals->sum('total_credit');
        $periodLabel = $periods[$activePeriod] ?? $activePeriod;

        return view('jurnal-otomatis.print', compact(
            'journals',
            'totalDebit',
            'totalCredit',
            'periodLabel',
            'activeUnit'
        ));
    }
}
