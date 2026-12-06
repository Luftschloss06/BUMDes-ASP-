<?php

namespace App\Http\Controllers;

use App\Models\AkunKeuangan;
use App\Models\DaftarAkun;
use App\Models\MasterPelanggan;
use App\Models\TagihanLayanan;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiJurnal;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PencatatanPembayaranTagihanController extends Controller
{
    /**
     * Menampilkan halaman Catat Pembayaran Tagihan Air (UC20).
     */
    public function index(Request $request): View
    {
        Carbon::setLocale('id');
        $unit = $this->selectedUnit($request);
        $returnUrl = $this->returnUrl($request);

        $bills = TagihanLayanan::query()
            ->with(['pelanggan', 'transaksi'])
            ->where('unit_usaha_id', $unit->id)
            ->where('status', 'posted')
            ->orderByRaw('paid_at IS NULL DESC')
            ->orderByDesc('periode')
            ->orderBy('nomor_invoice')
            ->get();

        $invoiceOptions = $bills->map(fn (TagihanLayanan $bill) => [
            'invoice_no' => $bill->nomor_invoice,
            'label' => $bill->nomor_invoice
                . ' — ' . ($bill->pelanggan?->nama_pelanggan ?? '-')
                . ' — ' . $this->rupiah((float) $bill->total)
                . ($bill->paid_at ? ' (Lunas)' : ''),
        ])->values();

        $selected = $bills->firstWhere('nomor_invoice', (string) $request->query('invoice_no', ''))
            ?: $bills->firstWhere('paid_at', null)
            ?: $bills->first();

        if (! $selected) {
            return view('tagihan.pembayaran', [
                'unit' => $unit,
                'profile' => DB::table('bumdes_profiles')->first(),
                'invoice' => null,
                'paymentRecord' => null,
                'kasir' => null,
                'invoiceOptions' => $invoiceOptions,
                'returnUrl' => $returnUrl,
            ]);
        }

        $invoice = $this->presentInvoice($selected);
        $paymentRecord = $selected->paid_at ? $this->paymentRecord($selected, $invoice) : null;

        return view('tagihan.pembayaran', [
            'unit' => $unit,
            'profile' => DB::table('bumdes_profiles')->first(),
            'invoice' => $invoice,
            'paymentRecord' => $paymentRecord,
            'kasir' => $this->cashier($invoice),
            'invoiceOptions' => $invoiceOptions,
            'returnUrl' => $returnUrl,
        ]);
    }

    /**
     * Memproses pembayaran tunai loket dan memutakhirkan data tagihan.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Carbon::setLocale('id');
        $validated = $request->validate([
            'invoice_no' => ['required', 'string', 'max:80'],
            'jumlah_bayar' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $tagihan = TagihanLayanan::with(['pelanggan', 'unitUsaha', 'transaksi'])
            ->where('nomor_invoice', $validated['invoice_no'])
            ->where('status', 'posted')
            ->first();

        if (! $tagihan) {
            return $this->errorResponse($request, 'Tagihan tidak ditemukan atau belum diterbitkan.', 404);
        }

        if ($tagihan->paid_at) {
            return $this->errorResponse($request, 'Tagihan ini sudah lunas dan tidak dapat dibayar ulang.', 422);
        }

        $totalTagihan = (float) $tagihan->total;
        $jumlahBayar = (float) $validated['jumlah_bayar'];

        if ($jumlahBayar < $totalTagihan) {
            return $this->errorResponse(
                $request,
                'Jumlah uang yang diterima kasir kurang dari total tagihan (' . $this->rupiah($totalTagihan) . ').',
                422
            );
        }

        $kembalian = $jumlahBayar - $totalTagihan;
        $keterangan = $validated['keterangan'] ?: $this->defaultNote($tagihan);
        $metode = 'Tunai (Loket Kasir Desa)';
        $akunKas = $this->cashAccount();

        DB::transaction(function () use ($tagihan, $jumlahBayar, $keterangan, $metode, $akunKas): void {
            $tagihan->update([
                'paid_at' => now(),
                'paid_amount' => $jumlahBayar,
                'payment_method' => 'CASH',
                'payment_account' => $akunKas['code'],
                'payment_note' => $keterangan,
            ]);

            $transaksi = $tagihan->transaksi;

            if ($transaksi) {
                // Transaksi kas & jurnal sudah dibentuk saat tagihan diterbitkan (Modul 24).
                // Pembayaran di sini hanya menambah jejak audit tanpa mengubah nominal ledger.
                $this->writeAuditLog(
                    $transaksi,
                    'UPDATED',
                    'Pembayaran tagihan layanan',
                    'Pembayaran ' . $tagihan->nomor_invoice . ' diterima tunai sebesar '
                        . $this->rupiah($jumlahBayar) . ' pada ' . now()->format('d M Y H:i') . ' WIB.',
                    $keterangan
                );
            } else {
                $transaksi = $this->createLedgerEntry($tagihan, $metode, $akunKas, $keterangan);
                $tagihan->update(['transaksi_keuangan_id' => $transaksi->id]);
            }
        });

        $fresh = $tagihan->fresh(['pelanggan', 'unitUsaha', 'transaksi']);
        $invoice = $this->presentInvoice($fresh);
        $payment = $this->paymentRecord($fresh, $invoice);

        $payload = [
            'status' => 'success',
            'message' => 'Pembayaran kasir berhasil dicatat. Tagihan ' . $fresh->nomor_invoice
                . ' kini LUNAS dengan kuitansi ' . $payment['no_kuitansi'] . '.',
            'payment' => $payment,
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()
            ->route('catat-pembayaran-tagihan', ['invoice_no' => $fresh->nomor_invoice])
            ->with('success', $payload['message']);
    }

    /**
     * Menyusun payload faktur dari data tagihan riil.
     */
    private function presentInvoice(TagihanLayanan $tagihan): array
    {
        $customer = $tagihan->pelanggan;
        $periode = Carbon::createFromFormat('!Y-m', $tagihan->periode);
        $due = $tagihan->jatuh_tempo ? Carbon::parse($tagihan->jatuh_tempo) : null;
        $paid = $tagihan->paid_at !== null;
        $status = $paid
            ? 'LUNAS'
            : ($due && $due->lt(now()->startOfDay()) ? 'Menunggak' : 'Belum Bayar');

        $biayaAir = (float) $tagihan->blok1_total + (float) $tagihan->blok2_total;
        $transaksi = $tagihan->transaksi;

        return [
            'invoice_no' => $tagihan->nomor_invoice,
            'no_kuitansi' => $transaksi?->nomor_kuitansi ?: $this->receiptNumber($tagihan),
            'status' => $status,
            'customer_name' => $customer?->nama_pelanggan ?? '-',
            'customer_id' => $customer?->kode_pelanggan ?? '-',
            'whatsapp' => $customer?->no_telepon ?: '-',
            'alamat' => $customer?->alamat_domisili ?: '-',
            'periode' => $periode->translatedFormat('F Y'),
            'tarif_label' => $customer?->golongan_nama ?: ($customer?->tarif_label ?: 'Layanan Air'),
            'meter_awal' => (float) $tagihan->meter_awal,
            'meter_akhir' => (float) $tagihan->meter_akhir,
            'konsumsi' => (float) $tagihan->volume,
            'tier_note' => $this->tierNote($tagihan),
            'biaya_air' => $biayaAir,
            'biaya_air_formatted' => $this->rupiah($biayaAir),
            'biaya_beban' => (float) $tagihan->beban_tetap,
            'biaya_beban_formatted' => $this->rupiah((float) $tagihan->beban_tetap),
            'denda' => (float) $tagihan->denda,
            'denda_formatted' => $this->rupiah((float) $tagihan->denda),
            'total_tagihan' => (float) $tagihan->total,
            'total_formatted' => $this->rupiah((float) $tagihan->total),
            'jatuh_tempo' => $due?->translatedFormat('d M Y') ?? '-',
            'sisa_hari' => $this->dueNote($tagihan, $due),
            'meter_photo_date' => $tagihan->posted_at
                ? 'Dicatat ' . $tagihan->posted_at->translatedFormat('d M Y')
                : 'Belum ada catatan meter',
            'meter_photo_url' => null,
            'meter_dial' => 'Angka Meter: ' . number_format((float) $tagihan->meter_akhir, 2, ',', '.'),
            'meter_checker' => $customer?->meter_status
                ? 'Status meter: ' . $customer->meter_status
                : 'Petugas lapangan BUMDes',
            'meter_gps_note' => 'No. Meteran: ' . ($customer?->no_meteran ?: '-'),
            'coa_debit' => $this->cashAccount()['label'],
            'coa_credit' => $this->revenueAccountLabel(),
        ];
    }

    /**
     * Menyusun data pembayaran yang sudah tersimpan pada tagihan.
     */
    private function paymentRecord(TagihanLayanan $tagihan, array $invoice): array
    {
        $total = (float) $tagihan->total;
        $received = (float) ($tagihan->paid_amount ?? $total);
        $kembalian = max(0, $received - $total);

        return [
            'invoice_no' => $tagihan->nomor_invoice,
            'no_kuitansi' => $invoice['no_kuitansi'],
            'customer_name' => $invoice['customer_name'],
            'customer_id' => $invoice['customer_id'],
            'total_tagihan' => $total,
            'total_formatted' => $this->rupiah($total),
            'jumlah_bayar' => $received,
            'jumlah_bayar_formatted' => $this->rupiah($received),
            'kembalian' => $kembalian,
            'kembalian_formatted' => $this->rupiah($kembalian),
            'keterangan' => $tagihan->payment_note ?: $this->defaultNote($tagihan),
            'petugas' => auth()->user()?->name ?? 'Pengelola BUMDes',
            'paid_at' => optional($tagihan->paid_at)->translatedFormat('d F Y H:i') ?? '-',
            'coa_debit' => $this->cashAccount()['label'],
            'coa_credit' => $this->revenueAccountLabel(),
        ];
    }

    private function cashier(array $invoice): array
    {
        return [
            'tanggal' => now()->translatedFormat('d F Y'),
            'metode' => 'Tunai (Loket Kasir Desa)',
            'petugas' => auth()->user()?->name ?? 'Pengelola BUMDes',
            'jabatan' => 'Pengelola BUMDes',
            'no_kuitansi' => $invoice['no_kuitansi'],
        ];
    }

    private function tierNote(TagihanLayanan $tagihan): string
    {
        $parts = [];

        if ((float) $tagihan->blok1_total > 0) {
            $parts[] = 'Blok 1: ' . $this->rupiah((float) $tagihan->blok1_total);
        }

        if ((float) $tagihan->blok2_total > 0) {
            $parts[] = 'Blok 2: ' . $this->rupiah((float) $tagihan->blok2_total);
        }

        return $parts ? implode(' • ', $parts) : 'Sesuai tarif pelanggan';
    }

    private function dueNote(TagihanLayanan $tagihan, ?Carbon $due): string
    {
        if ($tagihan->paid_at) {
            return 'Lunas ' . optional($tagihan->paid_at)->translatedFormat('d M Y');
        }

        if (! $due) {
            return 'Jatuh tempo belum ditetapkan';
        }

        $days = (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);

        if ($days > 0) {
            return 'Sisa ' . $days . ' hari';
        }

        return $days === 0 ? 'Jatuh tempo hari ini' : 'Lewat ' . abs($days) . ' hari';
    }

    private function defaultNote(TagihanLayanan $tagihan): string
    {
        return 'Pelunasan tagihan air bersih bulan '
            . Carbon::createFromFormat('!Y-m', $tagihan->periode)->translatedFormat('F Y')
            . ' an. ' . ($tagihan->pelanggan?->nama_pelanggan ?? '-');
    }

    private function receiptNumber(TagihanLayanan $tagihan): string
    {
        return 'KWT-PAM-' . str_replace('-', '', $tagihan->periode)
            . '-' . str_pad((string) $tagihan->id, 4, '0', STR_PAD_LEFT);
    }

    private function cashAccount(): array
    {
        $account = DaftarAkun::query()
            ->whereIn('code', ['1-101', '1-102', '1-103'])
            ->where('status', 'AKTIF')
            ->orderByRaw("CASE WHEN code = '1-101' THEN 0 ELSE 1 END")
            ->orderBy('code')
            ->first(['code', 'name']);

        return [
            'code' => $account?->code ?: '1-101',
            'name' => $account?->name ?: 'Kas Operasional',
            'label' => $account ? $account->code . ' - ' . $account->name : '1-101 - Kas Operasional',
        ];
    }

    private function revenueAccountLabel(): string
    {
        $account = AkunKeuangan::where('kode_akun', '4-101')->first();

        return $account
            ? $account->kode_akun . ' - ' . ($account->nama_akun_jurnal ?: $account->nama_akun)
            : '4-101 - Pendapatan Air Bersih';
    }

    /**
     * URL tujuan setelah pembayaran selesai atau dibatalkan.
     * Dibatasi pada route yang dikenal untuk menghindari open redirect.
     */
    private function returnUrl(Request $request): string
    {
        return match ((string) $request->query('kembali', '')) {
            'daftar-tagihan' => route('daftar-tagihan'),
            'catat-meter-tagihan' => route('catat-meter-tagihan'),
            default => route('daftar-tunggakan'),
        };
    }

    private function selectedUnit(Request $request): UnitUsaha
    {
        $units = UnitUsaha::where('status', 'aktif')
            ->where('kategori', 'Air Bersih')
            ->orderBy('id')
            ->get();

        abort_if($units->isEmpty(), 404, 'Belum ada unit layanan air bersih yang aktif.');

        return $units->firstWhere('id', (int) $request->input('unit_id', $units->first()->id))
            ?: $units->first();
    }

    /**
     * Membuat transaksi kas & jurnal bila tagihan posted belum memiliki ledger.
     */
    private function createLedgerEntry(
        TagihanLayanan $tagihan,
        string $methodLabel,
        array $akunKas,
        string $keterangan
    ): TransaksiKeuangan {
        $tanggal = now();
        $sequence = TransaksiKeuangan::whereDate('tanggal_transaksi', $tanggal->toDateString())->count() + 1;
        $nomorTransaksi = sprintf('TRX-TRT-%s-%03d', $tanggal->format('Ymd'), $sequence);
        $nomorJurnal = 'JRN-' . $tanggal->format('Ymd') . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        $nomorKuitansi = 'KWT-' . $tanggal->format('Ymd') . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

        $pendapatan = AkunKeuangan::where('kode_akun', '4-101')->first()
            ?: AkunKeuangan::where('jenis_arus', 'in')->orderBy('kode_akun')->firstOrFail();

        $customer = $tagihan->pelanggan;
        $nominal = (float) $tagihan->total;
        $uraian = 'Pembayaran ' . $tagihan->nomor_invoice . ' - ' . ($customer?->nama_pelanggan ?? '-')
            . ' (' . $methodLabel . ')';

        $transaksi = TransaksiKeuangan::create([
            'nomor_transaksi' => $nomorTransaksi,
            'nomor_jurnal' => $nomorJurnal,
            'nomor_kuitansi' => $nomorKuitansi,
            'tanggal_transaksi' => $tanggal,
            'unit_usaha_id' => $tagihan->unit_usaha_id,
            'akun_keuangan_id' => $pendapatan->id,
            'jenis_arus' => 'in',
            'metode_pembayaran' => $methodLabel,
            'pelanggan_nama' => $customer?->nama_pelanggan,
            'pelanggan_kode' => $customer?->kode_pelanggan,
            'uraian' => $uraian,
            'nominal' => $nominal,
            'pencatat_nama' => auth()->user()?->name ?? 'Pengelola BUMDes',
            'pencatat_jabatan' => 'Pengelola BUMDes',
            'pencatat_kode' => 'USR-PGL-' . str_pad((string) (auth()->id() ?? 1), 3, '0', STR_PAD_LEFT),
            'pencatat_lokasi' => DB::table('bumdes_profiles')->value('nama_desa') ?: 'Desa',
            'badan_usaha' => DB::table('bumdes_profiles')->value('nama_bumdes') ?: 'BUMDes',
            'status' => 'success',
        ]);

        TransaksiJurnal::create([
            'transaksi_keuangan_id' => $transaksi->id,
            'urutan' => 1,
            'posisi' => 'debit',
            'kode_akun' => $akunKas['code'],
            'nama_akun' => $akunKas['name'],
            'sub_keterangan' => $uraian,
            'debit' => $nominal,
            'kredit' => 0,
        ]);

        TransaksiJurnal::create([
            'transaksi_keuangan_id' => $transaksi->id,
            'urutan' => 2,
            'posisi' => 'kredit',
            'kode_akun' => $pendapatan->kode_akun,
            'nama_akun' => $pendapatan->nama_akun_jurnal ?: $pendapatan->nama_akun,
            'sub_keterangan' => $uraian,
            'debit' => 0,
            'kredit' => $nominal,
        ]);

        $this->writeAuditLog(
            $transaksi,
            'CREATED',
            'Pembayaran tagihan layanan',
            'Tagihan ' . $tagihan->nomor_invoice . ' dibayar melalui ' . $methodLabel . '.',
            $keterangan
        );

        return $transaksi;
    }

    private function writeAuditLog(
        TransaksiKeuangan $transaksi,
        string $aksi,
        string $judul,
        string $catatan,
        string $keterangan
    ): void {
        TransaksiAuditLog::create([
            'transaksi_keuangan_id' => $transaksi->id,
            'aksi' => $aksi,
            'judul' => $judul,
            'ikon' => 'payments',
            'warna_badge' => 'secondary',
            'aktor_nama' => auth()->user()?->name ?? 'Pengelola BUMDes',
            'aktor_kode' => 'USR-PGL-' . str_pad((string) (auth()->id() ?? 1), 3, '0', STR_PAD_LEFT),
            'aktor_peran' => 'Pengelola BUMDes',
            'catatan' => $catatan . ($keterangan ? ' Catatan: ' . $keterangan : ''),
            'status_label' => 'Terverifikasi',
            'waktu_kejadian' => now(),
            'data_baru' => $transaksi->fresh()?->toArray(),
        ]);
    }

    private function errorResponse(Request $request, string $message, int $statusCode = 422): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $message], $statusCode);
        }

        return back()->withErrors(['invoice_no' => $message])->withInput();
    }

    private function rupiah(float|int $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}
