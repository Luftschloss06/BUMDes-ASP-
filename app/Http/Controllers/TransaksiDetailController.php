<?php

namespace App\Http\Controllers;

use App\Models\AkunKeuangan;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use App\Services\TransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class TransaksiDetailController extends Controller
{
    public function index(Request $request): View
    {
        $query = TransaksiKeuangan::with(['unitUsaha', 'akunKeuangan'])
            ->orderByDesc('tanggal_transaksi');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nomor_transaksi', 'like', "%{$search}%")
                  ->orWhere('uraian', 'like', "%{$search}%")
                  ->orWhere('pelanggan_nama', 'like', "%{$search}%");
            });
        }

        $transaksis = $query->paginate(10)->withQueryString();

        return view('transaksi-keuangan.index', compact('transaksis'));
    }

    public function show(string $nomorTransaksi): View
    {
        $transaksi = TransaksiKeuangan::with(['unitUsaha', 'akunKeuangan', 'jurnals', 'auditLogs'])
            ->where('nomor_transaksi', $nomorTransaksi)
            ->orWhere('id', $nomorTransaksi)
            ->firstOrFail();

        $unitUsahas = UnitUsaha::where('status_aktif', true)->orderBy('id')->get();
        $akunKeuangans = AkunKeuangan::orderBy('kode_akun')->get();

        return view('transaksi-keuangan.show', compact(
            'transaksi',
            'unitUsahas',
            'akunKeuangans'
        ));
    }

    public function update(Request $request, string $nomorTransaksi, TransaksiService $service): RedirectResponse
    {
        $transaksi = TransaksiKeuangan::with(['akunKeuangan', 'unitUsaha', 'jurnals'])
            ->where('nomor_transaksi', $nomorTransaksi)
            ->orWhere('id', $nomorTransaksi)
            ->firstOrFail();

        if ($transaksi->status === 'voided') {
            return redirect()
                ->route('transaksi-keuangan.show', $transaksi->nomor_transaksi)
                ->with('error', 'Transaksi yang telah dibatalkan (Voided) terkunci permanen dan tidak dapat dikoreksi.');
        }

        $validated = $request->validate([
            'unit_usaha_id' => ['required', 'exists:unit_usahas,id'],
            'akun_keuangan_id' => ['required', 'exists:akun_keuangans,id'],
            'metode_pembayaran' => ['required', 'string', 'max:120'],
            'pelanggan_nama' => ['nullable', 'string', 'max:150'],
            'nominal' => ['required', 'numeric', 'min:100'],
            'uraian' => ['required', 'string', 'max:1000'],
            'alasan_koreksi' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        try {
            $newId = $service->koreksi((int) $transaksi->id, [
                'unit_usaha_id' => (int) $validated['unit_usaha_id'],
                'akun_id' => (int) $validated['akun_keuangan_id'],
                'jenis' => $transaksi->jenis_arus,
                'jumlah' => (float) $validated['nominal'],
                'keterangan' => $validated['uraian'],
                'tanggal' => $transaksi->tanggal_transaksi?->toDateString(),
                'alasan' => $validated['alasan_koreksi'],
            ]);
            $nomorBaru = DB::table('transaksi')
                ->where('transaksi_id', $newId)
                ->value('nomor_transaksi');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $service->pesanError($e));
        }

        return redirect()
            ->route('transaksi-keuangan.show', $nomorBaru ?? $transaksi->nomor_transaksi)
            ->with('success', 'Koreksi transaksi berhasil disimpan. Transaksi lama dibatalkan dan transaksi pengganti telah dicatat di Audit Log.');
    }

    public function void(Request $request, string $nomorTransaksi, TransaksiService $service): RedirectResponse
    {
        $transaksi = TransaksiKeuangan::where('nomor_transaksi', $nomorTransaksi)
            ->orWhere('id', $nomorTransaksi)
            ->firstOrFail();

        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        if ($transaksi->status === 'voided') {
            return redirect()
                ->route('transaksi-keuangan.show', $transaksi->nomor_transaksi)
                ->with('error', 'Transaksi ini sudah berstatus dibatalkan (Void).');
        }

        try {
            $service->batalkan((int) $transaksi->id, $validated['alasan_pembatalan']);
        } catch (Throwable $e) {
            return back()->with('error', $service->pesanError($e));
        }

        return redirect()
            ->route('transaksi-keuangan.show', $transaksi->nomor_transaksi)
            ->with('success', "Transaksi {$transaksi->nomor_transaksi} berhasil dibatalkan (Void) dan dikunci pada Immutable Audit Ledger.");
    }

    public function kuitansi(string $nomorTransaksi): View
    {
        $transaksi = TransaksiKeuangan::with(['unitUsaha', 'akunKeuangan'])
            ->where('nomor_transaksi', $nomorTransaksi)
            ->orWhere('id', $nomorTransaksi)
            ->firstOrFail();

        return view('transaksi-keuangan.kuitansi', compact('transaksi'));
    }

    public function downloadLampiran(string $nomorTransaksi): BinaryFileResponse
    {
        $transaksi = TransaksiKeuangan::where('nomor_transaksi', $nomorTransaksi)
            ->orWhere('id', $nomorTransaksi)
            ->firstOrFail();

        $filePath = public_path($transaksi->lampiran_path ?? 'images/struk-pam-sample.svg');
        if (!file_exists($filePath)) {
            abort(404, 'Berkas lampiran fisik tidak ditemukan.');
        }

        $downloadName = pathinfo($transaksi->lampiran_nama ?? 'STRUK-PAM.svg', PATHINFO_FILENAME) . '.svg';
        return response()->download($filePath, $downloadName);
    }
}
