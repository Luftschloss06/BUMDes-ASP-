<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormTransaksiRequest;
use App\Models\AkunKeuangan;
use App\Models\Pelanggan;
use App\Models\ProdukLayanan;
use App\Models\UnitUsaha;
use App\Services\TransaksiService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class FormTransaksiController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('transaksi-keuangan.index');
    }

    public function create(): View
    {
        $bumdesId = Tenant::requireId();

        $unitModels = UnitUsaha::query()
            ->where('status', 'aktif')
            ->orderBy('id')
            ->get();

        $pelanggans = Pelanggan::query()
            ->where('bumdes_id', $bumdesId)
            ->where('status', 'aktif')
            ->orderBy('nama_pelanggan')
            ->get(['pelanggan_id', 'unit_usaha_id', 'kode_pelanggan', 'nama_pelanggan']);

        $produks = ProdukLayanan::query()
            ->where('bumdes_id', $bumdesId)
            ->where('status', 'aktif')
            ->orderBy('nama_produk')
            ->get(['produk_id', 'unit_usaha_id', 'kode_produk', 'nama_produk', 'jenis', 'satuan', 'harga_standar']);

        $unitUsahas = $unitModels->map(fn ($unit) => [
            'value' => $unit->nama_unit,
            'label' => $unit->nama_unit . ' (' . $unit->kategori . ')',
            'id' => (int) $unit->id,
        ])->values()->all();

        // Data master aktif per unit, dipakai form agar pelanggan/produk dapat
        // dipilih langsung tanpa mengubah kode entitasnya (US03 AC3).
        $masterData = $unitModels->mapWithKeys(function ($unit) use ($pelanggans, $produks) {
            $unitId = (int) $unit->id;

            return [$unitId => [
                'customers' => $pelanggans
                    ->where('unit_usaha_id', $unitId)
                    ->map(fn ($pelanggan) => [
                        'id' => (int) $pelanggan->pelanggan_id,
                        'code' => (string) $pelanggan->kode_pelanggan,
                        'name' => (string) $pelanggan->nama_pelanggan,
                        'label' => $pelanggan->nama_pelanggan . ' (' . $pelanggan->kode_pelanggan . ')',
                    ])->values()->all(),
                'products' => $produks
                    ->where('unit_usaha_id', $unitId)
                    ->map(fn ($produk) => [
                        'id' => (int) $produk->produk_id,
                        'code' => (string) $produk->kode_produk,
                        'name' => (string) $produk->nama_produk,
                        'label' => $produk->kode_produk . ' — ' . $produk->nama_produk,
                        'price' => (float) $produk->harga_standar,
                        'unit' => (string) ($produk->satuan ?? ''),
                    ])->values()->all(),
            ]];
        })->all();

        $defaultUnit = $unitUsahas[0] ?? null;
        $defaultUnitName = $defaultUnit['value'] ?? '';
        $defaultUnitId = $defaultUnit['id'] ?? 0;

        $productOptions = [['value' => '', 'label' => 'Lainnya / Umum']];
        foreach ($masterData[$defaultUnitId]['products'] ?? [] as $product) {
            $productOptions[] = ['value' => (string) $product['id'], 'label' => $product['label']];
        }

        $coaOptions = [
            'income' => AkunKeuangan::where('kategori_akun', 'Pendapatan')->orderBy('kode_akun')->get()->map(fn ($akun) => [
                'value' => $akun->kode_akun . ' | ' . $akun->nama_akun,
                'label' => $akun->kode_akun . ' | ' . $akun->nama_akun,
                'journalName' => $akun->nama_akun,
            ])->all(),
            'expense' => AkunKeuangan::where('kategori_akun', 'Beban')->orderBy('kode_akun')->get()->map(fn ($akun) => [
                'value' => $akun->kode_akun . ' | ' . $akun->nama_akun,
                'label' => $akun->kode_akun . ' | ' . $akun->nama_akun,
                'journalName' => $akun->nama_akun,
            ])->all(),
        ];

        $defaultDate = now()->toDateString();
        $referencePreview = 'TRX-TRT-' . now()->format('Ymd') . '-XXXX';
        $operatorName = Auth::user()?->name ?? 'Pengelola BUMDes';

        return view('transaksi.create', compact(
            'unitUsahas', 'coaOptions', 'productOptions', 'masterData', 'defaultUnitName',
            'defaultDate', 'referencePreview', 'operatorName'
        ));
    }

    public function store(StoreFormTransaksiRequest $request, TransaksiService $service): RedirectResponse
    {
        $validated = $request->validated();
        $date = Carbon::parse($validated['tx_date']);
        $amount = (float) $validated['amount_numeric'];
        [$coaCode] = array_pad(array_map('trim', explode('|', $validated['coa_selection'], 2)), 2, $validated['coa_selection']);
        $unit = UnitUsaha::where('nama_unit', $validated['unit_usaha'])->firstOrFail();
        $account = AkunKeuangan::where('kode_akun', $coaCode)->firstOrFail();

        $customerId = $validated['customer_id'] ?? null;
        $productId = $validated['product_id'] ?? null;
        $masterErrors = [];

        if ($customerId !== null) {
            $customerId = Pelanggan::query()
                ->where('bumdes_id', Tenant::requireId())
                ->where('unit_usaha_id', (int) $unit->id)
                ->where('pelanggan_id', $customerId)
                ->value('pelanggan_id');

            if ($customerId === null) {
                $masterErrors['customer_name'] = 'Pelanggan yang dipilih tidak terdaftar pada unit usaha ini.';
            }
        }

        if ($productId !== null) {
            $productId = ProdukLayanan::query()
                ->where('bumdes_id', Tenant::requireId())
                ->where('unit_usaha_id', (int) $unit->id)
                ->where('produk_id', $productId)
                ->value('produk_id');

            if ($productId === null) {
                $masterErrors['product_id'] = 'Produk/layanan yang dipilih tidak terdaftar pada unit usaha ini.';
            }
        }

        if ($masterErrors !== []) {
            throw ValidationException::withMessages($masterErrors);
        }

        $request->file('attachment')?->store('bukti-transaksi/' . $date->format('Y/m'), 'public');

        try {
            $transaksiId = $service->catat([
                'tanggal' => $date->toDateString(),
                'unit_usaha_id' => (int) $unit->id,
                'akun_id' => (int) $account->id,
                'jenis' => $validated['tx_type'] === 'income' ? 'in' : 'out',
                'jumlah' => $amount,
                'keterangan' => $validated['notes'],
                'pelanggan_id' => $customerId !== null ? (int) $customerId : null,
                'produk_id' => $productId !== null ? (int) $productId : null,
            ]);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $service->pesanError($e));
        }

        $nomorTransaksi = DB::table('transaksi')
            ->where('transaksi_id', $transaksiId)
            ->value('nomor_transaksi');

        $pesan = $nomorTransaksi
            ? "Transaksi {$nomorTransaksi} berhasil disimpan dan sudah masuk ke daftar transaksi."
            : 'Transaksi berhasil disimpan dan sudah masuk ke daftar transaksi.';

        return redirect()->route('transaksi-keuangan.index')->with('success', $pesan);
    }
}
