<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMasterDataRequest;
use App\Models\MasterData;
use App\Models\UnitUsaha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDataFormController extends Controller
{
    /**
     * Daftar Data Master (Placeholder halaman indeks)
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('data-master.create');
    }

    /**
     * Menampilkan Form Tambah Data Master Baru (UC-07)
     */
    public function create(): View
    {
        $unitUsahas = collect();

        if (Schema::hasTable('unit_usahas')) {
            $unitUsahas = UnitUsaha::where('status', 'aktif')->orderBy('id')->get()
                ->map(function (UnitUsaha $unit) {
                    $unit->name = $unit->nama_unit;
                    $unit->sector_label = $unit->kategori;
                    return $unit;
                });
        }

        // Fallback default jika seeder belum dijalankan
        if ($unitUsahas->isEmpty()) {
            $unitUsahas = collect([
                (object) ['id' => 1, 'slug' => 'pam-tirta', 'name' => 'PAM Tirta Sejahtera', 'sector_label' => 'Unit Air Bersih Desa'],
                (object) ['id' => 2, 'slug' => 'wisata-umbul', 'name' => 'Wisata Umbul Tirta', 'sector_label' => 'Unit Pariwisata & Rekreasi'],
                (object) ['id' => 3, 'slug' => 'mart-desa', 'name' => 'Tirta Mart', 'sector_label' => 'Unit Pertokoan & Sembako'],
                (object) ['id' => 4, 'slug' => 'pengolahan-sampah', 'name' => 'Bank Sampah Tirta Asri', 'sector_label' => 'Unit Sanitasi Desa'],
            ]);
        }

        $tarifOptions = [
            'R1 - Rumah Tangga Biasa (Rp2.500/m³)',
            'R2 - Usaha Desa & UMKM (Rp4.000/m³)',
            'S1 - Fasilitas Sosial & Masjid (Bebas Tarif)',
            'I1 - Industri Peternakan (Rp6.500/m³)',
        ];

        $productUnits = [
            'Pcs' => 'Pcs / Buah',
            'Kg' => 'Kilogram (Kg)',
            'Sak' => 'Sak (50 Kg)',
            'Liter' => 'Liter (L)',
            'Galon' => 'Galon 19L',
            'Meter' => 'Meter (m)',
        ];

        $billingCycles = [
            'per Kubik (m³)' => 'per Kubik Air (m³)',
            'per Bulan' => 'per Bulan Retribusi',
            'per Pemasangan' => 'per Pemasangan Baru',
            'per Tiket' => 'per Tiket Wisata',
        ];

        return view('master-data.create', compact(
            'unitUsahas',
            'tarifOptions',
            'productUnits',
            'billingCycles'
        ));
    }

    /**
     * Menyimpan Data Master Baru ke Database
     */
    public function store(StoreMasterDataRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isDraft = ($validated['save_mode'] ?? 'publish') === 'draft';

        $payload = [
            'bumdes_code' => 'ID-5301',
            'unit_usaha_id' => $validated['unit_usaha_id'],
            'category' => $validated['category'],
            'code' => $validated['code'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'status' => $isDraft ? 'archived' : $validated['status'],
            'is_draft' => $isDraft,
            'created_by' => Auth::id(),
        ];

        if ($validated['category'] === 'pelanggan') {
            $payload['phone'] = $validated['phone'] ?? null;
            $payload['tarif_group'] = $validated['tarif_group'] ?? null;
            $payload['meter_number'] = $validated['meter_number'] ?? null;
            $payload['address'] = $validated['address'] ?? null;
        } elseif ($validated['category'] === 'produk') {
            $payload['price'] = $validated['price'] ?? 0;
            $payload['unit'] = $validated['unit'] ?? 'Pcs';
            $payload['min_stock'] = $validated['min_stock'] ?? 0;
        } elseif ($validated['category'] === 'layanan') {
            $payload['service_fee'] = $validated['service_fee'] ?? 0;
            $payload['admin_fee'] = $validated['admin_fee'] ?? 0;
            $payload['billing_cycle'] = $validated['billing_cycle'] ?? 'per Kubik (m³)';
        }

        $masterData = MasterData::create($payload);
        $unitName = $masterData->unitUsaha?->name ?? 'Unit Usaha Terpilih';

        $message = $isDraft
            ? "Draf Data Master [{$masterData->code}] {$masterData->name} berhasil disimpan."
            : "Sukses! Data Master [{$masterData->code}] {$masterData->name} berhasil ditambahkan ke database {$unitName}.";

        return redirect()
            ->route('data-master.create')
            ->with('success', $message);
    }

    /**
     * Endpoint AJAX untuk menghasilkan kode unik otomatis
     */
    public function generateCode(Request $request): JsonResponse
    {
        $category = $request->query('category', 'pelanggan');
        $unitUsahaId = $request->integer('unit_usaha_id') ?: null;

        if (Schema::hasTable('master_data')) {
            $code = MasterData::generateUniqueCode($category, $unitUsahaId);
        } else {
            $prefix = match ($category) {
                'produk' => 'PROD-TRT-',
                'layanan' => 'SRV-TRT-',
                default => 'CUST-TRT-',
            };
            $code = $prefix . random_int(1000, 9999);
        }

        return response()->json(['code' => $code]);
    }

    /**
     * Unduh Template CSV Impor Massal Data Master
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Template_Impor_Data_Master_BUMDes_Tirta.csv"',
        ];

        $columns = [
            'kode_unik',
            'kategori (pelanggan/produk/layanan)',
            'nama_entitas',
            'deskripsi',
            'no_hp_pelanggan',
            'golongan_tarif',
            'no_meteran',
            'alamat_rt_rw',
            'harga_atau_tarif',
            'satuan_atau_siklus',
            'stok_min_atau_biaya_admin',
            'status (active/archived)',
        ];

        $sampleRow = [
            'CUST-TRT-0422',
            'pelanggan',
            'Ibu Siti Aminah',
            'Pelanggan jaringan pipa sekunder blok timur',
            '0813-4567-8910',
            'R1 - Rumah Tangga Biasa (Rp2.500/m³)',
            'MTR-TRT-88220',
            'Dusun Krajan RT 03 / RW 01',
            '',
            '',
            '',
            'active',
        ];

        return response()->stream(function () use ($columns, $sampleRow) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 agar terbaca rapi di Microsoft Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, $columns);
            fputcsv($handle, $sampleRow);
            fclose($handle);
        }, 200, $headers);
    }
}
