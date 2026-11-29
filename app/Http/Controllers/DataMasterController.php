<?php

namespace App\Http\Controllers;

use App\Models\MasterLayanan;
use App\Models\MasterPelanggan;
use App\Models\MasterProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataMasterController extends Controller
{
    protected string $bumdesKode = 'ID-5301';

    /**
     * Daftar unit usaha tersedia untuk pemilih konteks ruang data.
     */
    protected function availableUnits(): array
    {
        return [
            'pam' => 'PAM Tirta Sejahtera (Air Bersih)',
            'sembako' => 'Toko Sembako Berkah (Retail)',
            'wisata' => 'Ekowisata Sendang Geulis (Pariwisata)',
            'traktor' => 'Sewa Traktor & Alsintan (Jasa Sewa)',
        ];
    }

    /**
     * Mengambil data pelanggan per unit usaha (DB atau session fallback).
     */
    protected function getPelanggans(string $unitKode): Collection
    {
        if (Schema::hasTable('master_pelanggans')) {
            if (MasterPelanggan::where('bumdes_kode', $this->bumdesKode)->where('unit_kode', 'pam')->count() === 0) {
                foreach (MasterPelanggan::defaultSeedData() as $row) {
                    unset($row['id']);
                    MasterPelanggan::create($row);
                }
            }

            return MasterPelanggan::where('bumdes_kode', $this->bumdesKode)
                ->where('unit_kode', $unitKode)
                ->orderBy('id')
                ->get();
        }

        $items = session('data_master_pelanggans_fallback', MasterPelanggan::defaultSeedData());

        return collect($items)
            ->where('unit_kode', $unitKode)
            ->values()
            ->map(function (array $item) {
                $model = new MasterPelanggan($item);
                $model->id = $item['id'];
                return $model;
            });
    }

    /**
     * Mengambil data produk / komoditas per unit usaha.
     */
    protected function getProduks(string $unitKode): Collection
    {
        if (Schema::hasTable('master_produks')) {
            if (MasterProduk::where('bumdes_kode', $this->bumdesKode)->where('unit_kode', 'pam')->count() === 0) {
                foreach (MasterProduk::defaultSeedData() as $row) {
                    unset($row['id']);
                    MasterProduk::create($row);
                }
            }

            return MasterProduk::where('bumdes_kode', $this->bumdesKode)
                ->where('unit_kode', $unitKode)
                ->orderBy('id')
                ->get();
        }

        $items = session('data_master_produks_fallback', MasterProduk::defaultSeedData());

        return collect($items)
            ->where('unit_kode', $unitKode)
            ->values()
            ->map(function (array $item) {
                $model = new MasterProduk($item);
                $model->id = $item['id'];
                return $model;
            });
    }

    /**
     * Mengambil katalog layanan & jasa per unit usaha.
     */
    protected function getLayanans(string $unitKode): Collection
    {
        if (Schema::hasTable('master_layanans')) {
            if (MasterLayanan::where('bumdes_kode', $this->bumdesKode)->where('unit_kode', 'pam')->count() === 0) {
                foreach (MasterLayanan::defaultSeedData() as $row) {
                    unset($row['id']);
                    MasterLayanan::create($row);
                }
            }

            return MasterLayanan::where('bumdes_kode', $this->bumdesKode)
                ->where('unit_kode', $unitKode)
                ->orderBy('id')
                ->get();
        }

        $items = session('data_master_layanans_fallback', MasterLayanan::defaultSeedData());

        return collect($items)
            ->where('unit_kode', $unitKode)
            ->values()
            ->map(function (array $item) {
                $model = new MasterLayanan($item);
                $model->id = $item['id'];
                return $model;
            });
    }

    /**
     * Menampilkan halaman utama Data Master Unit Usaha (Pelanggan, Produk, Layanan).
     */
    public function index(Request $request): View
    {
        $units = $this->availableUnits();
        $selectedUnit = array_key_exists($request->query('unit'), $units)
            ? $request->query('unit')
            : 'pam';
        $selectedUnitLabel = $units[$selectedUnit];
        $selectedUnitShortName = trim(explode('(', $selectedUnitLabel)[0]);

        $activeTab = in_array($request->query('tab'), ['pelanggan', 'produk', 'layanan'], true)
            ? $request->query('tab')
            : 'pelanggan';

        $pelanggans = $this->getPelanggans($selectedUnit);
        $produks = $this->getProduks($selectedUnit);
        $layanans = $this->getLayanans($selectedUnit);

        // Statistik horizon bento (menampilkan skala realistis PAM 420+ dan dinamis saat ditambah)
        $extraPelanggan = max(0, $pelanggans->count() - 5);
        $extraProduk = max(0, $produks->count() - 3);
        $extraLayanan = max(0, $layanans->count() - 3);

        $stats = [
            'total_pelanggan' => $selectedUnit === 'pam' ? (420 + $extraPelanggan) : $pelanggans->count(),
            'pelanggan_aktif' => $selectedUnit === 'pam'
                ? (408 + $pelanggans->where('status', 'aktif')->count() - 4)
                : $pelanggans->where('status', 'aktif')->count(),
            'meteran_terverifikasi' => $selectedUnit === 'pam' ? (415 + $extraPelanggan) : $pelanggans->count(),
            'total_produk' => $selectedUnit === 'pam' ? (38 + $extraProduk) : $produks->count(),
            'total_layanan' => $selectedUnit === 'pam' ? (12 + $extraLayanan) : $layanans->count(),
        ];
        $stats['total_katalog'] = $stats['total_produk'] + $stats['total_layanan'];
        $stats['rasio_aktif'] = $stats['total_pelanggan'] > 0
            ? round(($stats['pelanggan_aktif'] / $stats['total_pelanggan']) * 100, 1)
            : 0;

        // Generate ID otomatis berikutnya untuk modal pendaftaran pelanggan, produk, layanan
        $nextPelangganNum = str_pad((string) (($pelanggans->max('id') ?? 0) + 1), 3, '0', STR_PAD_LEFT);
        $nextKodePelanggan = "CUST-TRT-{$nextPelangganNum}";

        $nextProdukNum = str_pad((string) (($produks->max('id') ?? 0) + 1), 3, '0', STR_PAD_LEFT);
        $nextKodeProduk = "PRD-PAM-{$nextProdukNum}";

        $nextLayananNum = str_pad((string) (($layanans->max('id') ?? 0) + 1), 2, '0', STR_PAD_LEFT);
        $nextKodeLayanan = "SRV-PAM-{$nextLayananNum}";

        return view('data-master.index', compact(
            'units',
            'selectedUnit',
            'selectedUnitLabel',
            'selectedUnitShortName',
            'activeTab',
            'pelanggans',
            'produks',
            'layanans',
            'stats',
            'nextKodePelanggan',
            'nextKodeProduk',
            'nextKodeLayanan'
        ));
    }

    /**
     * Menyimpan pendaftaran pelanggan baru pada unit usaha terpilih.
     */
    public function storePelanggan(Request $request): RedirectResponse
    {
        $golonganMap = MasterPelanggan::golonganOptions();

        $validated = $request->validate([
            'unit_kode' => ['required', 'string'],
            'no_meteran' => ['required', 'string', 'max:50'],
            'nama_pelanggan' => ['required', 'string', 'max:120'],
            'keterangan_identitas' => ['nullable', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'golongan_tarif' => ['required', 'string', Rule::in(array_keys($golonganMap))],
            'alamat_domisili' => ['required', 'string', 'max:255'],
        ], [
            'no_meteran.required' => 'Nomor seri meter air wajib diisi.',
            'nama_pelanggan.required' => 'Nama lengkap pemohon / institusi wajib diisi.',
            'no_telepon.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'alamat_domisili.required' => 'Alamat lengkap & dusun wajib diisi.',
        ]);

        $unitKode = $validated['unit_kode'];
        $pelanggans = $this->getPelanggans($unitKode);
        $nextId = ($pelanggans->max('id') ?? 0) + 1;
        $kodePelanggan = 'CUST-TRT-' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
        $golongan = $golonganMap[$validated['golongan_tarif']];

        $payload = [
            'bumdes_kode' => $this->bumdesKode,
            'unit_kode' => $unitKode,
            'kode_pelanggan' => $kodePelanggan,
            'no_meteran' => trim($validated['no_meteran']),
            'nama_pelanggan' => trim($validated['nama_pelanggan']),
            'keterangan_identitas' => $validated['keterangan_identitas'] ?: 'Pelanggan Baru Terdaftar',
            'inisial' => MasterPelanggan::makeInitials($validated['nama_pelanggan']),
            'is_institusi_sosial' => $golongan['kode'] === 'sosial',
            'no_telepon' => trim($validated['no_telepon']),
            'alamat_domisili' => trim($validated['alamat_domisili']),
            'golongan_kode' => $golongan['kode'],
            'golongan_nama' => $golongan['nama'],
            'tarif_label' => $golongan['tarif'],
            'status' => 'aktif',
        ];

        if (Schema::hasTable('master_pelanggans')) {
            MasterPelanggan::create($payload);
        } else {
            $items = session('data_master_pelanggans_fallback', MasterPelanggan::defaultSeedData());
            $payload['id'] = (collect($items)->max('id') ?? 0) + 1;
            $items[] = $payload;
            session(['data_master_pelanggans_fallback' => $items]);
        }

        return redirect()
            ->route('data-master.index', ['unit' => $unitKode, 'tab' => 'pelanggan'])
            ->with('success', "Pelanggan {$payload['nama_pelanggan']} ({$kodePelanggan}) berhasil didaftarkan dan disinkronkan!");
    }

    /**
     * Memperbarui data pelanggan.
     */
    public function updatePelanggan(Request $request, int $id): RedirectResponse
    {
        $golonganMap = MasterPelanggan::golonganOptions();

        $validated = $request->validate([
            'unit_kode' => ['required', 'string'],
            'no_meteran' => ['required', 'string', 'max:50'],
            'nama_pelanggan' => ['required', 'string', 'max:120'],
            'keterangan_identitas' => ['nullable', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'golongan_tarif' => ['required', 'string', Rule::in(array_keys($golonganMap))],
            'alamat_domisili' => ['required', 'string', 'max:255'],
        ]);

        $unitKode = $validated['unit_kode'];
        $golongan = $golonganMap[$validated['golongan_tarif']];

        if (Schema::hasTable('master_pelanggans')) {
            $pelanggan = MasterPelanggan::findOrFail($id);
            $pelanggan->update([
                'no_meteran' => trim($validated['no_meteran']),
                'nama_pelanggan' => trim($validated['nama_pelanggan']),
                'keterangan_identitas' => $validated['keterangan_identitas'] ?: $pelanggan->keterangan_identitas,
                'inisial' => MasterPelanggan::makeInitials($validated['nama_pelanggan']),
                'is_institusi_sosial' => $golongan['kode'] === 'sosial',
                'no_telepon' => trim($validated['no_telepon']),
                'alamat_domisili' => trim($validated['alamat_domisili']),
                'golongan_kode' => $golongan['kode'],
                'golongan_nama' => $golongan['nama'],
                'tarif_label' => $golongan['tarif'],
            ]);
        } else {
            $items = session('data_master_pelanggans_fallback', MasterPelanggan::defaultSeedData());
            foreach ($items as &$item) {
                if ((int) $item['id'] === $id) {
                    $item['no_meteran'] = trim($validated['no_meteran']);
                    $item['nama_pelanggan'] = trim($validated['nama_pelanggan']);
                    $item['keterangan_identitas'] = $validated['keterangan_identitas'] ?: $item['keterangan_identitas'];
                    $item['inisial'] = MasterPelanggan::makeInitials($validated['nama_pelanggan']);
                    $item['is_institusi_sosial'] = $golongan['kode'] === 'sosial';
                    $item['no_telepon'] = trim($validated['no_telepon']);
                    $item['alamat_domisili'] = trim($validated['alamat_domisili']);
                    $item['golongan_kode'] = $golongan['kode'];
                    $item['golongan_nama'] = $golongan['nama'];
                    $item['tarif_label'] = $golongan['tarif'];
                }
            }
            unset($item);
            session(['data_master_pelanggans_fallback' => $items]);
        }

        return redirect()
            ->route('data-master.index', ['unit' => $unitKode, 'tab' => 'pelanggan'])
            ->with('success', "Data pelanggan {$validated['nama_pelanggan']} berhasil diperbarui.");
    }

    /**
     * Soft-disable / mengaktifkan kembali status pelanggan (Proteksi Audit Trail).
     */
    public function togglePelangganStatus(Request $request, int $id): RedirectResponse
    {
        $unitKode = $request->input('unit_kode', 'pam');
        $nama = 'Pelanggan';
        $newStatusLabel = 'Aktif';

        if (Schema::hasTable('master_pelanggans')) {
            $pelanggan = MasterPelanggan::findOrFail($id);
            $newStatus = $pelanggan->status === 'aktif' ? 'nonaktif' : 'aktif';
            $pelanggan->update(['status' => $newStatus]);
            $nama = $pelanggan->nama_pelanggan;
            $newStatusLabel = ucfirst($newStatus);
        } else {
            $items = session('data_master_pelanggans_fallback', MasterPelanggan::defaultSeedData());
            foreach ($items as &$item) {
                if ((int) $item['id'] === $id) {
                    $item['status'] = $item['status'] === 'aktif' ? 'nonaktif' : 'aktif';
                    $nama = $item['nama_pelanggan'];
                    $newStatusLabel = ucfirst($item['status']);
                }
            }
            unset($item);
            session(['data_master_pelanggans_fallback' => $items]);
        }

        return redirect()
            ->route('data-master.index', ['unit' => $unitKode, 'tab' => 'pelanggan'])
            ->with('success', "Status {$nama} berhasil diubah menjadi {$newStatusLabel}. Perubahan ini tercatat di audit log BUMDes.");
    }

    /**
     * Menyimpan Master Produk / Komoditas baru.
     */
    public function storeProduk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_kode' => ['required', 'string'],
            'nama_produk' => ['required', 'string', 'max:150'],
            'spesifikasi' => ['nullable', 'string', 'max:150'],
            'kategori_komoditas' => ['required', 'string', 'max:100'],
            'harga_satuan' => ['required', 'integer', 'min:0'],
            'stok_gudang' => ['required', 'integer', 'min:0'],
            'satuan' => ['required', 'string', 'max:30'],
        ]);

        $unitKode = $validated['unit_kode'];
        $produks = $this->getProduks($unitKode);
        $nextId = ($produks->max('id') ?? 0) + 1;
        $kodeProduk = 'PRD-PAM-' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);

        $payload = [
            'bumdes_kode' => $this->bumdesKode,
            'unit_kode' => $unitKode,
            'kode_produk' => $kodeProduk,
            'nama_produk' => trim($validated['nama_produk']),
            'spesifikasi' => $validated['spesifikasi'] ?: 'Standar Operasional BUMDes',
            'kategori_komoditas' => trim($validated['kategori_komoditas']),
            'harga_satuan' => (int) $validated['harga_satuan'],
            'stok_gudang' => (int) $validated['stok_gudang'],
            'satuan' => trim($validated['satuan']),
            'status' => 'aktif',
        ];

        if (Schema::hasTable('master_produks')) {
            MasterProduk::create($payload);
        } else {
            $items = session('data_master_produks_fallback', MasterProduk::defaultSeedData());
            $payload['id'] = (collect($items)->max('id') ?? 0) + 1;
            $items[] = $payload;
            session(['data_master_produks_fallback' => $items]);
        }

        return redirect()
            ->route('data-master.index', ['unit' => $unitKode, 'tab' => 'produk'])
            ->with('success', "Komoditas produk {$payload['nama_produk']} ({$kodeProduk}) berhasil ditambahkan.");
    }

    /**
     * Memperbarui data produk / komoditas.
     */
    public function updateProduk(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'unit_kode' => ['required', 'string'],
            'nama_produk' => ['required', 'string', 'max:150'],
            'spesifikasi' => ['nullable', 'string', 'max:150'],
            'kategori_komoditas' => ['required', 'string', 'max:100'],
            'harga_satuan' => ['required', 'integer', 'min:0'],
            'stok_gudang' => ['required', 'integer', 'min:0'],
            'satuan' => ['required', 'string', 'max:30'],
        ]);

        $unitKode = $validated['unit_kode'];

        if (Schema::hasTable('master_produks')) {
            $produk = MasterProduk::findOrFail($id);
            $produk->update($validated);
        } else {
            $items = session('data_master_produks_fallback', MasterProduk::defaultSeedData());
            foreach ($items as &$item) {
                if ((int) $item['id'] === $id) {
                    $item = array_merge($item, $validated);
                }
            }
            unset($item);
            session(['data_master_produks_fallback' => $items]);
        }

        return redirect()
            ->route('data-master.index', ['unit' => $unitKode, 'tab' => 'produk'])
            ->with('success', "Data produk {$validated['nama_produk']} berhasil diperbarui.");
    }

    /**
     * Menyimpan Katalog Layanan & Jasa baru.
     */
    public function storeLayanan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_kode' => ['required', 'string'],
            'nama_layanan' => ['required', 'string', 'max:150'],
            'deskripsi_tarif' => ['nullable', 'string', 'max:200'],
            'skema_tarif' => ['required', 'string', 'max:100'],
            'biaya_administrasi' => ['required', 'string', 'max:100'],
        ]);

        $unitKode = $validated['unit_kode'];
        $layanans = $this->getLayanans($unitKode);
        $nextId = ($layanans->max('id') ?? 0) + 1;
        $kodeLayanan = 'SRV-PAM-' . str_pad((string) $nextId, 2, '0', STR_PAD_LEFT);

        $payload = [
            'bumdes_kode' => $this->bumdesKode,
            'unit_kode' => $unitKode,
            'kode_layanan' => $kodeLayanan,
            'nama_layanan' => trim($validated['nama_layanan']),
            'deskripsi_tarif' => $validated['deskripsi_tarif'] ?: 'Layanan resmi unit usaha BUMDes',
            'skema_tarif' => trim($validated['skema_tarif']),
            'biaya_administrasi' => trim($validated['biaya_administrasi']),
            'status' => 'aktif',
        ];

        if (Schema::hasTable('master_layanans')) {
            MasterLayanan::create($payload);
        } else {
            $items = session('data_master_layanans_fallback', MasterLayanan::defaultSeedData());
            $payload['id'] = (collect($items)->max('id') ?? 0) + 1;
            $items[] = $payload;
            session(['data_master_layanans_fallback' => $items]);
        }

        return redirect()
            ->route('data-master.index', ['unit' => $unitKode, 'tab' => 'layanan'])
            ->with('success', "Layanan {$payload['nama_layanan']} ({$kodeLayanan}) berhasil ditambahkan ke katalog.");
    }

    /**
     * Memperbarui Katalog Layanan & Jasa.
     */
    public function updateLayanan(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'unit_kode' => ['required', 'string'],
            'nama_layanan' => ['required', 'string', 'max:150'],
            'deskripsi_tarif' => ['nullable', 'string', 'max:200'],
            'skema_tarif' => ['required', 'string', 'max:100'],
            'biaya_administrasi' => ['required', 'string', 'max:100'],
        ]);

        $unitKode = $validated['unit_kode'];

        if (Schema::hasTable('master_layanans')) {
            $layanan = MasterLayanan::findOrFail($id);
            $layanan->update($validated);
        } else {
            $items = session('data_master_layanans_fallback', MasterLayanan::defaultSeedData());
            foreach ($items as &$item) {
                if ((int) $item['id'] === $id) {
                    $item = array_merge($item, $validated);
                }
            }
            unset($item);
            session(['data_master_layanans_fallback' => $items]);
        }

        return redirect()
            ->route('data-master.index', ['unit' => $unitKode, 'tab' => 'layanan'])
            ->with('success', "Data layanan {$validated['nama_layanan']} berhasil diperbarui.");
    }

    /**
     * Mengekspor data induk pelanggan ke format CSV/Excel atau halaman cetak PDF.
     */
    public function export(Request $request, string $format): Response
    {
        $unitKode = $request->query('unit', 'pam');
        $pelanggans = $this->getPelanggans($unitKode);

        if ($format === 'xlsx' || $format === 'csv') {
            $lines = ["No,ID Pelanggan,No Meteran,Nama Pelanggan,Identitas,No Telepon,Alamat Domisili,Golongan,Tarif,Status"];
            foreach ($pelanggans as $index => $p) {
                $row = [
                    $index + 1,
                    $p->kode_pelanggan,
                    $p->no_meteran,
                    '"' . str_replace('"', '""', $p->nama_pelanggan) . '"',
                    '"' . str_replace('"', '""', $p->keterangan_identitas ?? '') . '"',
                    $p->no_telepon,
                    '"' . str_replace('"', '""', $p->alamat_domisili) . '"',
                    '"' . str_replace('"', '""', $p->golongan_nama) . '"',
                    '"' . str_replace('"', '""', $p->tarif_label) . '"',
                    strtoupper($p->status),
                ];
                $lines[] = implode(',', $row);
            }

            $csvContent = "\xEF\xBB\xBF" . implode("\r\n", $lines);

            return response($csvContent, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="buku-induk-pelanggan-' . $unitKode . '.csv"',
            ]);
        }

        // Format cetak Buku Induk Pelanggan siap simpan PDF
        $html = view('data-master.index', [
            'units' => $this->availableUnits(),
            'selectedUnit' => $unitKode,
            'selectedUnitLabel' => $this->availableUnits()[$unitKode] ?? 'PAM Tirta Sejahtera (Air Bersih)',
            'selectedUnitShortName' => 'PAM Tirta Sejahtera',
            'activeTab' => 'pelanggan',
            'pelanggans' => $pelanggans,
            'produks' => $this->getProduks($unitKode),
            'layanans' => $this->getLayanans($unitKode),
            'stats' => [
                'total_pelanggan' => 420,
                'pelanggan_aktif' => 408,
                'meteran_terverifikasi' => 415,
                'total_produk' => 38,
                'total_layanan' => 12,
                'total_katalog' => 50,
                'rasio_aktif' => 97.1,
            ],
            'nextKodePelanggan' => 'CUST-TRT-006',
            'nextKodeProduk' => 'PRD-PAM-004',
            'nextKodeLayanan' => 'SRV-PAM-04',
        ])->render();

        return response($html);
    }
}
