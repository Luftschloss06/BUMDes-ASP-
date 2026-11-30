<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePembatalanTransaksiRequest;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiJurnal;
use App\Models\TransaksiKeuangan;
use App\Models\TransaksiKoreksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

    public function store(StorePembatalanTransaksiRequest $request, string $nomorTransaksi): RedirectResponse
    {
        $transaksi = $this->transaction($nomorTransaksi);
        if ($transaksi->status === 'voided') {
            return back()->with('error', 'Transaksi ini sudah dibatalkan dan tidak dapat dibatalkan ulang.');
        }

        $data = $request->validated();
        $reason = '[' . $this->reasonTitle($data['cancellation_reason']) . '] ' . trim($data['cancellation_notes']);
        $operator = auth()->user()?->name ?? 'Pengelola BUMDes';
        $code = 'REV-' . now()->format('YmdHis') . '-' . $transaksi->id;
        $auditCode = 'VOID-' . now()->format('YmdHis') . '-' . $transaksi->id;
        $before = $transaksi->only(['nomor_transaksi', 'status', 'jenis_arus', 'nominal', 'uraian']);
        $after = $before + ['status' => 'voided', 'void_reference' => $code];
        $amount = (float) $transaksi->nominal;

        DB::transaction(function () use ($transaksi, $data, $reason, $operator, $code, $auditCode, $before, $after, $amount, $request) {
            $transaksi->update([
                'status' => 'voided',
                'alasan_pembatalan' => $reason,
                'dibatalkan_oleh' => $operator,
                'dibatalkan_pada' => now(),
                'void_reference' => $code,
                'void_reason' => $reason,
            ]);

            $rows = $transaksi->jenis_arus === 'in'
                ? [['posisi' => 'debit', 'kode_akun' => $transaksi->akunKeuangan?->kode_akun ?? '4-000', 'nama_akun' => $transaksi->akunKeuangan?->nama_akun ?? 'Akun transaksi'], ['posisi' => 'kredit', 'kode_akun' => '1-101', 'nama_akun' => 'Kas Operasional']]
                : [['posisi' => 'debit', 'kode_akun' => '1-101', 'nama_akun' => 'Kas Operasional'], ['posisi' => 'kredit', 'kode_akun' => $transaksi->akunKeuangan?->kode_akun ?? '5-000', 'nama_akun' => $transaksi->akunKeuangan?->nama_akun ?? 'Akun transaksi']];

            foreach ($rows as $index => $row) {
                TransaksiJurnal::create($row + [
                    'transaksi_keuangan_id' => $transaksi->id,
                    'urutan' => $transaksi->jurnals->count() + $index + 1,
                    'sub_keterangan' => 'Jurnal pembalik ' . $code,
                    'debit' => $row['posisi'] === 'debit' ? $amount : 0,
                    'kredit' => $row['posisi'] === 'kredit' ? $amount : 0,
                ]);
            }

            TransaksiKoreksi::create([
                'transaksi_keuangan_id' => $transaksi->id,
                'audit_code' => $auditCode,
                'void_reference' => $code,
                'action_type' => 'void',
                'reason_category' => $data['cancellation_reason'],
                'before_snapshot' => $before,
                'after_snapshot' => $after,
                'delta_amount' => -$amount,
                'correction_reason' => $reason,
                'corrected_by' => $operator,
                'client_ip' => $request->ip(),
            ]);

            TransaksiAuditLog::create([
                'transaksi_keuangan_id' => $transaksi->id,
                'aksi' => 'VOIDED',
                'judul' => 'Transaksi dibatalkan',
                'ikon' => 'cancel',
                'warna_badge' => 'error',
                'aktor_nama' => $operator,
                'aktor_peran' => 'Pengelola BUMDes',
                'catatan' => 'Berita Acara Pembatalan: ' . $reason,
                'status_label' => 'Status: Dibatalkan (Void)',
                'waktu_kejadian' => now(),
                'data_lama' => $before,
                'data_baru' => $after,
            ]);
        });

        return redirect()->route('transaksi-keuangan.show', $transaksi->nomor_transaksi)
            ->with('success', "Transaksi {$transaksi->nomor_transaksi} berhasil dibatalkan. Jurnal pembalik {$code} tercatat.");
    }
}
