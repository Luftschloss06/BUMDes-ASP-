<?php

namespace App\Http\Controllers;

use App\Models\TagihanLayanan;
use App\Models\UnitUsaha;
use App\Services\TagihanService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class PencatatanPembayaranTagihanController extends Controller
{
    /**
     * Menampilkan halaman Catat Pembayaran Tagihan Air.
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
                'profile' => DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first(),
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
            'profile' => DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first(),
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
    public function store(Request $request, TagihanService $service): JsonResponse|RedirectResponse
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

        $akunKas = $this->cashAccount();

        try {
            $service->catatPembayaran((int) $tagihan->id, now()->toDateString(), $akunKas['code']);
        } catch (Throwable $e) {
            return $this->errorResponse($request, $service->pesanError($e), 422);
        }

        $fresh = TagihanLayanan::with(['pelanggan', 'unitUsaha', 'transaksi'])
            ->where('nomor_invoice', $validated['invoice_no'])
            ->firstOrFail();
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
        $denda = (float) $tagihan->denda;
        $konsumsi = (float) $tagihan->volume;
        $tarifPerM3 = $konsumsi > 0 ? $biayaAir / $konsumsi : 0.0;
        // View `tagihan_layanans` menamai biaya tetap `biaya_tetap`.
        // Fallback: selisih total dengan pemakaian agar rincian selalu berjumlah sama.
        $biayaBeban = (float) $tagihan->biaya_tetap;
        $selisihBeban = (float) $tagihan->total - $biayaAir - $denda;
        if ($biayaBeban <= 0 && $selisihBeban > 0) {
            $biayaBeban = $selisihBeban;
        }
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
            'konsumsi' => $konsumsi,
            'tarif_per_m3' => $tarifPerM3,
            'tarif_per_m3_formatted' => $this->rupiah($tarifPerM3),
            'pemakaian_note' => $konsumsi > 0
                ? $konsumsi . ' m³ × ' . $this->rupiah($tarifPerM3)
                : '0 m³',
            'tier_note' => $this->tierNote($tagihan),
            'biaya_air' => $biayaAir,
            'biaya_air_formatted' => $this->rupiah($biayaAir),
            'biaya_beban' => $biayaBeban,
            'biaya_beban_formatted' => $this->rupiah($biayaBeban),
            'denda' => $denda,
            'denda_formatted' => $this->rupiah($denda),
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
        $account = DB::table('akun')
            ->where('bumdes_id', Tenant::requireId())
            ->where('akun_kas', 1)
            ->where('status', 'aktif')
            ->orderBy('kode_akun')
            ->first(['kode_akun as code', 'nama_akun as name']);

        return [
            'code' => $account->code ?? '1101',
            'name' => $account->name ?? 'Kas',
            'label' => $account ? $account->code . ' - ' . $account->name : '1101 - Kas',
        ];
    }

    private function revenueAccountLabel(): string
    {
        $account = DB::table('akun')
            ->where('bumdes_id', Tenant::requireId())
            ->where('kode_akun', '4103')
            ->first(['kode_akun', 'nama_akun']);

        return $account
            ? $account->kode_akun . ' - ' . $account->nama_akun
            : '4103 - Pendapatan Air Bersih';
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
