<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTransaksiKoreksiRequest;
use App\Models\AkunKeuangan;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiJurnal;
use App\Models\TransaksiKeuangan;
use App\Models\TransaksiKoreksi;
use App\Models\UnitUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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
            'unitUsahas' => UnitUsaha::where('status_aktif', true)->orderBy('id')->get(),
            'akunKeuangans' => AkunKeuangan::orderBy('kode_akun')->get(),
        ]);
    }

    public function update(UpdateTransaksiKoreksiRequest $request, string $nomorTransaksi): RedirectResponse
    {
        $transaksi = $this->transaction($nomorTransaksi);
        if ($transaksi->status === 'voided') {
            return back()->with('error', 'Transaksi void tidak dapat dikoreksi.');
        }

        $data = $request->validated();
        $old = $transaksi->only(['unit_usaha_id', 'akun_keuangan_id', 'metode_pembayaran', 'pelanggan_nama', 'nominal', 'uraian']);
        $delta = (float) $data['nominal'] - (float) $transaksi->nominal;

        DB::transaction(function () use ($transaksi, $data, $old, $delta) {
            $transaksi->update([
                'unit_usaha_id' => $data['unit_usaha_id'],
                'akun_keuangan_id' => $data['akun_keuangan_id'],
                'metode_pembayaran' => $data['metode_pembayaran'],
                'pelanggan_nama' => $data['pelanggan_nama'] ?? null,
                'nominal' => $data['nominal'],
                'uraian' => $data['uraian'],
            ]);

            foreach ($transaksi->jurnals as $jurnal) {
                $jurnal->update([
                    'debit' => $jurnal->posisi === 'debit' ? $data['nominal'] : 0,
                    'kredit' => $jurnal->posisi === 'kredit' ? $data['nominal'] : 0,
                ]);
            }

            TransaksiKoreksi::create([
                'transaksi_keuangan_id' => $transaksi->id,
                'audit_code' => 'ADJ-' . now()->format('YmdHis'),
                'action_type' => 'correction',
                'before_snapshot' => $old,
                'after_snapshot' => $transaksi->fresh()->only(['unit_usaha_id', 'akun_keuangan_id', 'metode_pembayaran', 'pelanggan_nama', 'nominal', 'uraian']),
                'delta_amount' => $delta,
                'correction_reason' => $data['alasan_koreksi'],
                'corrected_by' => auth()->user()?->name ?? 'Pengelola BUMDes',
                'client_ip' => request()->ip(),
            ]);

            TransaksiAuditLog::create([
                'transaksi_keuangan_id' => $transaksi->id,
                'aksi' => 'UPDATED',
                'judul' => 'Koreksi transaksi',
                'aktor_nama' => auth()->user()?->name ?? 'Pengelola BUMDes',
                'aktor_peran' => 'Pengelola BUMDes',
                'catatan' => 'Berita Acara Koreksi: ' . $data['alasan_koreksi'],
                'data_lama' => $old,
                'data_baru' => $transaksi->fresh()->toArray(),
                'waktu_kejadian' => now(),
            ]);
        });

        return redirect()->route('transaksi-keuangan.show', $transaksi->nomor_transaksi)
            ->with('success', 'Koreksi transaksi berhasil disimpan dan tercatat di audit log.');
    }
}
