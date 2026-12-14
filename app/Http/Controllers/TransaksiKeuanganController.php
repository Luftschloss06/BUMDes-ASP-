<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Models\AkunKeuangan;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use App\Services\TransaksiService;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TransaksiKeuanganController extends Controller
{
    use UnduhanXlsx;
    public function index(Request $request): View
    {
        $unitUsahas = UnitUsaha::where('status_aktif', true)->orderBy('id')->get();
        $akunKeuangans = AkunKeuangan::orderBy('kode_akun')->get();

        // Jangkar periode mengikuti tanggal transaksi terakhir yang benar-benar ada.
        Carbon::setLocale('id');
        $anchorDate = $this->anchorDate();
        $anchorMonth = $anchorDate->copy()->startOfMonth();

        [$query, $selectedUnit] = $this->filteredQuery($request, $anchorDate, $unitUsahas);

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50])) {
            $perPage = 10;
        }

        $transaksis = $query->paginate($perPage)->withQueryString();

        // Statistik ringkasan
        $dbIn = (float) TransaksiKeuangan::where('status', 'success')->where('jenis_arus', 'in')->sum('nominal');
        $dbOut = (float) TransaksiKeuangan::where('status', 'success')->where('jenis_arus', 'out')->sum('nominal');
        $totalCount = TransaksiKeuangan::count();
        $voidedCount = TransaksiKeuangan::where('status', 'voided')->count();

        $summary = [
            'total_pemasukan' => $dbIn,
            'total_pengeluaran' => $dbOut,
            'saldo_bersih' => $dbIn - $dbOut,
            'rasio_beban' => $dbIn > 0 ? round(($dbOut / $dbIn) * 100, 1) : 0.0,
            'total_entri' => $totalCount,
            'total_dibatalkan' => $voidedCount,
        ];

        $distribusiRows = TransaksiKeuangan::query()
            ->join('unit_usahas', 'unit_usahas.id', '=', 'transaksi_keuangans.unit_usaha_id')
            ->where('transaksi_keuangans.status', 'success')
            ->where('transaksi_keuangans.jenis_arus', 'in')
            ->whereYear('transaksi_keuangans.tanggal_transaksi', $anchorMonth->year)
            ->whereMonth('transaksi_keuangans.tanggal_transaksi', $anchorMonth->month)
            ->select('unit_usahas.nama_unit', DB::raw('SUM(transaksi_keuangans.nominal) as nominal'))
            ->groupBy('unit_usahas.nama_unit')
            ->orderByDesc('nominal')
            ->get();

        $distribusiTotal = (float) $distribusiRows->sum('nominal');
        $distribusiPalette = [
            ['bar' => 'bg-primary', 'text' => 'text-primary'],
            ['bar' => 'bg-secondary', 'text' => 'text-secondary'],
            ['bar' => 'bg-tertiary', 'text' => 'text-tertiary'],
        ];
        $distribusiUnit = $distribusiRows->take(3)->values()->map(function ($row, $index) use ($distribusiTotal, $distribusiPalette) {
            $color = $distribusiPalette[$index % count($distribusiPalette)];
            $persen = $distribusiTotal > 0 ? round(((float) $row->nominal / $distribusiTotal) * 100, 1) : 0;

            return [
                'nama' => $row->nama_unit,
                'persen' => $persen,
                'nominal' => 'Rp ' . number_format(((float) $row->nominal) / 1000000, 1, ',', '.') . 'Jt',
                'bar' => $color['bar'],
                'text' => $color['text'],
            ];
        })->all();

        $latestMonthLabel = $anchorMonth->copy()->translatedFormat('F Y');
        $anchorEndOfMonth = $anchorMonth->copy()->endOfMonth();
        $tutupBukuLabel = $anchorEndOfMonth->isPast()
            ? $anchorEndOfMonth->translatedFormat('d M Y') . ' (periode data terakhir)'
            : $anchorEndOfMonth->translatedFormat('d M Y') . ' (' . $anchorEndOfMonth->diffInDays(now()) . ' hari lagi)';

        return view('transaksi-keuangan.index', compact(
            'transaksis',
            'unitUsahas',
            'akunKeuangans',
            'selectedUnit',
            'summary',
            'distribusiUnit',
            'latestMonthLabel',
            'tutupBukuLabel',
            'perPage'
        ));
    }

    public function store(Request $request, TransaksiService $service): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'unit_usaha_id' => ['required', 'exists:unit_usahas,id'],
            'akun_keuangan_id' => ['required', 'exists:akun_keuangans,id'],
            'jenis_arus' => ['required', 'in:in,out'],
            'uraian' => ['required', 'string', 'max:500'],
            'nominal' => ['required', 'numeric', 'min:100'],
            'pencatat_nama' => ['nullable', 'string', 'max:100'],
            'pencatat_jabatan' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $service->catat([
                'tanggal' => Carbon::parse($validated['tanggal_transaksi'])->toDateString(),
                'unit_usaha_id' => (int) $validated['unit_usaha_id'],
                'akun_id' => (int) $validated['akun_keuangan_id'],
                'jenis' => $validated['jenis_arus'],
                'jumlah' => (float) $validated['nominal'],
                'keterangan' => $validated['uraian'],
            ]);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $service->pesanError($e));
        }

        return redirect()
            ->route('transaksi-keuangan.index')
            ->with('success', 'Transaksi baru berhasil dicatat dan diverifikasi ke dalam Buku Kas Besar.');
    }

    public function update(Request $request, TransaksiKeuangan $transaksi, TransaksiService $service): RedirectResponse
    {
        if ($transaksi->status !== 'success') {
            return redirect()
                ->route('transaksi-keuangan.index')
                ->with('error', 'Transaksi yang sudah dibatalkan bersifat permanen dan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'unit_usaha_id' => ['required', 'exists:unit_usahas,id'],
            'akun_keuangan_id' => ['required', 'exists:akun_keuangans,id'],
            'jenis_arus' => ['required', 'in:in,out'],
            'uraian' => ['required', 'string', 'max:500'],
            'nominal' => ['required', 'numeric', 'min:100'],
        ]);

        try {
            $newId = $service->koreksi((int) $transaksi->id, [
                'unit_usaha_id' => (int) $validated['unit_usaha_id'],
                'akun_id' => (int) $validated['akun_keuangan_id'],
                'jenis' => $validated['jenis_arus'],
                'jumlah' => (float) $validated['nominal'],
                'keterangan' => $validated['uraian'],
                'tanggal' => $transaksi->tanggal_transaksi?->toDateString(),
            ]);
            $nomorBaru = DB::table('transaksi')->where('transaksi_id', $newId)->value('nomor_transaksi');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $service->pesanError($e));
        }

        return redirect()
            ->route('transaksi-keuangan.show', $nomorBaru ?? $transaksi->nomor_transaksi)
            ->with('success', "Transaksi {$transaksi->nomor_transaksi} telah dikoreksi: transaksi lama dibatalkan dan transaksi pengganti {$nomorBaru} dicatat.");
    }

    public function void(Request $request, TransaksiKeuangan $transaksi, TransaksiService $service): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        if ($transaksi->status !== 'success') {
            return redirect()
                ->route('transaksi-keuangan.index')
                ->with('error', 'Transaksi ini sudah berstatus dibatalkan.');
        }

        try {
            $service->batalkan((int) $transaksi->id, $validated['alasan_pembatalan']);
        } catch (Throwable $e) {
            return back()->with('error', $service->pesanError($e));
        }

        return redirect()
            ->route('transaksi-keuangan.index')
            ->with('success', "Transaksi {$transaksi->nomor_transaksi} telah dibatalkan dan tercatat di Audit Log.");
    }

    public function exportXls(Request $request): BinaryFileResponse|StreamedResponse
    {
        Carbon::setLocale('id');
        $unitUsahas = UnitUsaha::where('status_aktif', true)->orderBy('id')->get();
        $anchorDate = $this->anchorDate();
        [$query, $selectedUnit] = $this->filteredQuery($request, $anchorDate, $unitUsahas);
        $transaksis = $query->get();

        $periodeLabel = $this->periodeLabel($request, $anchorDate);
        $unitLabel = $selectedUnit?->nama_unit ?? 'Semua Unit Usaha';

        $baseName = 'Laporan_Transaksi_BUMDes_' . now()->format('Ymd_His');

        if ($this->bisaUnduhXlsx()) {
            $headers = [
                'No',
                'ID Transaksi',
                'Tanggal Transaksi',
                'Unit Usaha',
                'Jenis Arus',
                'Kode & Nama Akun',
                'Uraian / Keterangan',
                'Nominal (Rp)',
                'Pencatat',
                'Jabatan',
                'Status',
                'Catatan Pembatalan',
            ];

            $writer = (new XlsxWriter('Transaksi'))->setWidths([6, 22, 20, 26, 14, 38, 46, 16, 20, 22, 12, 30]);
            $writer->addTitleRow('LAPORAN TRANSAKSI KEUANGAN', count($headers));
            $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));
            $writer->addMetaRow('Periode', $periodeLabel, count($headers));
            $writer->addMetaRow('Unit Usaha', $unitLabel, count($headers));
            $writer->addMetaRow('Jumlah Transaksi', $transaksis->count() . ' transaksi', count($headers));
            $writer->addEmptyRow();
            $writer->addHeaderRow($headers);

            foreach ($transaksis as $index => $trx) {
                $writer->addDataRow([
                    $index + 1,
                    $trx->nomor_transaksi,
                    $trx->tanggal_transaksi->format('d M Y, H:i') . ' WIB',
                    $trx->unitUsaha->nama_unit ?? '-',
                    $trx->jenis_arus === 'in' ? 'Pemasukan' : 'Pengeluaran',
                    $trx->akunKeuangan->label_lengkap ?? '-',
                    $trx->uraian,
                    $trx->jenis_arus === 'in' ? (float) $trx->nominal : -1 * (float) $trx->nominal,
                    $trx->pencatat_nama,
                    $trx->pencatat_jabatan,
                    $trx->status === 'success' ? 'Selesai' : 'Dibatalkan',
                    $trx->alasan_pembatalan ?? '-',
                ], [0, 7]);
            }

            return $this->unduhXlsx($writer, $baseName . '.xlsx');
        }

        return response()->streamDownload(function () use ($transaksis, $periodeLabel, $unitLabel) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 agar terbaca rapi di Microsoft Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['LAPORAN TRANSAKSI KEUANGAN'], ';');
            fputcsv($handle, ['Periode', $periodeLabel], ';');
            fputcsv($handle, ['Unit Usaha', $unitLabel], ';');
            fputcsv($handle, [], ';');

            fputcsv($handle, [
                'No',
                'ID Transaksi',
                'Tanggal Transaksi',
                'Unit Usaha',
                'Jenis Arus',
                'Kode & Nama Akun',
                'Uraian / Keterangan',
                'Nominal (Rp)',
                'Pencatat',
                'Jabatan',
                'Status',
                'Catatan Pembatalan',
            ], ';');

            foreach ($transaksis as $index => $trx) {
                fputcsv($handle, [
                    $index + 1,
                    $trx->nomor_transaksi,
                    $trx->tanggal_transaksi->format('d M Y, H:i') . ' WIB',
                    $trx->unitUsaha->nama_unit ?? '-',
                    $trx->jenis_arus === 'in' ? 'Pemasukan' : 'Pengeluaran',
                    $trx->akunKeuangan->label_lengkap ?? '-',
                    $trx->uraian,
                    ($trx->jenis_arus === 'in' ? '' : '-') . (float) $trx->nominal,
                    $trx->pencatat_nama,
                    $trx->pencatat_jabatan,
                    $trx->status === 'success' ? 'Selesai' : 'Dibatalkan',
                    $trx->alasan_pembatalan ?? '-',
                ], ';');
            }

            fclose($handle);
        }, $baseName . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request): View
    {
        Carbon::setLocale('id');
        $unitUsahas = UnitUsaha::where('status_aktif', true)->orderBy('id')->get();
        $anchorDate = $this->anchorDate();
        [$query, $selectedUnit] = $this->filteredQuery($request, $anchorDate, $unitUsahas);

        $transaksis = $query->get();
        $periodeLabel = $this->periodeLabel($request, $anchorDate);
        $unitLabel = $selectedUnit?->nama_unit ?? 'Semua Unit Usaha';

        return view('transaksi-keuangan.export-pdf', compact('transaksis', 'periodeLabel', 'unitLabel'));
    }

    private function anchorDate(): Carbon
    {
        $latestTransactionDate = TransaksiKeuangan::max('tanggal_transaksi');

        return $latestTransactionDate
            ? Carbon::parse($latestTransactionDate)->startOfDay()
            : Carbon::now()->startOfDay();
    }

    /**
     * Query transaksi yang sudah menerapkan seluruh filter halaman daftar.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Builder, 1: ?UnitUsaha}
     */
    private function filteredQuery(Request $request, Carbon $anchorDate, $unitUsahas): array
    {
        $anchorMonth = $anchorDate->copy()->startOfMonth();

        $query = TransaksiKeuangan::with(['unitUsaha', 'akunKeuangan', 'auditLogs'])
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id');

        // Pencarian nomor transaksi atau uraian
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nomor_transaksi', 'like', "%{$search}%")
                  ->orWhere('uraian', 'like', "%{$search}%")
                  ->orWhere('pencatat_nama', 'like', "%{$search}%");
            });
        }

        // Filter Unit Usaha
        $selectedUnit = null;
        if ($request->filled('unit')) {
            $selectedUnit = $unitUsahas->firstWhere('kode_unit', $request->input('unit'));
            if ($selectedUnit) {
                $query->where('unit_usaha_id', $selectedUnit->id);
            }
        }

        // Filter Periode
        $periode = (string) $request->input('periode', 'all');
        if ($periode === 'today') {
            $query->whereDate('tanggal_transaksi', $anchorDate->toDateString());
        } elseif ($periode === '7days') {
            $query->where('tanggal_transaksi', '>=', $anchorDate->copy()->subDays(6)->startOfDay());
        } elseif ($periode === 'month') {
            $query->whereYear('tanggal_transaksi', $anchorMonth->year)
                  ->whereMonth('tanggal_transaksi', $anchorMonth->month);
        } elseif ($periode === 'custom' && $request->filled(['start_date', 'end_date'])) {
            $query->whereBetween('tanggal_transaksi', [
                Carbon::parse($request->input('start_date'))->startOfDay(),
                Carbon::parse($request->input('end_date'))->endOfDay(),
            ]);
        }

        // Filter Jenis Arus
        if ($request->filled('jenis_arus') && in_array($request->input('jenis_arus'), ['in', 'out'], true)) {
            $query->where('jenis_arus', $request->input('jenis_arus'));
        }

        // Filter Status
        if ($request->filled('status') && in_array($request->input('status'), ['success', 'voided'], true)) {
            $query->where('status', $request->input('status'));
        }

        return [$query, $selectedUnit];
    }

    private function periodeLabel(Request $request, Carbon $anchorDate): string
    {
        $anchorMonth = $anchorDate->copy()->startOfMonth();
        $periode = (string) $request->input('periode', 'all');

        return match ($periode) {
            'today' => $anchorDate->translatedFormat('d M Y'),
            '7days' => $anchorDate->copy()->subDays(6)->translatedFormat('d M Y') . ' - ' . $anchorDate->translatedFormat('d M Y'),
            'month' => $anchorMonth->translatedFormat('F Y'),
            'custom' => $request->filled(['start_date', 'end_date'])
                ? Carbon::parse($request->input('start_date'))->translatedFormat('d M Y') . ' - ' . Carbon::parse($request->input('end_date'))->translatedFormat('d M Y')
                : 'Semua Periode',
            default => 'Semua Periode',
        };
    }
}
