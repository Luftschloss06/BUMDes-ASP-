<?php

namespace App\Http\Controllers;

use App\Models\UnitUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitUsahaController extends Controller
{
    protected string $bumdesKode = 'ID-5301';

    /**
     * Mengambil daftar unit usaha dari database atau fallback session jika belum migrasi.
     */
    protected function getAllUnits(): Collection
    {
        if (Schema::hasTable('unit_usahas')) {
            if (UnitUsaha::where('bumdes_kode', $this->bumdesKode)->count() === 0) {
                foreach (UnitUsaha::defaultSeedData() as $row) {
                    unset($row['id']);
                    UnitUsaha::create($row);
                }
            }

            return UnitUsaha::where('bumdes_kode', $this->bumdesKode)
                ->orderBy('id')
                ->get();
        }

        $items = session('unit_usaha_fallback', UnitUsaha::defaultSeedData());

        return collect($items)->map(function (array $item) {
            $unit = new UnitUsaha($item);
            $unit->id = $item['id'];
            return $unit;
        });
    }

    /**
     * Menampilkan halaman daftar unit usaha BUMDes beserta ringkasan metrik.
     */
    public function index(): View
    {
        $units = $this->getAllUnits();

        $totalUnits = $units->count();
        $activeUnits = $units->where('status', 'aktif')->count();
        $inactiveUnits = $units->where('status', 'nonaktif')->count();
        $activePercentage = $totalUnits > 0 ? (int) round(($activeUnits / $totalUnits) * 100) : 0;

        $sectorCounts = [
            'Air' => $units->where('kategori', 'Air Bersih')->count(),
            'Niaga' => $units->where('kategori', 'Perdagangan')->count(),
            'Wisata' => $units->where('kategori', 'Pariwisata')->count(),
            'Sewa' => $units->where('kategori', 'Penyewaan')->count(),
            'Tani' => $units->where('kategori', 'Pertanian')->count(),
            'Lainnya' => $units->where('kategori', 'Lainnya')->count(),
        ];

        $maxCapacity = 10;
        $capacityPercentage = min(100, (int) round(($totalUnits / $maxCapacity) * 100));

        return view('unit-usaha.index', compact(
            'units',
            'totalUnits',
            'activeUnits',
            'inactiveUnits',
            'activePercentage',
            'sectorCounts',
            'maxCapacity',
            'capacityPercentage'
        ));
    }

    /**
     * Menampilkan halaman Form Tambah Unit Usaha Baru (UC06 & UC18).
     */
    public function create(): View
    {
        $units = $this->getAllUnits();
        $totalUnits = $units->count();
        $maxCapacity = 10;
        $remainingSlots = max(0, $maxCapacity - $totalUnits);
        $capacityPercentage = min(100, (int) round(($totalUnits / $maxCapacity) * 100));

        $nextSequence = ($units->max('id') ?? 0) + 1;
        $nextSystemCode = "UNT-2025-" . str_pad((string) $nextSequence, 2, '0', STR_PAD_LEFT);

        // Daftar nama unit lowercase untuk validasi anti-duplikasi real-time di sisi klien
        $existingUnitNames = $units
            ->pluck('nama_unit')
            ->map(fn (string $name) => mb_strtolower(trim($name)))
            ->values()
            ->all();

        return view('unit-usaha.create', compact(
            'totalUnits',
            'maxCapacity',
            'remainingSlots',
            'capacityPercentage',
            'nextSystemCode',
            'existingUnitNames'
        ));
    }

    /**
     * Menyimpan unit usaha baru (UC06 & UC18). Mendukung input dari modal (index) dan form mandiri (create).
     */
    public function store(Request $request): RedirectResponse
    {
        $categoryMap = [
            'air_bersih' => 'Air Bersih',
            'perdagangan' => 'Perdagangan',
            'pariwisata' => 'Pariwisata',
            'pertanian' => 'Pertanian',
            'penyewaan' => 'Penyewaan',
            'lainnya' => 'Lainnya',
        ];

        // Normalisasi input kategori jika dikirim dalam bentuk key form (air_bersih, perdagangan, dst.)
        $kategoriInput = $request->input('kategori_usaha') ?? $request->input('kategori');
        if (isset($categoryMap[$kategoriInput])) {
            $kategoriLabel = $categoryMap[$kategoriInput];
        } else {
            $kategoriLabel = $kategoriInput;
        }

        $validated = $request->validate([
            'nama_unit' => [
                'required',
                'string',
                'min:3',
                'max:150',
                Schema::hasTable('unit_usahas')
                    ? Rule::unique('unit_usahas', 'nama_unit')->where('bumdes_kode', $this->bumdesKode)
                    : 'string',
            ],
            'kategori' => ['nullable', 'string'],
            'kategori_usaha' => ['nullable', 'string'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'status_unit' => ['nullable', 'string', Rule::in(['aktif', 'nonaktif'])],
            'is_active' => ['nullable'],
            'deskripsi_operasional' => ['nullable', 'string', 'max:1000'],
            'use_subscription_template' => ['nullable'],
            'pasang_struktur_meteran' => ['nullable'],
        ], [
            'nama_unit.required' => 'Nama unit usaha wajib diisi.',
            'nama_unit.unique' => 'Nama unit usaha sudah terdaftar pada BUMDes ini (Aturan Anti-Duplikasi UC06).',
        ]);

        $status = $request->input('status_unit') ?? ($request->boolean('is_active') ? 'aktif' : 'nonaktif');
        $allUnits = $this->getAllUnits();

        if ($allUnits->count() >= 10) {
            return back()
                ->withErrors(['quota' => 'Kapasitas maksimum 10 slot unit usaha pada paket registrasi BUMDes telah tercapai.'])
                ->withInput();
        }

        $nextNumber = ($allUnits->max('id') ?? 0) + 1;
        $useTemplate = $request->boolean('use_subscription_template');
        $pasangMeteran = $useTemplate && $request->boolean('pasang_struktur_meteran');

        $payload = [
            'bumdes_kode' => $this->bumdesKode,
            'kode_unit' => UnitUsaha::generateKodeUnit($kategoriLabel ?? 'Lainnya', $nextNumber),
            'nama_unit' => trim($validated['nama_unit']),
            'kategori' => $kategoriLabel ?? 'Lainnya',
            'keterangan_singkat' => $useTemplate ? 'Layanan Berlangganan Otomatis' : "Unit {$kategoriLabel}",
            'penanggung_jawab' => $request->input('penanggung_jawab') ?? (auth()->user()->name ?? 'Bpk. Hartono'),
            'jabatan_pj' => 'Pengelola BUMDes',
            'ikon' => UnitUsaha::resolveIconByCategory($kategoriLabel ?? 'Lainnya'),
            'status' => $status,
            'deskripsi_operasional' => $request->input('deskripsi_operasional'),
            'use_subscription_template' => $useTemplate,
            'pasang_struktur_meteran' => $pasangMeteran,
            'tanggal_dibuat' => now()->toDateString(),
        ];

        if (Schema::hasTable('unit_usahas')) {
            UnitUsaha::create($payload);
        } else {
            $items = session('unit_usaha_fallback', UnitUsaha::defaultSeedData());
            $exists = collect($items)->contains(fn ($u) => mb_strtolower(trim($u['nama_unit'])) === mb_strtolower($payload['nama_unit']));
            if ($exists) {
                return back()->withErrors(['nama_unit' => 'Nama unit usaha sudah terdaftar pada BUMDes ini (Aturan UC06).'])->withInput();
            }
            $payload['id'] = $nextNumber;
            $items[] = $payload;
            session(['unit_usaha_fallback' => $items]);
        }

        return redirect()
            ->route('unit-usaha.index')
            ->with('success', "Unit \"{$payload['nama_unit']}\" berhasil disimpan ke sistem!");
    }

    /**
     * Memperbarui konfigurasi unit usaha yang sudah ada.
     */
    public function update(Request $request, int $unitUsaha): RedirectResponse
    {
        $validated = $request->validate([
            'nama_unit' => [
                'required',
                'string',
                'max:150',
                Schema::hasTable('unit_usahas')
                    ? Rule::unique('unit_usahas', 'nama_unit')
                        ->where('bumdes_kode', $this->bumdesKode)
                        ->ignore($unitUsaha)
                    : 'string',
            ],
            'kategori' => ['required', 'string', Rule::in([
                'Air Bersih',
                'Perdagangan',
                'Pariwisata',
                'Pertanian',
                'Penyewaan',
                'Lainnya',
            ])],
            'penanggung_jawab' => ['required', 'string', 'max:120'],
            'is_active' => ['nullable'],
        ], [
            'nama_unit.required' => 'Nama unit usaha wajib diisi.',
            'nama_unit.unique' => 'Nama unit usaha sudah digunakan oleh unit lain dalam BUMDes ini.',
            'kategori.required' => 'Jenis klasifikasi usaha wajib dipilih.',
            'penanggung_jawab.required' => 'Nama penanggung jawab unit wajib diisi.',
        ]);

        $status = $request->boolean('is_active') ? 'aktif' : 'nonaktif';

        if (Schema::hasTable('unit_usahas')) {
            $unit = UnitUsaha::where('bumdes_kode', $this->bumdesKode)->findOrFail($unitUsaha);
            $unit->update([
                'nama_unit' => $validated['nama_unit'],
                'kategori' => $validated['kategori'],
                'penanggung_jawab' => $validated['penanggung_jawab'],
                'ikon' => UnitUsaha::resolveIconByCategory($validated['kategori']),
                'status' => $status,
            ]);
        } else {
            $items = session('unit_usaha_fallback', UnitUsaha::defaultSeedData());
            foreach ($items as &$item) {
                if ((int) $item['id'] === $unitUsaha) {
                    $item['nama_unit'] = $validated['nama_unit'];
                    $item['kategori'] = $validated['kategori'];
                    $item['penanggung_jawab'] = $validated['penanggung_jawab'];
                    $item['ikon'] = UnitUsaha::resolveIconByCategory($validated['kategori']);
                    $item['status'] = $status;
                    break;
                }
            }
            unset($item);
            session(['unit_usaha_fallback' => $items]);
        }

        return redirect()
            ->route('unit-usaha.index')
            ->with('success', "Unit \"{$validated['nama_unit']}\" berhasil diperbarui!");
    }

    /**
     * Mengubah status operasional unit usaha (Aktif / Nonaktif) tanpa hard delete (UC06).
     */
    public function toggleStatus(int $unitUsaha): RedirectResponse
    {
        $unitName = '';
        $nextStatus = 'aktif';

        if (Schema::hasTable('unit_usahas')) {
            $unit = UnitUsaha::where('bumdes_kode', $this->bumdesKode)->findOrFail($unitUsaha);
            $nextStatus = $unit->status === 'aktif' ? 'nonaktif' : 'aktif';
            $unit->update(['status' => $nextStatus]);
            $unitName = $unit->nama_unit;
        } else {
            $items = session('unit_usaha_fallback', UnitUsaha::defaultSeedData());
            foreach ($items as &$item) {
                if ((int) $item['id'] === $unitUsaha) {
                    $nextStatus = $item['status'] === 'aktif' ? 'nonaktif' : 'aktif';
                    $item['status'] = $nextStatus;
                    $unitName = $item['nama_unit'];
                    break;
                }
            }
            unset($item);
            session(['unit_usaha_fallback' => $items]);
        }

        $statusUpper = strtoupper($nextStatus);

        return redirect()
            ->route('unit-usaha.index')
            ->with('success', "Status unit \"{$unitName}\" telah diubah menjadi {$statusUpper}.");
    }
}
