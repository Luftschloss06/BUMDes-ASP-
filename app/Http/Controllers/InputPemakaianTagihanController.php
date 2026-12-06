<?php

namespace App\Http\Controllers;

use App\Models\AkunKeuangan;
use App\Models\MasterData;
use App\Models\MasterPelanggan;
use App\Models\TagihanLayanan;
use App\Models\TemplateLayananConfig;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiJurnal;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InputPemakaianTagihanController extends Controller
{
    public function index(Request $request): View
    {
        $unit = $this->selectedUnit($request);
        $customers = $this->customers($unit);
        abort_if($customers->isEmpty(), 404, 'Belum ada pelanggan layanan aktif pada unit ini.');

        $config = $this->config($unit);
        $period = $this->period($request->input('periode'), $config);
        $customer = $customers->firstWhere('id', (int) $request->input('customer_id', $customers->first()->id)) ?: $customers->first();
        $existing = $this->existingBill($customer, $period['key']);
        $meterAwal = (float) ($existing?->meter_awal ?? $customer->meter_akhir ?? 0);
        $meterAkhir = (float) ($existing?->meter_akhir ?? $meterAwal);
        $calc = $this->calculate($customer, $meterAwal, $meterAkhir, $unit, $config, $period);
        $invoice = $existing?->nomor_invoice ?: $this->invoiceNumber($unit, $customer, $period['key'], $config);

        return view('tagihan.input', [
            'returnUrl' => $this->returnUrl($request, $unit),
            'unit' => $unit,
            'profile' => DB::table('bumdes_profiles')->first(),
            'customers' => $customers->map(fn (MasterPelanggan $item) => $this->presentCustomer($item, $unit, $config))->values(),
            'customer' => $this->presentCustomer($customer, $unit, $config),
            'meterAwal' => $meterAwal,
            'meterAkhir' => $meterAkhir,
            'calc' => $calc,
            'invoiceNumber' => $invoice,
            'statusTagihan' => match ($existing?->status) {
                'posted' => 'Terbit (Posted)',
                'draft' => 'Draf Tersimpan',
                default => 'Draf Siap Terbit',
            },
            'hasPosted' => $existing?->status === 'posted',
            'existingInvoice' => $existing?->nomor_invoice,
            'config' => $config,
            'periode' => $period,
        ]);
    }

    public function terbitkan(Request $request)
    {
        return $this->save($request, 'posted');
    }

    public function simpanDraf(Request $request)
    {
        return $this->save($request, 'draft');
    }

    private function save(Request $request, string $status)
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:unit_usahas,id'],
            'customer_id' => ['required', 'integer', 'exists:master_pelanggans,id'],
            'meter_akhir' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $unit = UnitUsaha::whereKey($validated['unit_id'])->where('status', 'aktif')->where('kategori', 'Air Bersih')->firstOrFail();
        $customer = MasterPelanggan::whereKey($validated['customer_id'])
            ->where('unit_usaha_id', $unit->id)
            ->where('status', 'aktif')
            ->firstOrFail();
        $config = $this->config($unit);
        $period = $this->period($request->input('periode'), $config);
        $meterAwal = (float) ($customer->meter_akhir ?? 0);
        $meterAkhir = (float) $validated['meter_akhir'];

        if ($customer->is_sealed) {
            return $this->errorResponse($request, 'Tagihan tidak dapat diterbitkan karena meter pelanggan masih tersegel.');
        }
        if ($meterAkhir < $meterAwal) {
            return $this->errorResponse($request, 'Meter akhir tidak boleh lebih kecil dari meter awal (' . $meterAwal . ' m³).');
        }

        $existing = $this->existingBill($customer, $period['key']);
        if ($existing?->status === 'posted') {
            return $this->errorResponse($request, 'Tagihan periode ini sudah terbit dan tidak boleh diubah dari halaman ini.');
        }

        $calc = $this->calculate($customer, $meterAwal, $meterAkhir, $unit, $config, $period);
        $invoice = $existing?->nomor_invoice ?: $this->invoiceNumber($unit, $customer, $period['key'], $config);

        $tagihan = DB::transaction(function () use ($customer, $unit, $period, $meterAwal, $meterAkhir, $calc, $status, $invoice): TagihanLayanan {
            $tagihan = TagihanLayanan::updateOrCreate(
                ['master_pelanggan_id' => $customer->id, 'periode' => $period['key']],
                [
                    'unit_usaha_id' => $unit->id,
                    'nomor_invoice' => $invoice,
                    'meter_awal' => $meterAwal,
                    'meter_akhir' => $meterAkhir,
                    'volume' => $calc['volume'],
                    'blok1_total' => $calc['blok1_total'],
                    'blok2_total' => $calc['blok2_total'],
                    'beban_tetap' => $calc['beban_tetap'],
                    'denda' => $calc['denda'],
                    'total' => $calc['total'],
                    'jatuh_tempo' => $period['jatuh_tempo_iso'],
                    'status' => $status,
                    'created_by' => auth()->id(),
                    'posted_at' => $status === 'posted' ? now() : null,
                ]
            );

            if ($status === 'posted') {
                $customer->update([
                    'meter_akhir' => $meterAkhir,
                    'meter_status' => 'Tercatat ' . $period['nama'],
                ]);

                if (! $tagihan->transaksi_keuangan_id) {
                    $transaksi = $this->postToLedger($tagihan, $customer, $unit, $period, $calc);
                    $tagihan->update(['transaksi_keuangan_id' => $transaksi->id]);
                }
            }

            return $tagihan->fresh();
        });

        $message = $status === 'posted'
            ? "Invoice {$invoice} terbit, tersimpan, dan tercatat di Buku Kas Besar."
            : "Draf pencatatan meter {$customer->kode_pelanggan} berhasil disimpan.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'invoice_number' => $invoice,
                'total_formatted' => $calc['total_formatted'],
                'status_label' => $status === 'posted' ? 'Terbit (Posted)' : 'Draf Tersimpan',
                'transaksi_nomor' => $tagihan->transaksi_keuangan_id ? optional($tagihan->transaksi)->nomor_transaksi : null,
                'message' => $message,
            ]);
        }

        return redirect()->route('catat-meter-tagihan', [
            'unit_id' => $unit->id,
            'customer_id' => $customer->id,
            'periode' => $period['key'],
        ])->with('success', $message);
    }

    private function postToLedger(TagihanLayanan $tagihan, MasterPelanggan $customer, UnitUsaha $unit, array $period, array $calc): TransaksiKeuangan
    {
        $tanggal = now();
        $sequence = TransaksiKeuangan::whereDate('tanggal_transaksi', $tanggal->toDateString())->count() + 1;
        $nomorTransaksi = sprintf('TRX-TRT-%s-%03d', $tanggal->format('Ymd'), $sequence);
        $nomorJurnal = 'JRN-' . $tanggal->format('Ymd') . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

        $pendapatan = AkunKeuangan::where('kode_akun', '4-101')->first()
            ?: AkunKeuangan::where('jenis_arus', 'in')->orderBy('kode_akun')->firstOrFail();

        $nominal = (float) $tagihan->total;
        $uraian = 'Tagihan ' . $tagihan->nomor_invoice . ' - ' . $customer->nama_pelanggan . ' (' . $period['nama'] . ', ' . $calc['volume'] . ' m³)';

        $transaksi = TransaksiKeuangan::create([
            'nomor_transaksi' => $nomorTransaksi,
            'nomor_jurnal' => $nomorJurnal,
            'nomor_kuitansi' => 'KWT-' . $tanggal->format('Ymd') . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'tanggal_transaksi' => $tanggal,
            'unit_usaha_id' => $unit->id,
            'akun_keuangan_id' => $pendapatan->id,
            'jenis_arus' => 'in',
            'metode_pembayaran' => 'Tagihan Layanan',
            'pelanggan_nama' => $customer->nama_pelanggan,
            'pelanggan_kode' => $customer->kode_pelanggan,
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
            'kode_akun' => '1-101',
            'nama_akun' => 'Kas di Tangan',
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

        TransaksiAuditLog::create([
            'transaksi_keuangan_id' => $transaksi->id,
            'aksi' => 'CREATED',
            'judul' => 'Penerbitan tagihan layanan',
            'ikon' => 'receipt_long',
            'warna_badge' => 'primary',
            'aktor_nama' => $transaksi->pencatat_nama,
            'aktor_kode' => $transaksi->pencatat_kode,
            'aktor_peran' => 'Pengelola BUMDes',
            'catatan' => 'Tagihan ' . $tagihan->nomor_invoice . ' terbit melalui Modul Catat Pemakaian & Tagihan.',
            'status_label' => 'Terverifikasi',
            'waktu_kejadian' => now(),
            'data_baru' => $transaksi->toArray(),
        ]);

        return $transaksi;
    }

    private function calculate(MasterPelanggan $customer, float $meterAwal, float $meterAkhir, UnitUsaha $unit, ?TemplateLayananConfig $config, array $period): array
    {
        $tariff = $this->resolveTariff($customer, $unit, $config);
        $volume = max(0, $meterAkhir - $meterAwal);
        $blok1Vol = $tariff['is_social'] ? $volume : min(10, $volume);
        $blok2Vol = $tariff['is_social'] ? 0 : max(0, $volume - 10);
        $blok1Total = $blok1Vol * $tariff['blok1_rate'];
        $blok2Total = $blok2Vol * $tariff['blok2_rate'];
        $denda = 0;
        if ($tariff['denda'] > 0 && now()->startOfDay()->gt(Carbon::parse($period['jatuh_tempo_iso'])->startOfDay())) {
            $denda = $tariff['denda'];
        }
        $total = $blok1Total + $blok2Total + $tariff['beban'] + $denda;

        return [
            'volume' => $volume,
            'blok1_vol' => $blok1Vol,
            'blok2_vol' => $blok2Vol,
            'blok1_rate' => $tariff['blok1_rate'],
            'blok2_rate' => $tariff['blok2_rate'],
            'blok1_total' => $blok1Total,
            'blok2_total' => $blok2Total,
            'beban_tetap' => $tariff['beban'],
            'denda' => $denda,
            'total' => $total,
            'blok1_formatted' => $this->rupiah($blok1Total),
            'blok2_formatted' => $this->rupiah($blok2Total),
            'beban_formatted' => $this->rupiah($tariff['beban']),
            'denda_formatted' => $this->rupiah($denda),
            'total_formatted' => $this->rupiah($total),
            'terbilang' => $this->terbilangRupiah((int) $total),
            'invoice_format' => $config?->invoice_format,
            'sumber_tarif' => $tariff['source'],
        ];
    }

    /**
     * Urutan sumber tarif:
     * 1. Katalog layanan (Modul 22) yang tersimpan di tabel master_data.
     * 2. Tarif tersimpan pada data pelanggan (Modul 23) di kolom tarif_label.
     * 3. Skema Perdes No. 04/2023 sebagai cadangan terakhir.
     */
    private function resolveTariff(MasterPelanggan $customer, UnitUsaha $unit, ?TemplateLayananConfig $config): array
    {
        $code = strtoupper((string) $customer->golongan_kode);
        $name = strtolower((string) $customer->golongan_nama);
        $denda = (float) ($config?->denda_keterlambatan ?? 0);
        $isSocial = (bool) $customer->is_institusi_sosial || $code === 'SOSIAL' || str_contains($name, 'sosial');

        $service = MasterData::where('unit_usaha_id', $unit->id)
            ->where('category', 'layanan')
            ->where('status', 'active')
            ->where(function ($query) use ($code, $customer) {
                $query->whereRaw('UPPER(code) = ?', [$code])
                    ->orWhere('name', $customer->golongan_nama);
            })
            ->first();

        if ($service) {
            $rate = (float) $service->price;

            return [
                'blok1_rate' => $rate,
                'blok2_rate' => $rate,
                'beban' => (float) $service->admin_fee,
                'denda' => $denda,
                'is_social' => $isSocial,
                'source' => 'Katalog layanan ' . $service->code,
            ];
        }

        $storedRate = $this->parseRupiahRate($customer->tarif_label);
        if ($storedRate !== null) {
            return [
                'blok1_rate' => $storedRate,
                'blok2_rate' => $storedRate,
                'beban' => 0,
                'denda' => $denda,
                'is_social' => $isSocial,
                'source' => 'Tarif pelanggan ' . $customer->tarif_label,
            ];
        }

        if ($isSocial) {
            return [
                'blok1_rate' => 0,
                'blok2_rate' => 0,
                'beban' => 0,
                'denda' => $denda,
                'is_social' => true,
                'source' => 'Subsidi sosial',
            ];
        }

        if ($code === 'NIAGA' || str_contains($name, 'niaga')) {
            return [
                'blok1_rate' => 4500,
                'blok2_rate' => 4500,
                'beban' => 10000,
                'denda' => $denda,
                'is_social' => false,
                'source' => 'Skema niaga Perdes 04/2023',
            ];
        }

        return [
            'blok1_rate' => 2000,
            'blok2_rate' => 2500,
            'beban' => 5000,
            'denda' => $denda,
            'is_social' => false,
            'source' => 'Skema rumah tangga Perdes 04/2023',
        ];
    }

    /**
     * Mengambil nominal dari label tarif pelanggan, mis. "Rp 2.500 / m³" => 2500.
     */
    private function parseRupiahRate(?string $label): ?float
    {
        if (! $label || ! preg_match('/(\d[\d.]*)/', $label, $match)) {
            return null;
        }

        $value = (float) str_replace('.', '', $match[1]);

        return $value > 0 ? $value : null;
    }

    private function selectedUnit(Request $request): UnitUsaha
    {
        $units = UnitUsaha::where('status', 'aktif')->where('kategori', 'Air Bersih')->orderBy('id')->get();
        abort_if($units->isEmpty(), 404, 'Belum ada unit layanan aktif.');
        return $units->firstWhere('id', (int) $request->input('unit_id', $units->first()->id)) ?: $units->first();
    }

    /**
     * Halaman tujuan setelah pencatatan meter selesai.
     * Dibatasi pada route yang dikenal untuk menghindari open redirect.
     */
    private function returnUrl(Request $request, UnitUsaha $unit): string
    {
        return match ((string) $request->query('kembali', '')) {
            'daftar-tagihan' => route('daftar-tagihan'),
            'daftar-tunggakan' => route('daftar-tunggakan'),
            'catat-pembayaran-tagihan' => route('catat-pembayaran-tagihan'),
            default => route('pelanggan-layanan.index', ['unit_id' => $unit->id]),
        };
    }

    private function customers(UnitUsaha $unit): Collection
    {
        return MasterPelanggan::where('unit_usaha_id', $unit->id)->where('status', 'aktif')->orderBy('id')->get();
    }

    private function existingBill(MasterPelanggan $customer, string $periodKey): ?TagihanLayanan
    {
        return TagihanLayanan::where('master_pelanggan_id', $customer->id)->where('periode', $periodKey)->first();
    }

    private function config(UnitUsaha $unit): ?TemplateLayananConfig
    {
        return TemplateLayananConfig::where('unit_usaha_id', $unit->id)->first();
    }

    private function presentCustomer(MasterPelanggan $customer, UnitUsaha $unit, ?TemplateLayananConfig $config): array
    {
        $tariff = $this->resolveTariff($customer, $unit, $config);

        return [
            'id' => $customer->id,
            'kode' => $customer->kode_pelanggan,
            'nama' => $customer->nama_pelanggan,
            'inisial' => $customer->inisial ?: MasterPelanggan::makeInitials($customer->nama_pelanggan),
            'status' => ucfirst($customer->status),
            'no_meter' => $customer->no_meteran,
            'alamat' => $customer->alamat_domisili,
            'meter_akhir' => (float) $customer->meter_akhir,
            'meter_status' => $customer->meter_status ?: 'Belum dicatat',
            'is_sealed' => (bool) $customer->is_sealed,
            'kode_tarif' => strtoupper((string) $customer->golongan_kode),
            'nama_tarif' => $customer->golongan_nama,
            'kategori_singkat' => strtoupper((string) $customer->golongan_kode) . ' — ' . $customer->golongan_nama,
            'beban_text' => 'Beban Tetap: ' . $this->rupiah($tariff['beban']) . '/bln',
            'tarif_text' => $this->rupiah($tariff['blok1_rate']) . ' / m³',
            'sumber_tarif' => $tariff['source'],
        ];
    }

    private function period(?string $requested, ?TemplateLayananConfig $config): array
    {
        try {
            $date = $requested && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requested)
                ? Carbon::createFromFormat('!Y-m', $requested)
                : now()->startOfMonth();
        } catch (\Throwable) {
            $date = now()->startOfMonth();
        }

        $due = $date->copy()->addMonth();
        $dueDay = 20;
        if ($config?->jatuh_tempo) {
            if (preg_match('/(\d{1,2})/', $config->jatuh_tempo, $match)) {
                $dueDay = max(1, min(31, (int) $match[1]));
            } elseif (stripos($config->jatuh_tempo, 'akhir bulan') !== false) {
                $dueDay = $due->daysInMonth;
            }
        }
        $due->day(min($dueDay, $due->daysInMonth));

        Carbon::setLocale('id');
        return [
            'key' => $date->format('Y-m'),
            'nama' => $date->translatedFormat('F Y'),
            'siklus' => $config?->siklus_catat ?: 'Sesuai template layanan',
            'jatuh_tempo' => $due->translatedFormat('d F Y'),
            'jatuh_tempo_singkat' => $due->translatedFormat('d M Y'),
            'jatuh_tempo_iso' => $due->toDateString(),
            'petugas' => auth()->user()?->name ?: 'Pengelola BUMDes',
            'waktu_input' => now()->format('d M Y, H:i') . ' WIB',
        ];
    }

    private function invoiceNumber(UnitUsaha $unit, MasterPelanggan $customer, string $period, ?TemplateLayananConfig $config): string
    {
        $format = $config?->invoice_format ?: 'INV-[UNIT]-[YYYYMM]-[NO_PELANGGAN]';
        $invoice = str_replace(
            ['[UNIT]', '[YYYYMM]', '[YYYY]', '[MM]', '[NO_PELANGGAN]'],
            [strtoupper($unit->kode_unit), str_replace('-', '', $period), substr($period, 0, 4), substr($period, 5, 2), $customer->kode_pelanggan],
            $format
        );

        if (! str_contains($format, '[NO_PELANGGAN]')) {
            $invoice .= '-' . $customer->kode_pelanggan;
        }

        return substr($invoice, 0, 80);
    }

    private function errorResponse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $message], 422);
        }

        return back()->withErrors(['meter_akhir' => $message])->withInput();
    }

    private function rupiah(float|int $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }

    private function terbilangRupiah(int $angka): string
    {
        return $angka === 0 ? 'Nol Rupiah (Subsidi Penuh)' : trim($this->terbilang($angka)) . ' Rupiah';
    }

    private function terbilang(int $nilai): string
    {
        $huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($nilai < 12) return ' ' . $huruf[$nilai];
        if ($nilai < 20) return $this->terbilang($nilai - 10) . ' Belas';
        if ($nilai < 100) return $this->terbilang(intdiv($nilai, 10)) . ' Puluh' . $this->terbilang($nilai % 10);
        if ($nilai < 200) return ' Seratus' . $this->terbilang($nilai - 100);
        if ($nilai < 1000) return $this->terbilang(intdiv($nilai, 100)) . ' Ratus' . $this->terbilang($nilai % 100);
        if ($nilai < 2000) return ' Seribu' . $this->terbilang($nilai - 1000);
        if ($nilai < 1000000) return $this->terbilang(intdiv($nilai, 1000)) . ' Ribu' . $this->terbilang($nilai % 1000);
        if ($nilai < 1000000000) return $this->terbilang(intdiv($nilai, 1000000)) . ' Juta' . $this->terbilang($nilai % 1000000);
        return (string) $nilai;
    }
}
