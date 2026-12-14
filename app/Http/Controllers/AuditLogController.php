<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Models\AuditLog;
use App\Models\UnitUsaha;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    use UnduhanXlsx;
    /**
     * Daftar parameter filter dropdown.
     */
    private function filterOptions(): array
    {
        $units = UnitUsaha::query()
            ->where('bumdes_kode', Tenant::code())
            ->orderBy('id')
            ->get(['id', 'nama_unit', 'status'])
            ->mapWithKeys(function (UnitUsaha $unit): array {
                $label = $unit->nama_unit . ($unit->status !== 'aktif' ? ' (nonaktif)' : '');

                return [(string) $unit->id => $label];
            })
            ->all();

        return [
            'dateRanges' => [
                '7d' => '7 Hari Terakhir',
                'today' => 'Hari Ini Saja',
                '30d' => '30 Hari Terakhir',
                'q4' => 'Triwulan Berjalan',
                'all' => 'Seluruh Siklus Audit',
            ],
            'users' => [
                'all' => 'Semua Pengguna & Sistem',
            ],
            'units' => ['all' => 'Semua Unit Usaha'] + $units,
            'actions' => [
                'all' => 'Semua Aksi Audit',
                'login' => 'Login Pengguna',
                'created' => 'Pembuatan Data (Entri Baru)',
                'updated' => 'Perubahan Data',
                'void' => 'Pembatalan Transaksi (Void)',
                'export' => 'Ekspor Laporan',
            ],
        ];
    }

    /**
     * Membangun query filter penelusuran audit.
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $query = AuditLog::query();

        $dateRange = (string) $request->query('date_range', 'all');
        if ($dateRange === 'today') {
            $query->whereDate('logged_date', now()->toDateString());
        } elseif ($dateRange === '7d') {
            $query->whereBetween('logged_date', [now()->subDays(6)->toDateString(), now()->toDateString()]);
        } elseif ($dateRange === '30d') {
            $query->whereBetween('logged_date', [now()->subDays(29)->toDateString(), now()->toDateString()]);
        } elseif ($dateRange === 'q4') {
            $query->whereBetween('logged_date', [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()]);
        }

        $userFilter = (string) $request->query('user', 'all');
        if ($userFilter !== 'all' && $userFilter !== '') {
            $query->where('actor_key', $userFilter);
        }

        $unitFilter = (string) $request->query('unit', 'all');
        if ($unitFilter !== 'all' && $unitFilter !== '') {
            $query->where('unit_key', $unitFilter);
        }

        $actionFilter = (string) $request->query('action', 'all');
        if ($actionFilter !== 'all' && $actionFilter !== '') {
            $query->where('action_category', $actionFilter);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('log_code', 'like', "%{$search}%")
                    ->orWhere('object_ref', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%")
                    ->orWhere('action_label', 'like', "%{$search}%")
                    ->orWhere('unit_name', 'like', "%{$search}%")
                    ->orWhere('summary_plain', 'like', "%{$search}%")
                    ->orWhere('reason_note', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('sort_order')
            ->orderByDesc('logged_date')
            ->orderByDesc('logged_time');
    }

    /**
     * Halaman Utama Audit Log & Jejak Aktivitas Sistem.
     */
    public function index(Request $request): View
    {
        $options = $this->filterOptions();

        // Ringkasan Metrik Keseluruhan (Top Summary Bar)
        $tenantBase = AuditLog::query();
        $totalLogs = (clone $tenantBase)->count();
        $todayLogs = (clone $tenantBase)->whereDate('logged_date', now()->toDateString())->count();
        $correctionLogs = (clone $tenantBase)->whereIn('action_category', ['updated', 'void', 'voided'])->count();
        $voidLogs = (clone $tenantBase)->where('action_category', 'void')->count();
        $correctionPercentage = $totalLogs > 0 ? number_format(($correctionLogs / $totalLogs) * 100, 2) : '0.00';

        // Query tabel terfilter dengan pagination 6 baris per halaman sesuai desain
        $logs = $this->buildFilteredQuery($request)->paginate(6)->withQueryString();

        $activeFilters = [
            'date_range' => (string) $request->query('date_range', '7d'),
            'user' => (string) $request->query('user', 'all'),
            'unit' => (string) $request->query('unit', 'all'),
            'action' => (string) $request->query('action', 'all'),
            'search' => trim((string) $request->query('search', '')),
        ];

        $pamUnit = UnitUsaha::query()
            ->where('bumdes_kode', Tenant::code())
            ->where('kategori', 'Air Bersih')
            ->orderBy('id')
            ->first();

        return view('audit.index', compact(
            'logs',
            'options',
            'activeFilters',
            'totalLogs',
            'todayLogs',
            'correctionLogs',
            'voidLogs',
            'correctionPercentage',
            'pamUnit'
        ));
    }

    /**
     * Validasi Rantai Hash Kriptografis SHA-256 (AJAX Endpoint).
     */
    public function verifyChain(): JsonResponse
    {
        $result = AuditLog::verifyChain();

        return response()->json([
            'valid' => $result['valid'],
            'total_checked' => $result['total_checked'],
            'broken_log_code' => $result['broken_log_code'],
            'message' => $result['valid']
                ? "Verifikasi Berhasil: Seluruh {$result['total_checked']} entri audit log utuh dan tidak ada yang diubah."
                : "Peringatan: Ditemukan data audit yang tidak sesuai pada entri {$result['broken_log_code']}. Silakan hubungi administrator.",
        ]);
    }

    /**
     * Ekspor Lembar CSV Audit Log lengkap dengan SHA-256 Hash.
     */
    public function exportCsv(Request $request): BinaryFileResponse|StreamedResponse
    {
        $logs = $this->buildFilteredQuery($request)->get();
        $baseName = 'Audit_Log_BUMDes_' . now()->format('Ymd_His');

        $headers = [
            'ID Log Audit',
            'Tanggal',
            'Waktu (WIB)',
            'Pengguna',
            'Peran',
            'Alamat IP',
            'Jenis Aktivitas',
            'Objek / Referensi',
            'Unit Usaha',
            'Ringkasan Mutasi',
            'Catatan / Alasan',
            'Kode Verifikasi',
            'Kode Akar Verifikasi',
        ];

        if ($this->bisaUnduhXlsx()) {
            $writer = (new XlsxWriter('Audit Log'))->setWidths([18, 14, 12, 24, 20, 16, 24, 26, 24, 46, 32, 30, 30]);
            $writer->addTitleRow('AUDIT LOG BUMDES', count($headers));
            $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));
            $writer->addMetaRow('Jumlah Baris', $logs->count() . ' catatan', count($headers));
            $writer->addEmptyRow();
            $writer->addHeaderRow($headers);

            foreach ($logs as $log) {
                $writer->addDataRow([
                    $log->log_code,
                    $log->formatted_date,
                    $log->logged_time,
                    $log->actor_name,
                    $log->actor_role,
                    $log->actor_ip,
                    $log->action_label,
                    $log->object_ref,
                    $log->unit_name,
                    $log->summary_plain,
                    $log->reason_note,
                    $log->sha256_hash,
                    $log->merkle_root,
                ]);
            }

            return $this->unduhXlsx($writer, $baseName . '.xlsx');
        }

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar terbuka rapi di Microsoft Excel
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'ID Log Audit',
                'Tanggal',
                'Waktu (WIB)',
                'Pengguna',
                'Peran',
                'Alamat IP',
                'Jenis Aktivitas',
                'Objek / Referensi',
                'Unit Usaha',
                'Ringkasan Mutasi',
                'Catatan / Alasan',
                'Kode Verifikasi',
                'Kode Akar Verifikasi',
            ]);

            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->log_code,
                    $log->formatted_date,
                    $log->logged_time,
                    $log->actor_name,
                    $log->actor_role,
                    $log->actor_ip,
                    $log->action_label,
                    $log->object_ref,
                    $log->unit_name,
                    $log->summary_plain,
                    $log->reason_note,
                    $log->sha256_hash,
                    $log->merkle_root,
                ]);
            }

            fclose($out);
        }, $baseName . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Arsip PDF Resmi Laporan Audit Log (Print-Ready View).
     */
    public function printPdf(Request $request): View
    {
        $logs = $this->buildFilteredQuery($request)->limit(200)->get();
        $totalAll = AuditLog::query()->count();
        $singleLog = null;

        return view('audit.print', compact('logs', 'totalAll', 'singleLog'));
    }

    /**
     * Cetak Bukti Audit Individual dari Modal Inspeksi Detail.
     */
    public function printProof(AuditLog $auditLog): View
    {
        $logs = collect([$auditLog]);
        $totalAll = AuditLog::query()->count();
        $singleLog = $auditLog;

        return view('audit.print', compact('logs', 'totalAll', 'singleLog'));
    }
}
