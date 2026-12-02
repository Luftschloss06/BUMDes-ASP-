<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Database\Seeders\AuditLogSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    private string $tenantCode = 'TMS-5301-PROV';

    /**
     * Memastikan dataset awal Audit Log terisi jika tabel masih kosong.
     */
    private function ensureBaselineSeeded(): void
    {
        if (AuditLog::forTenant($this->tenantCode)->count() === 0) {
            (new AuditLogSeeder())->run();
        }
    }

    /**
     * Daftar parameter filter dropdown UC14.
     */
    private function filterOptions(): array
    {
        return [
            'dateRanges' => [
                '7d' => '7 Hari Terakhir (18 - 24 Okt 2024)',
                'today' => 'Hari Ini Saja (24 Okt 2024)',
                '30d' => '30 Hari Terakhir (Bulan Berjalan)',
                'q4' => 'Triwulan IV (Okt - Des 2024)',
                'all' => 'Seluruh Siklus Audit',
            ],
            'users' => [
                'all' => 'Semua Pengguna & Sistem',
                'hartono' => 'Bpk. Hartono (Pengelola BUMDes)',
                'siti' => 'Siti Aminah (Kasir PAM Tirta)',
                'bambang' => 'Bambang S. (Direktur BUMDes)',
                'system' => 'Sistem Otomatis (Cron Engine)',
            ],
            'units' => [
                'all' => 'Semua Unit Usaha',
                'pam' => 'PAM Tirta Mandiri',
                'sembako' => 'Toko Sembako Desa',
                'wisata' => 'Wisata Sumber Mata Air',
                'pengeringan' => 'Unit Pengeringan Gabah',
                'holding' => 'Pusat / Induk Holding',
            ],
            'actions' => [
                'all' => 'Semua Aksi Audit',
                'create' => 'Pembuatan Transaksi (Entri Baru)',
                'update' => 'Perubahan / Koreksi Nominal',
                'void' => 'Pembatalan Transaksi (Void)',
                'coa' => 'Modifikasi Akun (COA)',
                'config' => 'Perubahan Konfigurasi Sistem',
            ],
        ];
    }

    /**
     * Membangun query filter penelusuran audit (UC14).
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $query = AuditLog::forTenant($this->tenantCode);

        $dateRange = (string) $request->query('date_range', 'all');
        if ($dateRange === 'today') {
            $query->whereDate('logged_date', '2024-10-24');
        } elseif ($dateRange === '7d') {
            $query->whereBetween('logged_date', ['2024-10-18', '2024-10-24']);
        } elseif ($dateRange === '30d') {
            $query->whereBetween('logged_date', ['2024-09-25', '2024-10-24']);
        } elseif ($dateRange === 'q4') {
            $query->whereBetween('logged_date', ['2024-10-01', '2024-12-31']);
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
     * Halaman Utama Audit Log & Jejak Aktivitas Sistem (UC-12 & UC-14).
     */
    public function index(Request $request): View
    {
        $this->ensureBaselineSeeded();

        $options = $this->filterOptions();

        // Ringkasan Metrik Keseluruhan (Top Summary Bar)
        $tenantBase = AuditLog::forTenant($this->tenantCode);
        $totalLogs = (clone $tenantBase)->count();
        $todayLogs = (clone $tenantBase)->whereDate('logged_date', '2024-10-24')->count();
        $correctionLogs = (clone $tenantBase)->where('action_category', 'update')->count();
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

        return view('audit.index', compact(
            'logs',
            'options',
            'activeFilters',
            'totalLogs',
            'todayLogs',
            'correctionLogs',
            'voidLogs',
            'correctionPercentage'
        ));
    }

    /**
     * Validasi Rantai Hash Kriptografis SHA-256 (AJAX Endpoint).
     */
    public function verifyChain(): JsonResponse
    {
        $this->ensureBaselineSeeded();

        $result = AuditLog::verifyChain($this->tenantCode);

        return response()->json([
            'valid' => $result['valid'],
            'total_checked' => $result['total_checked'],
            'broken_log_code' => $result['broken_log_code'],
            'message' => $result['valid']
                ? "Verifikasi Berhasil: Seluruh {$result['total_checked']} entri audit log terverifikasi utuh tanpa adanya modifikasi hash kriptografis!"
                : "Peringatan Integritas: Ditemukan ketidaksesuaian rantai hash pada entri {$result['broken_log_code']}.",
        ]);
    }

    /**
     * Ekspor Lembar CSV Audit Log lengkap dengan SHA-256 Hash.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->ensureBaselineSeeded();

        $logs = $this->buildFilteredQuery($request)->get();
        $filename = 'Audit_Log_Immutable_BUMDes_' . now()->format('Ymd_His') . '.csv';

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
                'SHA-256 Hash',
                'Merkle Tree Root',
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
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Arsip PDF Resmi Laporan Audit Log (Print-Ready View).
     */
    public function printPdf(Request $request): View
    {
        $this->ensureBaselineSeeded();

        $logs = $this->buildFilteredQuery($request)->limit(200)->get();
        $totalAll = AuditLog::forTenant($this->tenantCode)->count();
        $singleLog = null;

        return view('audit.print', compact('logs', 'totalAll', 'singleLog'));
    }

    /**
     * Cetak Bukti Audit Individual dari Modal Inspeksi Detail.
     */
    public function printProof(AuditLog $auditLog): View
    {
        $logs = collect([$auditLog]);
        $totalAll = AuditLog::forTenant($this->tenantCode)->count();
        $singleLog = $auditLog;

        return view('audit.print', compact('logs', 'totalAll', 'singleLog'));
    }
}
