<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDaftarAkunRequest;
use App\Http\Requests\UpdateDaftarAkunRequest;
use App\Models\Akun;
use App\Models\DaftarAkun;
use App\Support\AuditTrail;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class DaftarAkunController extends Controller
{
    /**
     * Menampilkan halaman Daftar Akun Keuangan (Chart of Accounts).
     */
    public function index(Request $request): View
    {
        $activeCategory = (string) $request->query('category', 'ALL');
        $activeStatus = strtoupper((string) $request->query('status', 'SEMUA'));
        $searchQuery = trim((string) $request->query('search', ''));

        $baseTenantQuery = DaftarAkun::query();

        // Statistik metrik utama
        $totalAccounts = (clone $baseTenantQuery)->count();
        $activeAccounts = (clone $baseTenantQuery)->where('status', 'AKTIF')->count();
        $inactiveAccounts = (clone $baseTenantQuery)->where('status', 'NONAKTIF')->count();
        $compliantCount = (clone $baseTenantQuery)->where('is_kemendesa_compliant', true)->count();
        $compliancePercentage = $totalAccounts > 0 ? (int) round(($compliantCount / $totalAccounts) * 100) : 100;

        // Hitungan per kategori tab
        $categoryCounts = [
            'ALL' => $totalAccounts,
            '1' => (clone $baseTenantQuery)->where('category', '1')->count(),
            '2' => (clone $baseTenantQuery)->where('category', '2')->count(),
            '3' => (clone $baseTenantQuery)->where('category', '3')->count(),
            '4' => (clone $baseTenantQuery)->where('category', '4')->count(),
            '5' => (clone $baseTenantQuery)->where('category', '5')->count(),
        ];

        // Query filter tabel
        $filteredQuery = DaftarAkun::query()
            ->orderBy('sort_order')
            ->orderBy('code');

        if (in_array($activeCategory, ['1', '2', '3', '4', '5'], true)) {
            $filteredQuery->where('category', $activeCategory);
        } else {
            $activeCategory = 'ALL';
        }

        if (in_array($activeStatus, ['AKTIF', 'NONAKTIF'], true)) {
            $filteredQuery->where('status', $activeStatus);
        } else {
            $activeStatus = 'SEMUA';
        }

        if ($searchQuery !== '') {
            $filteredQuery->where(function ($q) use ($searchQuery) {
                $q->where('code', 'like', "%{$searchQuery}%")
                    ->orWhere('name', 'like', "%{$searchQuery}%")
                    ->orWhere('sub_category', 'like', "%{$searchQuery}%")
                    ->orWhere('description', 'like', "%{$searchQuery}%");
            });
        }

        $accounts = $filteredQuery->paginate(7)->withQueryString();
        $bumdesCode = Tenant::code();

        return view('akun.index', compact(
            'accounts',
            'bumdesCode',
            'totalAccounts',
            'activeAccounts',
            'inactiveAccounts',
            'compliancePercentage',
            'categoryCounts',
            'activeCategory',
            'activeStatus',
            'searchQuery'
        ));
    }

    /**
     * Menyimpan akun baru ke Bagan Akun BUMDes.
     */
    public function store(StoreDaftarAkunRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $code = preg_replace('/[^0-9]/', '', $validated['full_code']);
        $category = (int) $validated['category'];

        $akun = Akun::create([
            'bumdes_id' => Tenant::requireId(),
            'kategori_akun_id' => $category,
            'kode_akun' => $code,
            'nama_akun' => $validated['name'],
            'akun_kas' => false,
            'status' => strtolower($validated['status']) === 'aktif' ? 'aktif' : 'nonaktif',
        ]);

        AuditTrail::created('akun', $akun->akun_id, [
            'kode_akun' => $akun->kode_akun,
            'nama_akun' => $akun->nama_akun,
            'kategori_akun_id' => $akun->kategori_akun_id,
            'status' => $akun->status,
        ]);

        return redirect()
            ->route('daftar-akun.index')
            ->with('toast_message', "Akun {$akun->kode_akun} - {$akun->nama_akun} berhasil disimpan!");
    }

    /**
     * Memperbarui informasi akun yang sudah ada.
     */
    public function update(UpdateDaftarAkunRequest $request, DaftarAkun $daftarAkun): RedirectResponse
    {
        $validated = $request->validated();
        $akun = Akun::query()->findOrFail($daftarAkun->id);

        $category = (int) $validated['category'];
        $kode = preg_replace('/[^0-9]/', '', $validated['full_code']);

        $before = $akun->only(['kode_akun', 'nama_akun', 'kategori_akun_id', 'status']);

        $akun->update([
            'kategori_akun_id' => $category,
            'kode_akun' => $kode,
            'nama_akun' => $validated['name'],
            'status' => strtolower($validated['status']) === 'aktif' ? 'aktif' : 'nonaktif',
        ]);

        AuditTrail::updated('akun', $akun->akun_id, $before, [
            'kode_akun' => $akun->kode_akun,
            'nama_akun' => $akun->nama_akun,
            'kategori_akun_id' => $akun->kategori_akun_id,
            'status' => $akun->status,
        ]);

        return redirect()
            ->route('daftar-akun.index', request()->only(['category', 'status', 'search', 'page']))
            ->with('toast_message', "Akun {$akun->kode_akun} - {$akun->nama_akun} berhasil diperbarui!");
    }

    /**
     * Mengubah status Aktif <-> Nonaktif (Kebijakan Anti-Hard Delete).
     */
    public function toggleStatus(DaftarAkun $daftarAkun): RedirectResponse
    {
        if ((bool) $daftarAkun->is_system_locked) {
            return redirect()
                ->back()
                ->with('toast_message', "Akun {$daftarAkun->code} terkunci sistem (Akun Standar Inti) dan tidak dapat dinonaktifkan.");
        }

        $akun = Akun::query()->findOrFail($daftarAkun->id);
        $nextStatus = strtoupper((string) $daftarAkun->status) === 'AKTIF' ? 'nonaktif' : 'aktif';
        $before = $akun->only(['kode_akun', 'nama_akun', 'status']);

        $akun->update(['status' => $nextStatus]);

        AuditTrail::updated('akun', $akun->akun_id, $before, [
            'kode_akun' => $akun->kode_akun,
            'nama_akun' => $akun->nama_akun,
            'status' => $akun->status,
        ]);

        $message = $nextStatus === 'aktif'
            ? "Akun {$akun->kode_akun} diaktifkan kembali."
            : "Akun {$akun->kode_akun} dinonaktifkan (Arsip SAK-ETAP).";

        return redirect()
            ->back()
            ->with('toast_message', $message);
    }

    /**
     * Mengekspor Bagan Akun SAK-ETAP ke file .xlsx (Excel OpenXML).
     */
    public function export(): BinaryFileResponse|StreamedResponse
    {
        $accounts = DaftarAkun::query()
            ->orderBy('code')
            ->get();

        $filename = 'Daftar_Akun_SAK_ETAP_' . Tenant::code() . '_' . now()->format('Ymd') . '.xlsx';

        if (class_exists(ZipArchive::class)) {
            $tempPath = tempnam(sys_get_temp_dir(), 'coa_xlsx_');
            $this->buildSimpleXlsx($tempPath, $accounts);

            return response()->download($tempPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        // Fallback CSV jika ekstensi ZipArchive tidak tersedia
        $csvFilename = str_replace('.xlsx', '.csv', $filename);

        return response()->streamDownload(function () use ($accounts) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode Akun', 'Nama Akun', 'Kategori', 'Saldo Normal', 'Penggunaan Jurnal', 'Status', 'Deskripsi']);
            foreach ($accounts as $acc) {
                fputcsv($out, [
                    $acc->code,
                    $acc->name,
                    $acc->sub_category,
                    $acc->normal_balance,
                    $acc->journal_usage_count,
                    $acc->status,
                    $acc->description,
                ]);
            }
            fclose($out);
        }, $csvFilename);
    }

    /**
     * Membuat file .xlsx standar OpenXML tanpa dependensi eksternal tambahan.
     */
    private function buildSimpleXlsx(string $filePath, $accounts): void
    {
        $rows = [
            ['Kode Akun', 'Nama Akun', 'Kategori Akun', 'Saldo Normal', 'Penggunaan Jurnal', 'Status', 'Catatan / Deskripsi'],
        ];

        foreach ($accounts as $acc) {
            $rows[] = [
                $acc->code,
                $acc->name,
                $acc->sub_category,
                $acc->normal_balance === 'DEBIT' ? 'Debit' : 'Kredit',
                $acc->journal_usage_count . ' Transaksi',
                $acc->status === 'AKTIF' ? 'Aktif' : 'Nonaktif',
                (string) ($acc->description ?? ''),
            ];
        }

        $sheetRowsXml = '';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $styleAttr = $rowNum === 1 ? ' s="1"' : '';
            $sheetRowsXml .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $val) {
                $colLetter = chr(65 + $cIdx);
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetRowsXml .= '<c r="' . $colLetter . $rowNum . '" t="inlineStr"' . $styleAttr . '><is><t>' . $escaped . '</t></is></c>';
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
    <sheet name="COA SAK-ETAP" sheetId="1" r:id="rId1"/>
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
    <col min="1" max="1" width="14" customWidth="1"/>
    <col min="2" max="2" width="38" customWidth="1"/>
    <col min="3" max="3" width="26" customWidth="1"/>
    <col min="4" max="4" width="16" customWidth="1"/>
    <col min="5" max="5" width="20" customWidth="1"/>
    <col min="6" max="6" width="14" customWidth="1"/>
    <col min="7" max="7" width="48" customWidth="1"/>
  </cols>
  <sheetData>' . $sheetRowsXml . '</sheetData>
</worksheet>');

        $zip->close();
    }
}
