<?php

namespace App\Http\Controllers;

use App\Models\JurnalOtomatis;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class JurnalOtomatisController extends Controller
{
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
     * Menampilkan halaman Monitoring Jurnal Otomatis (UC-11 Read-Only Audit View).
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
        $filename = 'Jurnal_Otomatis_SAK_ETAP_' . $activePeriod . '_' . now()->format('Ymd') . '.xlsx';

        if (class_exists(ZipArchive::class)) {
            $tempPath = tempnam(sys_get_temp_dir(), 'jurnal_xlsx_');
            $this->buildXlsxFile($tempPath, $journals);

            return response()->download($tempPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        // Fallback CSV jika ZipArchive tidak tersedia
        $csvName = str_replace('.xlsx', '.csv', $filename);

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

    /**
     * Menyusun workbook Excel OpenXML (.xlsx) dengan rincian Double-Entry Ledger.
     */
    private function buildXlsxFile(string $filePath, $journals): void
    {
        $rows = [
            [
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
            ],
        ];

        foreach ($journals as $jrn) {
            foreach ($jrn->details as $det) {
                $rows[] = [
                    $jrn->journal_number,
                    $jrn->formatted_date,
                    $jrn->journal_time,
                    $jrn->source_transaction_number,
                    $jrn->unit_usaha,
                    $jrn->description,
                    $det->account_code,
                    $det->account_name,
                    (string) $det->debit,
                    (string) $det->credit,
                    $jrn->status === 'REVERSED' ? 'Dibalikkan / Void' : 'Seimbang',
                    $jrn->short_audit_hash,
                ];
            }
        }

        $sheetRowsXml = '';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $styleAttr = $rowNum === 1 ? ' s="1"' : '';
            $sheetRowsXml .= "<row r=\"{$rowNum}\">";
            foreach ($row as $cIdx => $val) {
                $colLetter = chr(65 + $cIdx);
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetRowsXml .= "<c r=\"{$colLetter}{$rowNum}\" t=\"inlineStr\"{$styleAttr}><is><t>{$escaped}</t></is></c>";
            }
            $sheetRowsXml .= '</row>';
        }

        $zip = new ZipArchive();
        $zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Jurnal Otomatis SAK-ETAP" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E3527"/></patternFill></fill>
  </fills>
  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
  </cellXfs>
</styleSheet>');

        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <cols>
    <col min="1" max="1" width="22" customWidth="1"/>
    <col min="2" max="2" width="15" customWidth="1"/>
    <col min="3" max="3" width="14" customWidth="1"/>
    <col min="4" max="4" width="24" customWidth="1"/>
    <col min="5" max="5" width="24" customWidth="1"/>
    <col min="6" max="6" width="42" customWidth="1"/>
    <col min="7" max="7" width="13" customWidth="1"/>
    <col min="8" max="8" width="34" customWidth="1"/>
    <col min="9" max="9" width="16" customWidth="1"/>
    <col min="10" max="10" width="16" customWidth="1"/>
    <col min="11" max="11" width="18" customWidth="1"/>
    <col min="12" max="12" width="16" customWidth="1"/>
  </cols>
  <sheetData>' . $sheetRowsXml . '</sheetData>
</worksheet>');

        $zip->close();
    }
}
