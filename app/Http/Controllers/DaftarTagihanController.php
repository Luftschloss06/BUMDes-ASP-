<?php

namespace App\Http\Controllers;

use App\Models\DaftarAkun;
use App\Models\MasterPelanggan;
use App\Models\TagihanLayanan;
use App\Models\UnitUsaha;
use App\Services\TagihanService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class DaftarTagihanController extends Controller
{
    /**
     * Menampilkan Daftar Tagihan Pelanggan Layanan dari database.
     */
    public function index(Request $request): View
    {
        $unit = $this->selectedUnit($request);

        $periods = TagihanLayanan::where('unit_usaha_id', $unit->id)
            ->where('status', 'posted')
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode');

        $periode = $this->selectedPeriod($request->query('periode'), $periods);

        $baseQuery = TagihanLayanan::query()
            ->where('unit_usaha_id', $unit->id)
            ->where('status', 'posted')
            ->when($periode !== 'ALL', fn ($query) => $query->where('periode', $periode));

        $summary = $this->summary(clone $baseQuery);

        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));
        if (! in_array($statusFilter, ['ALL', 'LUNAS', 'BELUM_BAYAR', 'MENUNGGAK'], true)) {
            $statusFilter = 'ALL';
        }

        $dusunFilter = (string) $request->query('dusun', 'ALL');
        $search = trim((string) $request->query('q', ''));

        $query = (clone $baseQuery)
            ->with(['pelanggan', 'unitUsaha', 'transaksi'])
            ->orderByDesc('periode')
            ->orderBy('nomor_invoice');

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('nomor_invoice', 'like', "%{$search}%")
                    ->orWhereHas('pelanggan', function ($customerQuery) use ($search) {
                        $customerQuery->where('nama_pelanggan', 'like', "%{$search}%")
                            ->orWhere('kode_pelanggan', 'like', "%{$search}%")
                            ->orWhere('alamat_domisili', 'like', "%{$search}%");
                    });
            });
        }

        if ($dusunFilter !== 'ALL') {
            $query->whereHas('pelanggan', function ($customerQuery) use ($dusunFilter) {
                $customerQuery->where('dusun_key', $dusunFilter)
                    ->orWhere('dusun_nama', $dusunFilter);
            });
        }

        $this->applyStatusFilter($query, $statusFilter);

        $invoices = $query->paginate(10)->withQueryString();
        $invoices->getCollection()->transform(fn (TagihanLayanan $tagihan) => $this->present($tagihan));

        return view('tagihan.index', [
            'unit' => $unit,
            'profile' => DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first(),
            'invoices' => $invoices,
            'summary' => $summary,
            'periods' => $this->periodOptions($periods),
            'dusunOptions' => $this->dusunOptions($unit),
            'filters' => [
                'periode' => $periode,
                'status' => $statusFilter,
                'dusun' => $dusunFilter,
                'q' => $search,
            ],
            'periodeLabel' => $periode === 'ALL'
                ? 'Semua Periode'
                : Carbon::createFromFormat('!Y-m', $periode)->translatedFormat('F Y'),
            'cashAccounts' => $this->cashAccounts(),
        ]);
    }

    /**
     * Memproses pelunasan tagihan oleh kasir/pengelola.
     *
     * Catatan integrasi: modul transaksi keuangan sudah membentuk transaksi kas saat tagihan
     * diterbitkan. Agar tidak terjadi pencatatan ganda, pembayaran di modul ini
     * memutakhirkan transaksi yang sama (tanggal & metode) lalu menambah audit log.
     */
    public function prosesPembayaran(Request $request, TagihanService $service)
    {
        $validated = $request->validate([
            'invoice_no' => ['required', 'string', 'max:80'],
            'pay_method' => ['required', 'in:CASH,QRIS,TRANSFER'],
            'cash_account' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $tagihan = TagihanLayanan::with(['pelanggan', 'unitUsaha'])
            ->where('nomor_invoice', $validated['invoice_no'])
            ->where('status', 'posted')
            ->first();

        if (! $tagihan) {
            return $this->errorResponse($request, 'Tagihan tidak ditemukan atau belum diterbitkan.', 404);
        }

        if ($tagihan->paid_at) {
            return $this->errorResponse($request, 'Tagihan ini sudah lunas dan tidak dapat dibayar ulang.', 422);
        }

        try {
            $service->catatPembayaran((int) $tagihan->id, now()->toDateString(), $validated['cash_account']);
        } catch (Throwable $e) {
            return $this->errorResponse($request, $service->pesanError($e), 422);
        }

        $fresh = TagihanLayanan::with(['pelanggan', 'unitUsaha'])
            ->where('nomor_invoice', $validated['invoice_no'])
            ->firstOrFail();

        $payload = [
            'status' => 'success',
            'message' => 'Pembayaran tagihan ' . $fresh->nomor_invoice . ' berhasil divalidasi. Status tagihan menjadi Lunas dan jurnal kas telah dicatat.',
            'invoice' => $this->present($fresh),
            'summary' => $this->summary(
                TagihanLayanan::where('unit_usaha_id', $fresh->unit_usaha_id)
                    ->where('periode', $fresh->periode)
                    ->where('status', 'posted')
            ),
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()
            ->route('daftar-tagihan', [
                'unit_id' => $fresh->unit_usaha_id,
                'periode' => $fresh->periode,
            ])
            ->with('success', $payload['message']);
    }

    /**
     * Ringkasan KPI tagihan untuk unit & periode terpilih.
     */
    private function summary($query): array
    {
        $today = now()->toDateString();

        $totalNominal = (float) (clone $query)->sum('total');
        $totalCount = (clone $query)->count();

        $lunasNominal = (float) (clone $query)->whereNotNull('paid_at')->sum('total');
        $lunasCount = (clone $query)->whereNotNull('paid_at')->count();

        $belumNominal = (float) (clone $query)->whereNull('paid_at')
            ->whereDate('jatuh_tempo', '>=', $today)->sum('total');
        $belumCount = (clone $query)->whereNull('paid_at')
            ->whereDate('jatuh_tempo', '>=', $today)->count();

        $nunggakNominal = (float) (clone $query)->whereNull('paid_at')
            ->whereDate('jatuh_tempo', '<', $today)->sum('total');
        $nunggakCount = (clone $query)->whereNull('paid_at')
            ->whereDate('jatuh_tempo', '<', $today)->count();

        $persenTertagih = $totalNominal > 0 ? round(($lunasNominal / $totalNominal) * 100, 1) : 0;

        return [
            'total_formatted' => $this->rupiah($totalNominal),
            'total_count' => $totalCount,
            'lunas_formatted' => $this->rupiah($lunasNominal),
            'lunas_count' => $lunasCount,
            'persen_tertagih' => number_format($persenTertagih, 1, '.', ''),
            'belum_formatted' => $this->rupiah($belumNominal),
            'belum_count' => $belumCount,
            'nunggak_formatted' => $this->rupiah($nunggakNominal),
            'nunggak_count' => $nunggakCount,
        ];
    }

    /**
     * Menyusun payload baris tabel sesuai kebutuhan view.
     */
    private function present(TagihanLayanan $tagihan): array
    {
        $customer = $tagihan->pelanggan;
        $status = $this->statusCode($tagihan);
        $isPaid = $status === 'LUNAS';
        $isOverdue = $status === 'MENUNGGAK';
        $isSubsidi = (bool) ($customer?->is_institusi_sosial)
            || str_contains(strtolower((string) $customer?->golongan_nama), 'sosial');

        $periodeDate = Carbon::createFromFormat('!Y-m', $tagihan->periode);
        $due = $tagihan->jatuh_tempo ? Carbon::parse($tagihan->jatuh_tempo) : null;
        $amount = (float) $tagihan->total;
        $denda = (float) $tagihan->denda;
        $methodLabel = $this->methodLabel((string) $tagihan->payment_method, true);

        $volume = (float) $tagihan->volume;
        $biayaAir = (float) $tagihan->blok1_total + (float) $tagihan->blok2_total;
        $biayaBeban = (float) $tagihan->biaya_tetap;
        $selisihBeban = $amount - $biayaAir - $denda;
        if ($biayaBeban <= 0 && $selisihBeban > 0) {
            $biayaBeban = $selisihBeban;
        }
        $tarifPerM3 = $volume > 0 ? $biayaAir / $volume : 0.0;

        $dueSubText = 'Jatuh tempo';
        if ($isPaid) {
            $dueSubText = 'Selesai';
        } elseif ($isOverdue && $due) {
            $dueSubText = 'LEWAT TEMPO';
        } elseif ($due) {
            $days = now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);
            $dueSubText = $days > 0 ? 'Sisa ' . $days . ' hari' : 'Jatuh tempo hari ini';
        }

        $overdueDays = ($isOverdue && $due) ? (int) $due->startOfDay()->diffInDays(now()->startOfDay()) : 0;

        $terbitSubText = $isPaid
            ? 'Lunas: ' . optional($tagihan->paid_at)->translatedFormat('d M Y')
            : ($isOverdue
                ? 'Terlambat ' . $overdueDays . ' hari'
                : 'Terbit: ' . optional($tagihan->created_at)->translatedFormat('d M Y'));

        $subAmountText = $isPaid
            ? ($methodLabel ?? 'Lunas')
            : 'Air ' . $this->rupiah($biayaAir) . ' + Beban ' . $this->rupiah($biayaBeban)
                . ($denda > 0 ? ' + Denda ' . $this->rupiah($denda) : '');

        $statusLabel = $isPaid
            ? ($isSubsidi ? 'Lunas (Subsidi)' : 'Lunas')
            : ($isOverdue ? 'Menunggak' : 'Belum Bayar');

        return [
            'invoice_no' => $tagihan->nomor_invoice,
            'invoice_color' => $isOverdue ? 'text-error' : 'text-primary',
            'terbit_sub' => $terbitSubText,
            'terbit_color' => $isOverdue ? 'text-error font-sans font-medium' : ($isPaid ? 'text-secondary font-sans' : 'text-outline font-sans'),
            'customer_name' => $customer?->nama_pelanggan ?? '-',
            'customer_id' => $customer?->kode_pelanggan ?? '-',
            'alamat' => $customer?->alamat_domisili ?? '-',
            'dusun_code' => $customer?->dusun_key ?: 'LAINNYA',
            'golongan' => $customer?->golongan_nama ?? '-',
            'golongan_badge_class' => $this->golonganBadgeClass($customer),
            'periode_text' => $periodeDate->translatedFormat('M Y'),
            'periode_color' => $isOverdue ? 'text-error font-medium' : 'text-on-surface-variant',
            'volume' => $volume,
            'tarif_per_m3' => $tarifPerM3,
            'tarif_per_m3_formatted' => $this->rupiah($tarifPerM3),
            'biaya_air' => $biayaAir,
            'biaya_air_formatted' => $this->rupiah($biayaAir),
            'biaya_beban' => $biayaBeban,
            'biaya_beban_formatted' => $this->rupiah($biayaBeban),
            'denda_formatted' => $this->rupiah($denda),
            'meter_range' => number_format((float) $tagihan->meter_awal, 0, ',', '.') . ' m³ → '
                . number_format((float) $tagihan->meter_akhir, 0, ',', '.') . ' m³',
            'amount' => $amount,
            'amount_formatted' => $this->rupiah($amount),
            'amount_modal' => $this->rupiah($amount) . ($denda > 0 ? ' (Termasuk Denda ' . $this->rupiah($denda) . ')' : ''),
            'amount_color' => $isOverdue ? 'text-error' : 'text-primary',
            'sub_amount_text' => $subAmountText,
            'sub_amount_color' => $isPaid ? 'text-secondary font-medium' : ($isOverdue ? 'text-error font-medium' : 'text-outline'),
            'due_date' => $due?->translatedFormat('d M Y') ?? '-',
            'due_date_color' => $isOverdue ? 'text-error font-semibold' : 'text-on-surface',
            'due_sub_text' => $dueSubText,
            'due_sub_color' => $isPaid ? 'text-secondary font-medium' : ($isOverdue ? 'text-error font-bold' : 'text-tertiary font-medium'),
            'status_code' => $status,
            'status_label' => $statusLabel,
            'kuitansi_url' => $tagihan->transaksi?->nomor_transaksi
                ? route('transaksi-keuangan.kuitansi', $tagihan->transaksi->nomor_transaksi)
                : null,
            'row_bg' => $isOverdue ? 'bg-error-container/5 hover:bg-error-container/10' : 'hover:bg-surface',
            'is_subsidi' => $isSubsidi,
        ];
    }

    private function statusCode(TagihanLayanan $tagihan): string
    {
        if ($tagihan->paid_at) {
            return 'LUNAS';
        }

        if ($tagihan->jatuh_tempo && Carbon::parse($tagihan->jatuh_tempo)->lt(now()->startOfDay())) {
            return 'MENUNGGAK';
        }

        return 'BELUM_BAYAR';
    }

    private function applyStatusFilter($query, string $status): void
    {
        $today = now()->toDateString();

        if ($status === 'LUNAS') {
            $query->whereNotNull('paid_at');
        } elseif ($status === 'BELUM_BAYAR') {
            $query->whereNull('paid_at')->whereDate('jatuh_tempo', '>=', $today);
        } elseif ($status === 'MENUNGGAK') {
            $query->whereNull('paid_at')->whereDate('jatuh_tempo', '<', $today);
        }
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

    private function selectedPeriod(mixed $requested, Collection $periods): string
    {
        $requested = (string) $requested;

        if ($requested === 'ALL' || $periods->isEmpty()) {
            return $periods->isEmpty() ? 'ALL' : ($requested === 'ALL' ? 'ALL' : (string) $periods->first());
        }

        if ($requested !== '' && $periods->contains($requested)) {
            return $requested;
        }

        return (string) $periods->first();
    }

    private function periodOptions(Collection $periods): array
    {
        return $periods->map(function (string $periode): array {
            return [
                'key' => $periode,
                'label' => Carbon::createFromFormat('!Y-m', $periode)->translatedFormat('F Y'),
            ];
        })->values()->all();
    }

    private function dusunOptions(UnitUsaha $unit): array
    {
        return MasterPelanggan::where('unit_usaha_id', $unit->id)
            ->whereNotNull('dusun_key')
            ->get(['dusun_key', 'dusun_nama'])
            ->unique('dusun_key')
            ->map(fn (MasterPelanggan $customer) => [
                'key' => $customer->dusun_key,
                'label' => $customer->dusun_nama ?: ucfirst((string) $customer->dusun_key),
            ])
            ->values()
            ->all();
    }

    private function cashAccounts(): array
    {
        $accounts = DaftarAkun::query()
            ->where('category', '1')
            ->where('status', 'AKTIF')
            ->orderBy('code')
            ->get(['code', 'name']);

        if ($accounts->isEmpty()) {
            return [
                ['code' => '1-101', 'label' => '1-101 - Kas di Tangan'],
            ];
        }

        return $accounts->map(fn (DaftarAkun $account) => [
            'code' => $account->code,
            'label' => $account->code . ' - ' . $account->name,
        ])->values()->all();
    }

    private function golonganBadgeClass(?MasterPelanggan $customer): string
    {
        $code = strtolower((string) $customer?->golongan_kode);

        if (str_contains($code, 'niaga')) {
            return 'bg-tertiary-fixed text-tertiary';
        }

        if (str_contains($code, 'sosial')) {
            return 'bg-surface-container-high text-secondary';
        }

        return 'bg-surface-container text-primary';
    }

    private function methodLabel(?string $method, bool $nullable = false): ?string
    {
        $label = match ($method) {
            'CASH' => 'Lunas Tunai Loket',
            'QRIS' => 'Lunas via QRIS Desa',
            'TRANSFER' => 'Lunas via Transfer',
            default => null,
        };

        return $label ?? ($nullable ? null : 'Lunas Loket');
    }

    private function errorResponse(Request $request, string $message, int $statusCode = 422)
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
