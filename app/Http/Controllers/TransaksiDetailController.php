<?php

namespace App\Http\Controllers;

use App\Models\AkunKeuangan;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

    public function update(Request $request, string $nomorTransaksi): RedirectResponse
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

        DB::transaction(function () use ($transaksi, $validated) {
            $dataLama = [
                'unit_usaha' => $transaksi->unitUsaha->nama_unit ?? '-',
                'akun' => $transaksi->akunKeuangan->label_lengkap ?? '-',
                'metode_pembayaran' => $transaksi->metode_pembayaran,
                'nominal' => (float) $transaksi->nominal,
                'uraian' => $transaksi->uraian,
            ];

            $transaksi->update([
                'unit_usaha_id' => $validated['unit_usaha_id'],
                'akun_keuangan_id' => $validated['akun_keuangan_id'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'pelanggan_nama' => $validated['pelanggan_nama'] ?? $transaksi->pelanggan_nama,
                'nominal' => $validated['nominal'],
                'uraian' => $validated['uraian'],
            ]);

            $transaksi->refresh()->load(['akunKeuangan', 'unitUsaha']);

            // Sinkronisasi otomatis nilai jurnal double-entry (UC-11)
            foreach ($transaksi->jurnals as $jurnal) {
                if ($jurnal->posisi === 'debit') {
                    $jurnal->update(['debit' => $validated['nominal']]);
                } else {
                    $jurnal->update([
                        'kode_akun' => $transaksi->akunKeuangan->kode_akun ?? $jurnal->kode_akun,
                        'nama_akun' => $transaksi->akunKeuangan->nama_akun_jurnal ?? $jurnal->nama_akun,
                        'kredit' => $validated['nominal'],
                    ]);
                }
            }

            // Catat jejak audit abadi (UC-12)
            TransaksiAuditLog::create([
                'transaksi_keuangan_id' => $transaksi->id,
                'aksi' => 'UPDATED',
                'judul' => 'Koreksi Data Transaksi & Jurnal Disesuaikan',
                'ikon' => 'edit_note',
                'warna_badge' => 'primary',
                'aktor_nama' => 'Bpk. Hartono',
                'aktor_kode' => 'USR-PGL-001',
                'aktor_peran' => 'Pengelola BUMDes',
                'catatan' => 'Berita Acara Koreksi: ' . $validated['alasan_koreksi'],
                'status_label' => 'Jurnal Terkoreksi & Seimbang',
                'waktu_kejadian' => now(),
                'data_lama' => $dataLama,
                'data_baru' => [
                    'unit_usaha' => $transaksi->unitUsaha->nama_unit ?? '-',
                    'akun' => $transaksi->akunKeuangan->label_lengkap ?? '-',
                    'metode_pembayaran' => $transaksi->metode_pembayaran,
                    'nominal' => (float) $transaksi->nominal,
                    'uraian' => $transaksi->uraian,
                    'alasan_koreksi' => $validated['alasan_koreksi'],
                ],
            ]);
        });

        return redirect()
            ->route('transaksi-keuangan.show', $transaksi->nomor_transaksi)
            ->with('success', 'Koreksi transaksi berhasil disimpan, jurnal double-entry telah disesuaikan, dan berita acara tercatat di Audit Log.');
    }

    public function void(Request $request, string $nomorTransaksi): RedirectResponse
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

        DB::transaction(function () use ($transaksi, $validated) {
            $transaksi->update([
                'status' => 'voided',
                'alasan_pembatalan' => $validated['alasan_pembatalan'],
                'dibatalkan_oleh' => 'Bpk. Hartono',
                'dibatalkan_pada' => now(),
            ]);

            TransaksiAuditLog::create([
                'transaksi_keuangan_id' => $transaksi->id,
                'aksi' => 'VOIDED',
                'judul' => 'Transaksi Dibatalkan (Status Void Jurnal)',
                'ikon' => 'cancel',
                'warna_badge' => 'error',
                'aktor_nama' => 'Bpk. Hartono',
                'aktor_kode' => 'USR-PGL-001',
                'aktor_peran' => 'Pengelola BUMDes',
                'catatan' => 'Berita Acara Pembatalan: ' . $validated['alasan_pembatalan'],
                'status_label' => 'Status: Dibatalkan (Void)',
                'waktu_kejadian' => now(),
                'data_lama' => ['status' => 'success'],
                'data_baru' => [
                    'status' => 'voided',
                    'alasan_pembatalan' => $validated['alasan_pembatalan'],
                ],
            ]);
        });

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
