<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePembatalanTransaksiRequest;
use App\Models\TransaksiKeuangan;
use App\Services\TransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class TransaksiPembatalanController extends Controller
{
    private function transaction(string $nomor): TransaksiKeuangan
    {
        return TransaksiKeuangan::with('jurnals')
            ->where('nomor_transaksi', $nomor)
            ->orWhere('id', $nomor)
            ->firstOrFail();
    }

    private function reasonTitle(string $reason): string
    {
        return match ($reason) {
            'dobel_entri' => 'Kesalahan Nominal / Dobel Entri',
            'kuitansi_batal' => 'Kuitansi Fisik Dibatalkan',
            'salah_unit' => 'Salah Unit Usaha / Akun COA',
            default => 'Alasan Lainnya',
        };
    }

    public function show(string $nomorTransaksi): View
    {
        $transaksi = $this->transaction($nomorTransaksi);

        return view('transaksi-pembatalan.show', compact('transaksi'));
    }

    public function store(StorePembatalanTransaksiRequest $request, string $nomorTransaksi, TransaksiService $service): RedirectResponse
    {
        $transaksi = $this->transaction($nomorTransaksi);

        if ($transaksi->status === 'voided') {
            return back()->with('error', 'Transaksi ini sudah dibatalkan dan tidak dapat dibatalkan ulang.');
        }

        $data = $request->validated();
        $reason = '[' . $this->reasonTitle($data['cancellation_reason']) . '] ' . trim($data['cancellation_notes']);

        try {
            $service->batalkan((int) $transaksi->id, $reason);
        } catch (Throwable $e) {
            return back()->with('error', $service->pesanError($e));
        }

        return redirect()->route('transaksi-keuangan.show', $transaksi->nomor_transaksi)
            ->with('success', "Transaksi {$transaksi->nomor_transaksi} berhasil dibatalkan. Jurnal pembalik tercatat.");
    }
}
