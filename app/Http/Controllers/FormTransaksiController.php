<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormTransaksiRequest;
use App\Models\AkunKeuangan;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiJurnal;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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
            'income' => AkunKeuangan::where('jenis_arus', 'in')->orderBy('kode_akun')->get()->map(fn ($akun) => [
                'value' => $akun->kode_akun . ' | ' . $akun->nama_akun,
                'label' => $akun->kode_akun . ' | ' . $akun->nama_akun,
                'journalName' => $akun->nama_akun,
            ])->all(),
            'expense' => AkunKeuangan::where('jenis_arus', 'out')->orderBy('kode_akun')->get()->map(fn ($akun) => [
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

    public function store(StoreFormTransaksiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $date = Carbon::parse($validated['tx_date']);
        $amount = (float) $validated['amount_numeric'];
        [$coaCode, $coaName] = array_pad(array_map('trim', explode('|', $validated['coa_selection'], 2)), 2, $validated['coa_selection']);
        $unit = UnitUsaha::where('nama_unit', $validated['unit_usaha'])->firstOrFail();
        $account = AkunKeuangan::where('kode_akun', $coaCode)->firstOrFail();
        $sequence = TransaksiKeuangan::whereDate('tanggal_transaksi', $date->toDateString())->count() + 1;
        $nomor = sprintf('TRX-TRT-%s-%03d', $date->format('Ymd'), $sequence);
        $status = ($validated['action_type'] ?? 'posted') === 'draft' ? 'success' : 'success';
        $attachment = $request->file('attachment');
        $attachmentPath = $attachment?->store('bukti-transaksi/' . $date->format('Y/m'), 'public');
        $attachmentName = $attachment?->getClientOriginalName();

        DB::transaction(function () use ($validated, $date, $amount, $coaCode, $coaName, $unit, $account, $nomor, $status, $attachmentPath, $attachmentName, $sequence) {
            $trx = TransaksiKeuangan::create([
                'nomor_transaksi' => $nomor,
                'nomor_jurnal' => 'JRN-' . $date->format('Ymd') . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'tanggal_transaksi' => $date,
                'unit_usaha_id' => $unit->id,
                'akun_keuangan_id' => $account->id,
                'jenis_arus' => $validated['tx_type'] === 'income' ? 'in' : 'out',
                'uraian' => $validated['notes'],
                'nominal' => $amount,
                'pelanggan_nama' => $validated['customer_name'] ?? null,
                'lampiran_path' => $attachmentPath,
                'lampiran_nama' => $attachmentName,
                'pencatat_nama' => Auth::user()?->name ?? 'Pengelola BUMDes',
                'pencatat_jabatan' => 'Pengelola BUMDes',
                'status' => $status,
            ]);

            $rows = $validated['tx_type'] === 'income'
                ? [
                    ['posisi' => 'debit', 'kode_akun' => '1-101', 'nama_akun' => 'Kas di Tangan', 'debit' => $amount, 'kredit' => 0],
                    ['posisi' => 'kredit', 'kode_akun' => $coaCode, 'nama_akun' => $coaName, 'debit' => 0, 'kredit' => $amount],
                ]
                : [
                    ['posisi' => 'debit', 'kode_akun' => $coaCode, 'nama_akun' => $coaName, 'debit' => $amount, 'kredit' => 0],
                    ['posisi' => 'kredit', 'kode_akun' => '1-101', 'nama_akun' => 'Kas di Tangan', 'debit' => 0, 'kredit' => $amount],
                ];

            foreach ($rows as $index => $row) {
                TransaksiJurnal::create($row + ['transaksi_keuangan_id' => $trx->id, 'urutan' => $index + 1, 'sub_keterangan' => $validated['notes']]);
            }

            TransaksiAuditLog::create([
                'transaksi_keuangan_id' => $trx->id,
                'aksi' => 'CREATED',
                'judul' => 'Transaksi dicatat',
                'aktor_nama' => $trx->pencatat_nama,
                'aktor_peran' => 'Pengelola BUMDes',
                'catatan' => 'Transaksi baru dibuat melalui Form Tambah Transaksi.',
                'data_baru' => $trx->toArray(),
                'waktu_kejadian' => now(),
            ]);
        });

        return redirect()->route('transaksi-keuangan.index')->with('success', "Transaksi {$nomor} berhasil dicatat.");
    }
}
