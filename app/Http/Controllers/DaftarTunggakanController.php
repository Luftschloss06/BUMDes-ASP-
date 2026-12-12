<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Models\MasterPelanggan;
use App\Models\TagihanLayanan;
use App\Models\UnitUsaha;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DaftarTunggakanController extends Controller
{
    use UnduhanXlsx;
    /**
     * Menampilkan halaman Daftar Tunggakan Layanan Air
     * dari tagihan riil yang sudah jatuh tempo dan belum lunas.
     */
    public function index(Request $request): View
    {
        Carbon::setLocale('id');

        $unit = $this->selectedUnit($request);
        $arrears = $this->buildArrears($unit);

        return view('tunggakan.index', [
            'unit' => $unit,
            'profile' => DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first(),
            'arrears' => $arrears,
            'summary' => $this->summary($unit, $arrears),
            'wilayahOptions' => $this->wilayahOptions($arrears),
            'periode_pemantauan' => 'Per ' . now()->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Ekspor daftar tunggakan riil ke CSV (kompatibel Excel).
     */
    public function export(Request $request): BinaryFileResponse|StreamedResponse
    {
        Carbon::setLocale('id');

        $unit = $this->selectedUnit($request);
        $items = $this->buildArrears($unit);
        $baseName = 'daftar-tunggakan-' . Str::slug($unit->nama_unit ?: 'unit-air') . '-' . now()->format('Y-m-d');

        $headers = [
            'No',
            'No Tagihan',
            'No Sambungan',
            'Seri Meter',
            'Nama Pelanggan',
            'WhatsApp',
            'Wilayah',
            'RT/RW',
            'Periode Tertunggak',
            'Durasi (Bulan)',
            'Pokok (Rp)',
            'Denda (Rp)',
            'Total Nominal (Rp)',
            'Jatuh Tempo',
            'Status Risiko',
        ];

        if ($this->bisaUnduhXlsx()) {
            $writer = (new XlsxWriter('Tunggakan'))->setWidths([6, 22, 20, 20, 30, 18, 22, 14, 26, 14, 16, 14, 18, 16, 20]);
            $writer->addTitleRow('DAFTAR TUNGGAKAN LAYANAN AIR - ' . mb_strtoupper($unit->nama_unit), count($headers));
            $writer->addMetaRow('Unit Usaha', $unit->nama_unit, count($headers));
            $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));

            $totalPokok = 0.0;
            $totalDenda = 0.0;
            $totalNominal = 0.0;

            $writer->addEmptyRow();
            $writer->addHeaderRow($headers);

            foreach ($items as $index => $row) {
                $totalPokok += (float) $row['pokok'];
                $totalDenda += (float) $row['denda'];
                $totalNominal += (float) $row['total'];

                $writer->addDataRow([
                    $index + 1,
                    $row['invoice_no'],
                    $row['customer_id'],
                    $row['meter_serial'],
                    $row['customer_name'],
                    $row['whatsapp_display'],
                    $row['dusun'],
                    $row['rt_rw'],
                    $row['periode'],
                    $row['duration_months'],
                    (float) $row['pokok'],
                    (float) $row['denda'],
                    (float) $row['total'],
                    $row['jatuh_tempo'],
                    $row['status_label'],
                ], [0, 9, 10, 11, 12]);
            }

            $writer->addEmptyRow();
            $writer->addTotalRow([
                'TOTAL ' . $items->count() . ' PELANGGAN',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                $totalPokok,
                $totalDenda,
                $totalNominal,
                '',
                '',
            ], 12);

            return $this->unduhXlsx($writer, $baseName . '.xlsx');
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$baseName.csv\"",
        ];

        $callback = function () use ($items) {
            $file = fopen('php://output', 'w');
            // BOM UTF-8 agar terbaca rapi di Microsoft Excel
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, [
                'No',
                'No Tagihan',
                'No Sambungan',
                'Seri Meter',
                'Nama Pelanggan',
                'WhatsApp',
                'Wilayah',
                'RT/RW',
                'Periode Tertunggak',
                'Durasi (Bulan)',
                'Pokok (Rp)',
                'Denda (Rp)',
                'Total Nominal (Rp)',
                'Jatuh Tempo',
                'Status Risiko',
            ]);

            foreach ($items as $row) {
                fputcsv($file, [
                    $row['id'],
                    $row['invoice_no'],
                    $row['customer_id'],
                    $row['meter_serial'],
                    $row['customer_name'],
                    $row['whatsapp_display'],
                    $row['dusun'],
                    $row['rt_rw'],
                    $row['periode'],
                    $row['duration_months'],
                    $row['pokok'],
                    $row['denda'],
                    $row['total'],
                    $row['jatuh_tempo'],
                    $row['status_label'],
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Simulasi pengiriman notifikasi pengingat WhatsApp (individu atau massal)
     * yang divalidasi terhadap tagihan tunggakan riil.
     */
    public function sendWhatsapp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => 'required|in:single,mass',
            'invoice_no' => 'nullable|string|max:80',
            'customer_name' => 'nullable|string|max:120',
            'tier' => 'nullable|string|max:30',
        ]);

        $unit = $this->selectedUnit($request);

        if ($validated['mode'] === 'mass') {
            $count = $this->buildArrears($unit)->count();

            return response()->json([
                'status' => 'success',
                'message' => $count > 0
                    ? 'Antrean notifikasi pengingat tagihan WhatsApp untuk ' . $count
                        . ' pelanggan menunggak telah dibuat melalui layanan pesan BUMDes.'
                    : 'Tidak ada pelanggan menunggak untuk dikirimi notifikasi.',
            ]);
        }

        $bill = $this->findOverdueBill($unit, (string) ($validated['invoice_no'] ?? ''));

        if (! $bill) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tagihan tunggakan tidak ditemukan atau sudah lunas.',
            ], 404);
        }

        $name = $bill->pelanggan?->nama_pelanggan ?: ($validated['customer_name'] ?? 'Pelanggan');
        $phone = $bill->pelanggan?->no_telepon ?: 'nomor terdaftar';

        return response()->json([
            'status' => 'success',
            'message' => 'Pesan peringatan ' . ($validated['tier'] ?? 'WA') . ' untuk '
                . $name . ' (' . $bill->nomor_invoice . ') berhasil dikirimkan ke ' . $phone . '.',
        ]);
    }

    /**
     * Simulasi penerbitan SP-3 & perintah penyegelan meteran fisik,
     * divalidasi terhadap tagihan tunggakan riil.
     */
    public function issueSeal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_no' => 'required|string|max:80',
            'customer_name' => 'nullable|string|max:120',
            'meter_serial' => 'nullable|string|max:60',
        ]);

        $unit = $this->selectedUnit($request);
        $bill = $this->findOverdueBill($unit, $validated['invoice_no']);

        if (! $bill) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tagihan tunggakan tidak ditemukan atau sudah lunas.',
            ], 404);
        }

        $name = $bill->pelanggan?->nama_pelanggan ?: ($validated['customer_name'] ?? 'Pelanggan');
        $meter = $bill->pelanggan?->no_meteran ?: ($validated['meter_serial'] ?? '-');

        return response()->json([
            'status' => 'success',
            'message' => 'Surat Peringatan Ketiga (SP-3) & Surat Perintah Kerja Penyegelan Meter '
                . $meter . ' atas nama ' . $name . ' berhasil diterbitkan.',
        ]);
    }

    /**
     * Mengelompokkan tagihan lewat jatuh tempo per pelanggan.
     */
    private function buildArrears(UnitUsaha $unit): Collection
    {
        $today = now()->startOfDay();

        $bills = TagihanLayanan::query()
            ->with('pelanggan')
            ->where('unit_usaha_id', $unit->id)
            ->where('status', 'posted')
            ->whereNull('paid_at')
            ->whereNotNull('jatuh_tempo')
            ->whereDate('jatuh_tempo', '<', $today->toDateString())
            ->orderBy('periode')
            ->orderBy('nomor_invoice')
            ->get();

        return $bills
            ->groupBy('master_pelanggan_id')
            ->map(fn (Collection $rows) => $this->presentRow($rows, $today))
            ->sortBy('jatuh_tempo_sort')
            ->values()
            ->map(function (array $row, int $index) {
                unset($row['jatuh_tempo_sort']);
                $row['id'] = $index + 1;

                return $row;
            });
    }

    /**
     * Menyusun satu baris tunggakan per pelanggan.
     */
    private function presentRow(Collection $rows, Carbon $today): array
    {
        /** @var TagihanLayanan $oldest */
        $oldest = $rows->first();
        $customer = $oldest->pelanggan;

        $pokok = $rows->sum(fn (TagihanLayanan $bill) => (float) $bill->total - (float) $bill->denda);
        $denda = $rows->sum(fn (TagihanLayanan $bill) => (float) $bill->denda);
        $total = $rows->sum(fn (TagihanLayanan $bill) => (float) $bill->total);

        $earliestPeriode = Carbon::createFromFormat('!Y-m', (string) $rows->min('periode'));
        $duration = max(1, (int) $earliestPeriode->copy()->startOfMonth()->diffInMonths($today));

        $earliestDue = $rows
            ->map(fn (TagihanLayanan $bill) => $bill->jatuh_tempo)
            ->filter()
            ->sort()
            ->first();

        $overdueDays = $earliestDue
            ? (int) $earliestDue->copy()->startOfDay()->diffInDays($today)
            : 0;

        $wilayah = $this->dusunInfo($customer);
        $isCritical = $duration >= 3;

        [$durationLabel, $durationColor] = $this->durationMeta($duration);
        [$statusLabel, $statusBadge, $actionType] = $this->statusMeta($duration);

        return [
            'invoice_no' => $oldest->nomor_invoice,
            'invoice_list' => $rows->pluck('nomor_invoice')->values()->all(),
            'customer_id' => $customer?->kode_pelanggan ?? '-',
            'meter_serial' => $customer?->no_meteran ?: '-',
            'customer_name' => $customer?->nama_pelanggan ?? '-',
            'whatsapp_raw' => $this->phoneRaw($customer?->no_telepon),
            'whatsapp_display' => $this->phoneDisplay($customer?->no_telepon),
            'dusun' => $wilayah['name'],
            'wilayah_key' => $wilayah['key'],
            'rt_rw' => $this->rtRw($customer),
            'periode' => $this->periodLabel($rows),
            'duration_months' => $duration,
            'duration_label' => $durationLabel,
            'duration_color' => $durationColor,
            'pokok' => $pokok,
            'pokok_formatted' => 'Pokok: ' . $this->rupiah($pokok),
            'denda' => $denda,
            'denda_formatted' => 'Denda: ' . $this->rupiah($denda),
            'denda_color' => $duration >= 2 ? 'text-error font-semibold' : 'text-tertiary',
            'total' => $total,
            'total_formatted' => $this->rupiah($total),
            'total_class' => $isCritical
                ? 'font-body-semibold text-body-semibold text-error text-[16px] font-bold'
                : 'font-body-semibold text-body-semibold text-error text-[15px]',
            'jatuh_tempo' => $earliestDue?->translatedFormat('d M Y') ?? '-',
            'jatuh_tempo_sort' => $earliestDue?->timestamp ?? 0,
            'terlewat_label' => $overdueDays > 0
                ? 'Terlewat ' . $overdueDays . ' Hari'
                : 'Jatuh tempo hari ini',
            'terlewat_color' => $duration >= 3
                ? 'text-error font-bold'
                : ($duration === 2 ? 'text-error font-medium' : 'text-tertiary font-medium'),
            'status_label' => $statusLabel,
            'status_badge_class' => $statusBadge,
            'is_critical' => $isCritical,
            'action_type' => $actionType,
        ];
    }

    /**
     * Ringkasan metrik tunggakan dari data riil.
     */
    private function summary(UnitUsaha $unit, Collection $rows): array
    {
        $count = $rows->count();
        $totalPelanggan = MasterPelanggan::where('unit_usaha_id', $unit->id)
            ->where('status', 'aktif')
            ->count();

        $totalNominal = $rows->sum('total');
        $totalPokok = $rows->sum('pokok');
        $totalDenda = $rows->sum('denda');

        $satuBulan = $rows->where('duration_months', 1)->count();
        $duaBulan = $rows->where('duration_months', 2)->count();
        $kritis = $rows->filter(fn (array $row) => $row['duration_months'] >= 3)->count();

        $wilayahCount = $rows->groupBy('wilayah_key')->map->count()->sortDesc();

        $persen = $totalPelanggan > 0 ? round(($count / $totalPelanggan) * 100, 1) : 0.0;

        $postedTotal = (float) TagihanLayanan::where('unit_usaha_id', $unit->id)
            ->where('status', 'posted')
            ->sum('total');
        $paidTotal = (float) TagihanLayanan::where('unit_usaha_id', $unit->id)
            ->where('status', 'posted')
            ->whereNotNull('paid_at')
            ->sum('total');
        $rasio = $postedTotal > 0 ? round(($paidTotal / $postedTotal) * 100, 1) : 100.0;

        $dueDay = TagihanLayanan::where('unit_usaha_id', $unit->id)
            ->where('status', 'posted')
            ->whereNotNull('jatuh_tempo')
            ->pluck('jatuh_tempo')
            ->filter()
            ->map(fn ($date) => $date->day)
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first() ?: 20;

        return [
            'pelanggan_menunggak' => $count,
            'persentase_menunggak' => number_format($persen, 1, ',', '.')
                . '% dari total ' . $totalPelanggan,
            'wilayah_terdampak' => $wilayahCount->count() . ' Wilayah Dusun',
            'total_nominal' => $this->rupiah($totalNominal),
            'total_pokok' => 'Pokok: ' . $this->rupiah($totalPokok),
            'total_denda' => '+ Denda: ' . $this->rupiah($totalDenda),
            'tunggakan_kritis' => $kritis,
            'rasio_penagihan' => number_format($rasio, 1, ',', '.') . '%',
            'rasio_numeric' => $rasio,
            'sebaran' => [
                'satu_bulan' => $satuBulan,
                'dua_bulan' => $duaBulan,
                'kritis_tiga_bulan' => $kritis,
            ],
            'sebaran_total' => $count,
            'wilayah_count' => $wilayahCount->all(),
            'due_day' => $dueDay,
        ];
    }

    /**
     * Opsi filter wilayah dinamis dari data pelanggan.
     */
    private function wilayahOptions(Collection $rows): array
    {
        return $rows
            ->groupBy('wilayah_key')
            ->map(fn (Collection $group, string $key) => [
                'key' => $key,
                'label' => $group->first()['dusun'],
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();
    }

    private function durationMeta(int $duration): array
    {
        if ($duration >= 3) {
            return [$duration . ' Bulan Kritis', 'text-error font-bold flex items-center gap-0.5'];
        }

        if ($duration === 2) {
            return ['2 Bulan Menunggak', 'text-tertiary-container font-semibold'];
        }

        return ['1 Bulan Terlambat', 'text-tertiary font-medium'];
    }

    private function statusMeta(int $duration): array
    {
        if ($duration >= 3) {
            return ['Kritis / Segel', 'bg-error text-on-error font-bold gap-1', 'sp3'];
        }

        if ($duration === 2) {
            return ['Menunggak SP-2', 'bg-error-container/40 text-error font-semibold', 'sp2'];
        }

        return ['Terlambat', 'bg-tertiary-fixed text-on-tertiary-fixed font-semibold', 'wa'];
    }

    private function periodLabel(Collection $rows): string
    {
        $periods = $rows->pluck('periode')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->map(fn (string $periode) => Carbon::createFromFormat('!Y-m', $periode));

        if ($periods->isEmpty()) {
            return '-';
        }

        if ($periods->count() === 1) {
            return $periods->first()->translatedFormat('F Y');
        }

        $years = $periods->map(fn (Carbon $date) => $date->year)->unique()->values();

        if ($years->count() === 1) {
            $months = $periods->map(fn (Carbon $date) => $date->translatedFormat('M'))->all();
            $last = array_pop($months);

            return implode(', ', $months)
                . (count($months) ? ' & ' : '')
                . $last . ' ' . $years->first();
        }

        return $periods->map(fn (Carbon $date) => $date->translatedFormat('M Y'))->implode(', ');
    }

    private function dusunInfo(?MasterPelanggan $customer): array
    {
        $name = trim((string) $customer?->dusun_nama);

        if ($name === '') {
            $alamat = (string) $customer?->alamat_domisili;
            if (preg_match('/Dusun\s+([^,]+?)(?:\s+RT\b|,|$)/i', $alamat, $match)) {
                $name = trim($match[1]);
            }
        }

        if ($name === '') {
            $name = 'Lainnya';
        }

        $key = $customer?->dusun_key ?: Str::slug($name);

        return [
            'key' => $key ?: 'lainnya',
            'name' => $name,
        ];
    }

    private function rtRw(?MasterPelanggan $customer): string
    {
        $rtRw = trim((string) $customer?->rt_rw);

        if ($rtRw !== '') {
            return $rtRw;
        }

        $alamat = (string) $customer?->alamat_domisili;
        if (preg_match('/RT\s*\d+\s*\/?\s*RW\s*\d+/i', $alamat, $match)) {
            return strtoupper($match[0]);
        }

        return '-';
    }

    private function phoneRaw(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    private function phoneDisplay(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return '-';
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return implode('-', str_split($digits, 4));
    }

    private function findOverdueBill(UnitUsaha $unit, string $invoiceNo): ?TagihanLayanan
    {
        if ($invoiceNo === '') {
            return null;
        }

        return TagihanLayanan::with('pelanggan')
            ->where('unit_usaha_id', $unit->id)
            ->where('nomor_invoice', $invoiceNo)
            ->where('status', 'posted')
            ->whereNull('paid_at')
            ->whereDate('jatuh_tempo', '<', now()->toDateString())
            ->first();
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

    private function rupiah(float|int $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}
