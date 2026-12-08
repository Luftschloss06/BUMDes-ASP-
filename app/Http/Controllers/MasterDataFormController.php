<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMasterDataRequest;
use App\Models\KategoriPelanggan;
use App\Models\MasterData;
use App\Models\Pelanggan;
use App\Models\ProdukLayanan;
use App\Models\UnitUsaha;
use App\Support\AuditTrail;
use App\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $unitUsahas = UnitUsaha::where('status', 'aktif')->orderBy('id')->get()
            ->map(function (UnitUsaha $unit) {
                $unit->name = $unit->nama_unit;
                $unit->sector_label = $unit->kategori;
                return $unit;
            });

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
        $bumdesId = Tenant::requireId();
        $unit = UnitUsaha::query()->findOrFail($validated['unit_usaha_id']);
        $status = $isDraft ? 'nonaktif' : ($validated['status'] === 'active' ? 'aktif' : 'nonaktif');

        if ($validated['category'] === 'pelanggan') {
            $pelanggan = Pelanggan::create([
                'bumdes_id' => $bumdesId,
                'unit_usaha_id' => $unit->id,
                'kategori_pelanggan_id' => $this->kategoriPelangganId($unit->id, (string) ($validated['tarif_group'] ?? '')),
                'kode_pelanggan' => $validated['code'],
                'nama_pelanggan' => $validated['name'],
                'alamat' => $validated['address'] ?? $validated['description'] ?? null,
                'no_telepon' => $validated['phone'] ?? null,
                'status' => $status,
            ]);

            AuditTrail::created('pelanggan', $pelanggan->pelanggan_id, [
                'kode_pelanggan' => $validated['code'],
                'nama_pelanggan' => $validated['name'],
                'status' => $status,
            ], (int) $unit->id);
        } else {
            $produk = ProdukLayanan::create([
                'bumdes_id' => $bumdesId,
                'unit_usaha_id' => $unit->id,
                'kode_produk' => $validated['code'],
                'nama_produk' => $validated['name'],
                'jenis' => $validated['category'] === 'produk' ? 'barang' : 'jasa',
                'satuan' => $validated['unit'] ?? 'unit',
                'harga_standar' => $validated['category'] === 'produk'
                    ? (float) ($validated['price'] ?? 0)
                    : (float) ($validated['service_fee'] ?? 0),
                'status' => $status,
            ]);

            AuditTrail::created('produk', $produk->produk_id, [
                'kode_produk' => $validated['code'],
                'nama_produk' => $validated['name'],
                'jenis' => $produk->jenis,
                'harga_standar' => $produk->harga_standar,
                'status' => $status,
            ], (int) $unit->id);
        }

        $message = $isDraft
            ? "Draf Data Master [{$validated['code']}] {$validated['name']} berhasil disimpan."
            : "Sukses! Data Master [{$validated['code']}] {$validated['name']} berhasil ditambahkan ke database {$unit->nama_unit}.";

        return redirect()
            ->route('data-master.create')
            ->with('success', $message);
    }

    /**
     * Resolusi kategori pelanggan resmi dari label golongan tarif.
     */
    private function kategoriPelangganId(int $unitId, string $tarifGroup): ?int
    {
        $nama = match (true) {
            str_contains(strtolower($tarifGroup), 'sosial') => 'Fasilitas Umum',
            str_contains(strtolower($tarifGroup), 'usaha'),
            str_contains(strtolower($tarifGroup), 'umkm'),
            str_contains(strtolower($tarifGroup), 'industri') => 'Usaha Kecil',
            default => 'Rumah Tangga Warga Setempat',
        };

        $id = KategoriPelanggan::query()
            ->where('unit_usaha_id', $unitId)
            ->where('nama_kategori', $nama)
            ->value('kategori_pelanggan_id');

        return $id !== null
            ? (int) $id
            : KategoriPelanggan::query()->where('unit_usaha_id', $unitId)->value('kategori_pelanggan_id');
    }

    /**
     * Endpoint AJAX untuk menghasilkan kode unik otomatis
     */
    public function generateCode(Request $request): JsonResponse
    {
        $category = $request->query('category', 'pelanggan');
        $unitUsahaId = $request->integer('unit_usaha_id') ?: null;

        $code = MasterData::generateUniqueCode($category, $unitUsahaId);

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
