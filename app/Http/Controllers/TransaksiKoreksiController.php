<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTransaksiKoreksiRequest;
use App\Models\AkunKeuangan;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use App\Services\TransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class TransaksiKoreksiController extends Controller
{
    private function transaction(string $nomor): TransaksiKeuangan
    {
        return TransaksiKeuangan::with(['unitUsaha', 'akunKeuangan', 'jurnals', 'auditLogs'])
            ->where('nomor_transaksi', $nomor)->orWhere('id', $nomor)->firstOrFail();
    }

    public function edit(string $nomorTransaksi): View
    {
        $transaksi = $this->transaction($nomorTransaksi);

        return view('transaksi-koreksi.edit', [
            'transaksi' => $transaksi,
            'unitUsahas' => UnitUsaha::where('status', 'aktif')->orderBy('id')->get(),
            'akunKeuangans' => AkunKeuangan::orderBy('kode_akun')->get(),
        ]);
    }

    public function update(UpdateTransaksiKoreksiRequest $request, string $nomorTransaksi, TransaksiService $service): RedirectResponse
    {
        $transaksi = $this->transaction($nomorTransaksi);

        if ($transaksi->status === 'voided') {
            return back()->with('error', 'Transaksi yang sudah dibatalkan tidak dapat dikoreksi.');
        }

        $data = $request->validated();

        try {
            $newId = $service->koreksi((int) $transaksi->id, [
                'unit_usaha_id' => (int) $data['unit_usaha_id'],
                'akun_id' => (int) $data['akun_keuangan_id'],
                'jenis' => $transaksi->jenis_arus,
                'jumlah' => (float) $data['nominal'],
                'keterangan' => $data['uraian'],
                'tanggal' => $transaksi->tanggal_transaksi?->toDateString(),
                'alasan' => $data['alasan_koreksi'],
            ]);
            $nomorBaru = DB::table('transaksi')->where('transaksi_id', $newId)->value('nomor_transaksi');
        } catch (Throwable $e) {
            return back()->with('error', $service->pesanError($e));
        }

        return redirect()->route('transaksi-keuangan.show', $nomorBaru ?? $transaksi->nomor_transaksi)
            ->with('success', 'Koreksi transaksi berhasil disimpan. Transaksi lama dibatalkan dan transaksi pengganti tercatat di audit log.');
    }
}
