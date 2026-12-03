<?php

namespace App\Http\Controllers;

use App\Models\MasterPelanggan;
use App\Models\UnitUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataPelangganLayananController extends Controller
{
    protected string $bumdesKode = 'ID-5301';

    public function index(Request $request): View
    {
        $unit = $this->selectedUnit($request);
        $this->ensureCustomers($unit);
        $search = trim((string) $request->input('q', ''));
        $kategori = (string) $request->input('kategori', '');
        $dusun = (string) $request->input('dusun', '');
        $status = (string) $request->input('status', '');
        $page = max(1, (int) $request->input('page', 1));

        $rows = MasterPelanggan::query()
            ->where('unit_usaha_id', $unit->id)
            ->orderBy('id')
            ->get()
            ->map(fn (MasterPelanggan $customer): array => $this->presentCustomer($customer));

        $filtered = $rows->filter(function (array $row) use ($search, $kategori, $dusun, $status): bool {
            if ($kategori !== '' && $row['kategori_kode'] !== $kategori) {
                return false;
            }
            if ($dusun !== '' && $row['dusun_key'] !== $dusun) {
                return false;
            }
            if ($status !== '' && $row['status_key'] !== $status) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $row['no_pelanggan'],
                    $row['no_meter'],
                    $row['nama'],
                    $row['kontak'],
                    $row['rt_rw'],
                    $row['dusun_nama'],
                    $row['nik'],
                ]));
                return str_contains($haystack, strtolower($search));
            }
            return true;
        })->values();

        $perPage = 10;
        $lastPage = max(1, (int) ceil($filtered->count() / $perPage));
        $page = min($page, $lastPage);
        $customers = $filtered->forPage($page, $perPage)->values();
        $total = $rows->count();
        $active = $rows->where('status_key', 'aktif')->count();
        $sealed = $rows->where('status_key', 'segel')->count();
        $meterTotal = $rows->sum(fn (array $row): float => (float) $row['meter_akhir_value']);
        $from = $filtered->isEmpty() ? 0 : (($page - 1) * $perPage) + 1;
        $to = min($page * $perPage, $filtered->count());

        return view('pelanggan.index', [
            'customers' => $customers,
            'unit' => $unit,
            'units' => $this->serviceUnits(),
            'searchQuery' => $search,
            'selectedKategori' => $kategori,
            'selectedDusun' => $dusun,
            'selectedStatus' => $status,
            'currentPage' => $page,
            'lastPage' => $lastPage,
            'totalFiltered' => $filtered->count(),
            'displayFrom' => $from,
            'displayTo' => $to,
            'nextCustomerCode' => $this->nextCustomerCode($unit),
            'kategoriOptions' => $this->kategoriOptions(),
            'dusunOptions' => $this->dusunOptions(),
            'summary' => [
                'total_sr' => $total,
                'growth_text' => 'Data tersimpan di server',
                'aktif_sr' => $active,
                'rasio_aktif' => $total > 0 ? number_format(($active / $total) * 100, 1, ',', '.') . '%' : '0%',
                'segel_sr' => $sealed,
                'pemakaian_lalu' => number_format($meterTotal, 0, ',', '.'),
                'rerata_sr' => $total > 0 ? number_format($meterTotal / $total, 1, ',', '.') . ' m³' : '0 m³',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $unit = $this->selectedUnit($request);
        $validated = $request->validate([
            'unit_id' => ['required', 'integer', Rule::in([$unit->id])],
            'no_pelanggan' => ['required', 'string', 'max:30', 'unique:master_pelanggans,kode_pelanggan'],
            'no_meter' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:120'],
            'nik' => ['nullable', 'digits:16'],
            'kontak' => ['required', 'string', 'max:30'],
            'kategori' => ['required', Rule::in(array_keys($this->kategoriOptions()))],
            'dusun' => ['required', Rule::in(array_keys($this->dusunOptions()))],
            'rt_rw' => ['required', 'string', 'max:40'],
            'alamat' => ['nullable', 'string', 'max:255'],
        ]);

        $duplicateMeter = MasterPelanggan::where('unit_usaha_id', $unit->id)
            ->where('no_meteran', trim($validated['no_meter']))
            ->exists();
        if ($duplicateMeter) {
            return back()->withErrors(['no_meter' => 'Nomor meter sudah terdaftar pada unit ini.'])->withInput();
        }

        $category = $this->kategoriOptions()[$validated['kategori']];
        $dusun = $this->dusunOptions()[$validated['dusun']];
        MasterPelanggan::create([
            'unit_usaha_id' => $unit->id,
            'bumdes_kode' => $this->bumdesKode,
            'unit_kode' => $this->unitKey($unit),
            'kode_pelanggan' => trim($validated['no_pelanggan']),
            'no_meteran' => trim($validated['no_meter']),
            'nama_pelanggan' => trim($validated['nama']),
            'nik' => $validated['nik'] ?? null,
            'keterangan_identitas' => $validated['nik'] ? 'NIK: ' . $validated['nik'] : null,
            'inisial' => MasterPelanggan::makeInitials($validated['nama']),
            'is_institusi_sosial' => $validated['kategori'] === 'F1',
            'no_telepon' => trim($validated['kontak']),
            'alamat_domisili' => trim(implode(', ', array_filter([$validated['alamat'] ?? null, $validated['rt_rw'], $dusun['nama']]))),
            'rt_rw' => trim($validated['rt_rw']),
            'dusun_key' => $validated['dusun'],
            'dusun_nama' => $dusun['nama'],
            'golongan_kode' => $category['kode'],
            'golongan_nama' => $category['label'],
            'tarif_label' => $category['tarif'],
            'meter_akhir' => 0,
            'meter_status' => 'Baru',
            'is_sealed' => false,
            'status' => 'aktif',
        ]);

        return redirect()
            ->route('pelanggan-layanan.index', ['unit_id' => $unit->id])
            ->with('success', 'Pelanggan baru ' . $validated['nama'] . ' (' . $validated['no_pelanggan'] . ') berhasil ditambahkan.');
    }

    public function unduhTemplateImpor(Request $request): Response
    {
        $unit = $this->selectedUnit($request);
        $csv = "\xEF\xBB\xBF" . "no_pelanggan,no_meter,nama,nik,kontak,kategori,dusun,rt_rw,alamat\r\n";
        $csv .= $this->nextCustomerCode($unit) . ",MTR-2026-0001,Nama Pelanggan,,08xxxxxxxxxx,R1,krajan,RT 01 / RW 01,Alamat sambungan\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Template_Impor_Pelanggan_Layanan.csv"',
        ]);
    }

    private function selectedUnit(Request $request): UnitUsaha
    {
        $units = $this->serviceUnits();
        abort_if($units->isEmpty(), 404, 'Belum ada unit layanan aktif.');
        $id = (int) $request->input('unit_id', $units->first()->id);
        return $units->firstWhere('id', $id) ?: $units->first();
    }

    private function serviceUnits(): Collection
    {
        return UnitUsaha::where('bumdes_kode', $this->bumdesKode)
            ->where('status', 'aktif')
            ->where('kategori', 'Air Bersih')
            ->orderBy('id')
            ->get();
    }

    private function ensureCustomers(UnitUsaha $unit): void
    {
        $unitKey = $this->unitKey($unit);
        $query = MasterPelanggan::where('bumdes_kode', $this->bumdesKode)->where('unit_kode', $unitKey);
        if ($query->exists()) {
            MasterPelanggan::where('unit_kode', $unitKey)->whereNull('unit_usaha_id')->update(['unit_usaha_id' => $unit->id]);
            return;
        }

        if ($unitKey !== 'pam') {
            return;
        }

        foreach (MasterPelanggan::defaultSeedData() as $row) {
            unset($row['id']);
            $row['unit_usaha_id'] = $unit->id;
            $row['nik'] = null;
            $row['rt_rw'] = null;
            $row['dusun_key'] = null;
            $row['dusun_nama'] = null;
            $row['meter_akhir'] = 0;
            $row['meter_status'] = $row['status'] === 'aktif' ? 'Normal' : 'Terkunci';
            $row['is_sealed'] = $row['status'] !== 'aktif';
            MasterPelanggan::create($row);
        }
    }

    private function presentCustomer(MasterPelanggan $customer): array
    {
        $category = $this->categoryFor($customer);
        $dusun = $this->dusunFor($customer);
        $sealed = (bool) $customer->is_sealed || $customer->status !== 'aktif';
        $meter = (float) ($customer->meter_akhir ?? 0);

        return [
            'no_pelanggan' => $customer->kode_pelanggan,
            'no_meter' => $customer->no_meteran,
            'nama' => $customer->nama_pelanggan,
            'nik' => (string) ($customer->nik ?? ''),
            'kontak' => $customer->no_telepon,
            'kontak_icon' => $customer->no_telepon === '-' ? 'call' : 'chat',
            'kontak_icon_class' => $customer->no_telepon === '-' ? 'text-outline' : 'text-secondary',
            'kategori_kode' => $category['kode'],
            'kategori_label' => $category['label'],
            'tarif_label' => $customer->tarif_label,
            'tarif_free' => $category['kode'] === 'F1',
            'rt_rw' => $customer->rt_rw ?: $this->addressPart($customer->alamat_domisili, 0),
            'dusun_key' => $dusun['key'],
            'dusun_nama' => $dusun['nama'],
            'meter_akhir' => number_format($meter, 0, ',', '.') . ' m³',
            'meter_akhir_value' => $meter,
            'meter_status' => $customer->meter_status ?: ($sealed ? 'Terkunci' : 'Normal'),
            'meter_status_class' => $sealed ? 'text-error' : 'text-secondary',
            'status_key' => $sealed ? 'segel' : 'aktif',
            'status_label' => $sealed ? 'Nonaktif (Segel)' : 'Aktif',
            'is_sealed' => $sealed,
        ];
    }

    private function categoryFor(MasterPelanggan $customer): array
    {
        $label = strtolower((string) ($customer->golongan_nama . ' ' . $customer->tarif_label));
        if ($customer->is_institusi_sosial || str_contains($label, 'sosial')) {
            return ['kode' => 'F1', 'label' => 'Fasilitas Sosial (F-1)'];
        }
        if (str_contains($label, 'niaga')) {
            return ['kode' => 'N1', 'label' => 'Niaga Kecil (N-1)'];
        }
        if (str_contains($label, '3.200') || str_contains($label, '3.2')) {
            return ['kode' => 'R2', 'label' => 'Warga Luar Desa (R-2)'];
        }
        return ['kode' => 'R1', 'label' => 'Warga Desa (R-1)'];
    }

    private function dusunFor(MasterPelanggan $customer): array
    {
        if ($customer->dusun_key && isset($this->dusunOptions()[$customer->dusun_key])) {
            return ['key' => $customer->dusun_key, 'nama' => $customer->dusun_nama ?: $this->dusunOptions()[$customer->dusun_key]['nama']];
        }
        $address = strtolower((string) $customer->alamat_domisili);
        $key = str_contains($address, 'sendang') ? 'sendang' : (str_contains($address, 'pasar') || str_contains($address, 'sukamaju') ? 'sukamaju' : 'krajan');
        return ['key' => $key, 'nama' => $this->dusunOptions()[$key]['nama']];
    }

    private function nextCustomerCode(UnitUsaha $unit): string
    {
        $number = MasterPelanggan::where('unit_usaha_id', $unit->id)->count() + 1;
        do {
            $code = 'CUST-' . ($this->unitKey($unit) === 'pam' ? 'TRT' : strtoupper(substr($this->unitKey($unit), 0, 3))) . '-' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $number++;
        } while (MasterPelanggan::where('kode_pelanggan', $code)->exists());
        return $code;
    }

    private function unitKey(UnitUsaha $unit): string
    {
        return $unit->id === 1 ? 'pam' : strtolower((string) ($unit->nama_singkat ?: $unit->kode_unit));
    }

    private function addressPart(?string $address, int $part): string
    {
        return trim((string) (explode(',', (string) $address)[$part] ?? '-')) ?: '-';
    }

    private function kategoriOptions(): array
    {
        return [
            'R1' => ['kode' => 'rt', 'label' => 'Warga Desa (R-1)', 'tarif' => 'Rp 2.500 / m³'],
            'R2' => ['kode' => 'rt', 'label' => 'Warga Luar Desa (R-2)', 'tarif' => 'Rp 3.200 / m³'],
            'N1' => ['kode' => 'niaga', 'label' => 'Niaga Kecil (N-1)', 'tarif' => 'Rp 4.500 / m³'],
            'F1' => ['kode' => 'sosial', 'label' => 'Fasilitas Sosial (F-1)', 'tarif' => 'Bebas Tarif (Rp 0)'],
        ];
    }

    private function dusunOptions(): array
    {
        return [
            'krajan' => ['nama' => 'Dusun Krajan Barat'],
            'sukamaju' => ['nama' => 'Dusun Sukamaju Tengah'],
            'sendang' => ['nama' => 'Dusun Sendang'],
        ];
    }
}
