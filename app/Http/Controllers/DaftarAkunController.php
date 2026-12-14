<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Http\Requests\StoreDaftarAkunRequest;
use App\Http\Requests\UpdateDaftarAkunRequest;
use App\Models\Akun;
use App\Models\DaftarAkun;
use App\Support\AuditTrail;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DaftarAkunController extends Controller
{
    use UnduhanXlsx;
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

        $baseName = 'Daftar_Akun_SAK_ETAP_' . Tenant::code() . '_' . now()->format('Ymd');

        $headers = [
            'Kode Akun',
            'Nama Akun',
            'Kategori Akun',
            'Saldo Normal',
            'Penggunaan Jurnal',
            'Status',
            'Catatan / Deskripsi',
        ];

        if ($this->bisaUnduhXlsx()) {
            $writer = (new XlsxWriter('COA SAK-ETAP'))->setWidths([14, 38, 26, 16, 20, 14, 48]);
            $writer->addTitleRow('DAFTAR AKUN (CHART OF ACCOUNTS) SAK-ETAP', count($headers));
            $writer->addMetaRow('Kode BUMDes', Tenant::code(), count($headers));
            $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));
            $writer->addMetaRow('Jumlah Akun', $accounts->count() . ' akun', count($headers));
            $writer->addEmptyRow();
            $writer->addHeaderRow($headers);

            foreach ($accounts as $acc) {
                $writer->addDataRow([
                    $acc->code,
                    $acc->name,
                    $acc->sub_category,
                    $acc->normal_balance === 'DEBIT' ? 'Debit' : 'Kredit',
                    $acc->journal_usage_count . ' Transaksi',
                    $acc->status === 'AKTIF' ? 'Aktif' : 'Nonaktif',
                    (string) ($acc->description ?? ''),
                ]);
            }

            return $this->unduhXlsx($writer, $baseName . '.xlsx');
        }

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
        }, $baseName . '.csv');
    }
}
