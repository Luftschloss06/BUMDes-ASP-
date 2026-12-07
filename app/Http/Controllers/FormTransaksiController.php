<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormTransaksiRequest;
use App\Models\AkunKeuangan;
use App\Models\UnitUsaha;
use App\Services\TransaksiService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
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
        $unitUsahas = UnitUsaha::where('status_aktif', true)->orderBy('id')->get()->map(fn ($unit) => [
            'value' => $unit->nama_unit,
            'label' => $unit->nama_unit . ' (' . $unit->kategori . ')',
            'id' => $unit->id,
        ])->all();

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

        $productOptions = [['value' => 'Lainnya / Umum', 'label' => 'Lainnya / Umum']];
        $defaultDate = now()->toDateString();
        $referencePreview = 'TRX-TRT-' . now()->format('Ymd') . '-XXXX';
        $operatorName = Auth::user()?->name ?? 'Pengelola BUMDes';

        return view('transaksi.create', compact(
            'unitUsahas', 'coaOptions', 'productOptions', 'defaultDate', 'referencePreview', 'operatorName'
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

        $request->file('attachment')?->store('bukti-transaksi/' . $date->format('Y/m'), 'public');

        try {
            $service->catat([
                'tanggal' => $date->toDateString(),
                'unit_usaha_id' => (int) $unit->id,
                'akun_id' => (int) $account->id,
                'jenis' => $validated['tx_type'] === 'income' ? 'in' : 'out',
                'jumlah' => $amount,
                'keterangan' => $validated['notes'],
            ]);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $service->pesanError($e));
        }

        return redirect()->route('transaksi-keuangan.index')->with('success', 'Transaksi berhasil dicatat.');
    }
}
