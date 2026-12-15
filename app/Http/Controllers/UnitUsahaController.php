<?php

namespace App\Http\Controllers;

use App\Models\JenisUsaha;
use App\Models\UnitUsaha;
use App\Support\AuditTrail;
use App\Support\Tenant;
use App\Support\UnitUsahaAwal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitUsahaController extends Controller
{
    /**
     * Mengambil daftar unit usaha tenant aktif (view kompatibilitas baca).
     */
    protected function getAllUnits(): Collection
    {
        return UnitUsaha::query()
            ->where('bumdes_kode', Tenant::code())
            ->orderBy('id')
            ->get();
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
     * Menampilkan halaman Form Tambah Unit Usaha Baru.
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
     * Menyimpan unit usaha baru.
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

        $kategoriInput = $request->input('kategori_usaha') ?? $request->input('kategori');
        $kategoriLabel = $categoryMap[$kategoriInput] ?? $kategoriInput;

        $request->validate([
            'nama_unit' => [
                'required',
                'string',
                'min:4',
                'max:120',
                Rule::unique('unit_usahas', 'nama_unit')->where('bumdes_kode', Tenant::code()),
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
            'nama_unit.min' => 'Nama unit usaha minimal 4 karakter.',
            'nama_unit.unique' => 'Nama unit usaha sudah terdaftar pada BUMDes ini.',
        ]);

        $status = $request->input('status_unit') ?? ($request->boolean('is_active') ? 'aktif' : 'nonaktif');
        $allUnits = $this->getAllUnits();

        if ($allUnits->count() >= 10) {
            return back()
                ->withErrors(['quota' => 'Jumlah unit usaha sudah mencapai batas maksimum 10 unit.'])
                ->withInput();
        }

        $namaUnit = trim((string) $request->input('nama_unit'));

        DB::transaction(function () use ($namaUnit, $kategoriLabel, $status) {
            $unitId = DB::table('unit_usaha')->insertGetId([
                'bumdes_id' => Tenant::requireId(),
                'jenis_usaha_id' => $this->jenisUsahaId($kategoriLabel ?: 'Lainnya'),
                'nama_unit' => $namaUnit,
                'tgl_mulai' => now()->toDateString(),
                'status' => $status,
                'created_at' => now(),
            ], 'unit_usaha_id');

            if ($kategoriLabel === 'Air Bersih') {
                UnitUsahaAwal::pastikanKategoriDanTarif($unitId);
            }

            AuditTrail::created('unit_usaha', $unitId, [
                'nama_unit' => $namaUnit,
                'jenis_usaha' => $kategoriLabel ?: 'Lainnya',
                'status' => $status,
                'tgl_mulai' => now()->toDateString(),
            ], $unitId);
        });

        return redirect()
            ->route('unit-usaha.index')
            ->with('success', "Unit \"{$namaUnit}\" berhasil disimpan!");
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
                'min:4',
                'max:120',
                Rule::unique('unit_usahas', 'nama_unit')
                    ->where('bumdes_kode', Tenant::code())
                    ->ignore($unitUsaha),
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
            'nama_unit.min' => 'Nama unit usaha minimal 4 karakter.',
            'nama_unit.unique' => 'Nama unit usaha sudah digunakan oleh unit lain dalam BUMDes ini.',
            'kategori.required' => 'Jenis klasifikasi usaha wajib dipilih.',
            'penanggung_jawab.required' => 'Nama penanggung jawab unit wajib diisi.',
        ]);

        $status = $request->boolean('is_active') ? 'aktif' : 'nonaktif';

        $before = (array) DB::table('unit_usaha')
            ->where('unit_usaha_id', $unitUsaha)
            ->where('bumdes_id', Tenant::requireId())
            ->first();

        if ($before === []) {
            abort(404);
        }

        $before['jenis_usaha'] = DB::table('jenis_usaha')
            ->where('jenis_usaha_id', $before['jenis_usaha_id'] ?? null)
            ->value('nama_jenis');

        DB::transaction(function () use ($validated, $unitUsaha, $status, $before) {
            DB::table('unit_usaha')
                ->where('unit_usaha_id', $unitUsaha)
                ->where('bumdes_id', Tenant::requireId())
                ->update([
                    'nama_unit' => $validated['nama_unit'],
                    'jenis_usaha_id' => $this->jenisUsahaId($validated['kategori']),
                    'status' => $status,
                ]);

            if ($validated['kategori'] === 'Air Bersih') {
                UnitUsahaAwal::pastikanKategoriDanTarif($unitUsaha);
            }

            AuditTrail::updated('unit_usaha', $unitUsaha, $before, [
                'nama_unit' => $validated['nama_unit'],
                'jenis_usaha' => $validated['kategori'],
                'status' => $status,
            ], $unitUsaha);
        });

        return redirect()
            ->route('unit-usaha.index')
            ->with('success', "Unit \"{$validated['nama_unit']}\" berhasil diperbarui!");
    }

    /**
     * Mengubah status operasional unit usaha (Aktif / Nonaktif) tanpa hard delete.
     */
    public function toggleStatus(int $unitUsaha): RedirectResponse
    {
        $unit = UnitUsaha::query()->findOrFail($unitUsaha);
        $nextStatus = $unit->status === 'aktif' ? 'nonaktif' : 'aktif';

        $before = (array) DB::table('unit_usaha')
            ->where('unit_usaha_id', $unitUsaha)
            ->where('bumdes_id', Tenant::requireId())
            ->first();

        DB::transaction(function () use ($unitUsaha, $nextStatus, $before) {
            DB::table('unit_usaha')
                ->where('unit_usaha_id', $unitUsaha)
                ->where('bumdes_id', Tenant::requireId())
                ->update(['status' => $nextStatus]);

            AuditTrail::updated('unit_usaha', $unitUsaha, $before, [
                'nama_unit' => $before['nama_unit'] ?? null,
                'status' => $nextStatus,
            ], $unitUsaha);
        });

        $statusUpper = strtoupper($nextStatus);

        return redirect()
            ->route('unit-usaha.index')
            ->with('success', "Status unit \"{$unit->nama_unit}\" telah diubah menjadi {$statusUpper}.");
    }

    /**
     * Resolusi / pembuatan jenis usaha resmi berdasarkan label kategori.
     */
    private function jenisUsahaId(string $nama): int
    {
        $id = JenisUsaha::query()->where('nama_jenis', $nama)->value('jenis_usaha_id');

        if ($id !== null) {
            return (int) $id;
        }

        return (int) JenisUsaha::query()->create([
            'nama_jenis' => $nama,
        ])->jenis_usaha_id;
    }
}
