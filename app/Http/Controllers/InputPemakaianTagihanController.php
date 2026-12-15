<?php

namespace App\Http\Controllers;

use App\Models\MasterData;
use App\Models\MasterPelanggan;
use App\Models\TagihanLayanan;
use App\Models\TemplateLayananConfig;
use App\Models\UnitUsaha;
use App\Services\TagihanService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class InputPemakaianTagihanController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $unit = $this->selectedUnit($request);
        $customers = $this->customers($unit);

        if ($customers->isEmpty()) {
            return redirect()
                ->route('pelanggan-layanan.index', ['unit_id' => $unit->id])
                ->with('error', 'Belum ada pelanggan aktif pada unit ini. Tambahkan pelanggan layanan terlebih dahulu.');
        }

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
            'profile' => DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first(),
            'customers' => $customers->map(fn (MasterPelanggan $item) => $this->presentCustomer($item, $unit, $config, $period['key']))->values(),
            'customer' => $this->presentCustomer($customer, $unit, $config, $period['key']),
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

    public function terbitkan(Request $request, TagihanService $service)
    {
        return $this->save($request, 'posted', $service);
    }

    public function simpanDraf(Request $request, TagihanService $service)
    {
        return $this->save($request, 'draft', $service);
    }

    private function save(Request $request, string $status, TagihanService $service)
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
        if ($existing && $existing->paid_at) {
            return $this->errorResponse($request, 'Tagihan periode ini sudah lunas dan tidak dapat dicatat ulang.');
        }
        if ($existing) {
            return $this->errorResponse($request, 'Tagihan periode ini sudah terbit dan tidak boleh diubah dari halaman ini.');
        }

        $calc = $this->calculate($customer, $meterAwal, $meterAkhir, $unit, $config, $period);

        // Skema resmi tidak menyimpan draf tagihan: simpan sementara di sesi.
        if ($status === 'draft') {
            session(["tagihan_draft.{$customer->id}.{$period['key']}" => [
                'meter_awal' => $meterAwal,
                'meter_akhir' => $meterAkhir,
                'saved_at' => now()->toDateTimeString(),
            ]]);

            $message = "Draf pencatatan meter {$customer->kode_pelanggan} berhasil disimpan.";

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'invoice_number' => null,
                    'total_formatted' => $calc['total_formatted'],
                    'status_label' => 'Draf Tersimpan',
                    'transaksi_nomor' => null,
                    'message' => $message,
                ]);
            }

            return redirect()->route('catat-meter-tagihan', [
                'unit_id' => $unit->id,
                'customer_id' => $customer->id,
                'periode' => $period['key'],
            ])->with('success', $message);
        }

        try {
            $periodeId = $service->periodeId((int) $unit->id, $period['key'], $period['jatuh_tempo_iso']);
            $tagihanId = $service->catatPemakaian(
                (int) $customer->id,
                $periodeId,
                (int) round($meterAwal),
                (int) round($meterAkhir)
            );
        } catch (Throwable $e) {
            return $this->errorResponse($request, $service->pesanError($e));
        }

        session()->forget("tagihan_draft.{$customer->id}.{$period['key']}");

        $tagihan = DB::table('tagihan')->where('tagihan_id', $tagihanId)->first();
        $invoice = $tagihan->nomor_tagihan ?? $this->invoiceNumber($unit, $customer, $period['key'], $config);
        $total = (float) ($tagihan->jumlah_tagihan ?? $calc['total']);
        $message = "Invoice {$invoice} terbit, tersimpan, dan tercatat di Buku Kas Besar.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'invoice_number' => $invoice,
                'total_formatted' => $this->rupiah($total),
                'status_label' => 'Terbit (Posted)',
                'transaksi_nomor' => null,
                'message' => $message,
            ]);
        }

        return redirect()->route('catat-meter-tagihan', [
            'unit_id' => $unit->id,
            'customer_id' => $customer->id,
            'periode' => $period['key'],
        ])->with('success', $message);
    }

    private function calculate(MasterPelanggan $customer, float $meterAwal, float $meterAkhir, UnitUsaha $unit, ?TemplateLayananConfig $config, array $period): array
    {
        $tariff = $this->resolveTariff($customer, $unit, $config, $period['key']);
        $volume = max(0, $meterAkhir - $meterAwal);
        $blok1Vol = $tariff['is_social'] ? $volume : min(10, $volume);
        $blok2Vol = $tariff['is_social'] ? 0 : max(0, $volume - 10);
        $blok1Total = $blok1Vol * $tariff['blok1_rate'];
        $blok2Total = $blok2Vol * $tariff['blok2_rate'];

        // Stored procedure resmi tidak menambahkan denda saat tagihan diterbitkan.
        // Pratinjau harus mengikuti angka final yang akan disimpan.
        $denda = 0;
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
     * Tarif resmi yang dipakai stored procedure untuk kategori pelanggan dan periode.
     */
    private function officialTariff(MasterPelanggan $customer, string $periodKey): ?object
    {
        $kategoriId = DB::table('pelanggan')
            ->where('pelanggan_id', $customer->id)
            ->value('kategori_pelanggan_id');

        if (! $kategoriId) {
            return null;
        }

        try {
            $periodEnd = Carbon::createFromFormat('!Y-m', $periodKey)->endOfMonth()->toDateString();
        } catch (Throwable) {
            $periodEnd = now()->endOfMonth()->toDateString();
        }

        return DB::table('tarif')
            ->where('kategori_pelanggan_id', $kategoriId)
            ->whereDate('berlaku_mulai', '<=', $periodEnd)
            ->orderByDesc('berlaku_mulai')
            ->first();
    }

    /**
     * Urutan sumber tarif:
     * 1. Tarif resmi pada tabel `tarif` (sama dengan stored procedure).
     * 2. Katalog layanan yang tersimpan di tabel master_data.
     * 3. Tarif tersimpan pada data pelanggan di kolom tarif_label.
     * 4. Skema Perdes No. 04/2023 sebagai cadangan terakhir.
     */
    private function resolveTariff(MasterPelanggan $customer, UnitUsaha $unit, ?TemplateLayananConfig $config, ?string $periodKey = null): array
    {
        $periodKey = $periodKey ?: now()->format('Y-m');
        $official = $this->officialTariff($customer, $periodKey);

        if ($official) {
            $rate = (float) $official->tarif_per_m3;

            return [
                'blok1_rate' => $rate,
                'blok2_rate' => $rate,
                'beban' => (float) $official->biaya_tetap,
                'denda' => 0,
                'is_social' => (bool) $customer->is_institusi_sosial
                    || strtoupper((string) $customer->golongan_kode) === 'SOSIAL'
                    || str_contains(strtolower((string) $customer->golongan_nama), 'sosial'),
                'source' => 'Tarif resmi kategori ' . $customer->golongan_nama
                    . ' berlaku ' . Carbon::parse($official->berlaku_mulai)->translatedFormat('d M Y'),
            ];
        }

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
        if (! $label || ! preg_match('/(\d[\d.,]*)/', $label, $match)) {
            return null;
        }

        $value = (float) str_replace(['.', ','], '', $match[1]);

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

    private function presentCustomer(MasterPelanggan $customer, UnitUsaha $unit, ?TemplateLayananConfig $config, ?string $periodKey = null): array
    {
        $tariff = $this->resolveTariff($customer, $unit, $config, $periodKey);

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
