<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan unit usaha awal (Air Bersih) untuk BUMDes yang belum memiliki unit.
 *
 * Halaman PAM pada role pengelola membutuhkan minimal satu unit aktif
 * berkategori Air Bersih. Tanpa unit, halaman tersebut mengembalikan 404.
 * Unit Air Bersih juga membutuhkan kategori pelanggan dan tarif agar tagihan
 * dapat diterbitkan oleh stored procedure.
 */
class UnitUsahaAwal
{
    /**
     * Kategori pelanggan dan tarif standar yang dipakai pada demo PAM.
     *
     * @var array<int, array{nama: string, deskripsi: string, tarif: array<int, array{mulai: string, per_m3: float, tetap: float}>}>
     */
    private const KATEGORI_TARIF = [
        [
            'nama' => 'Rumah Tangga Warga Setempat',
            'deskripsi' => 'Pelanggan rumah tangga warga desa',
            'tarif' => [
                ['mulai' => '2025-01-01', 'per_m3' => 2750, 'tetap' => 7500],
                ['mulai' => '2026-01-01', 'per_m3' => 3050, 'tetap' => 7500],
            ],
        ],
        [
            'nama' => 'Rumah Tangga Warga Desa Lain',
            'deskripsi' => 'Pelanggan rumah tangga dari desa sekitar',
            'tarif' => [
                ['mulai' => '2025-01-01', 'per_m3' => 4100, 'tetap' => 10000],
                ['mulai' => '2026-01-01', 'per_m3' => 4500, 'tetap' => 10000],
            ],
        ],
        [
            'nama' => 'Usaha Kecil',
            'deskripsi' => 'Warung, bengkel, dan usaha mikro',
            'tarif' => [
                ['mulai' => '2025-01-01', 'per_m3' => 5500, 'tetap' => 15000],
                ['mulai' => '2026-01-01', 'per_m3' => 6050, 'tetap' => 15000],
            ],
        ],
        [
            'nama' => 'Fasilitas Umum',
            'deskripsi' => 'Masjid, sekolah, posyandu',
            'tarif' => [
                ['mulai' => '2025-01-01', 'per_m3' => 2050, 'tetap' => 0],
                ['mulai' => '2026-01-01', 'per_m3' => 2250, 'tetap' => 0],
            ],
        ],
    ];

    public static function jenisUsahaAirBersihId(): int
    {
        $id = DB::table('jenis_usaha')
            ->where('nama_jenis', 'Air Bersih')
            ->value('jenis_usaha_id');

        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('jenis_usaha')->insertGetId([
            'nama_jenis' => 'Air Bersih',
            'deskripsi' => 'Pengelolaan air bersih berlangganan (template F07)',
        ], 'jenis_usaha_id');
    }

    /**
     * Buat unit Air Bersih awal bila BUMDes belum memiliki unit usaha sama sekali.
     */
    public static function buatUntukBumdes(int $bumdesId, string $namaBumdes, ?int $penggunaId = null): ?int
    {
        $sudahPunyaUnit = DB::table('unit_usaha')
            ->where('bumdes_id', $bumdesId)
            ->exists();

        if ($sudahPunyaUnit) {
            return null;
        }

        $namaUnit = mb_substr('Unit Air Bersih ' . trim($namaBumdes), 0, 120);
        $jenisUsahaId = self::jenisUsahaAirBersihId();
        $hariIni = now()->toDateString();

        $unitId = (int) DB::table('unit_usaha')->insertGetId([
            'bumdes_id' => $bumdesId,
            'jenis_usaha_id' => $jenisUsahaId,
            'nama_unit' => $namaUnit,
            'tgl_mulai' => $hariIni,
            'status' => 'aktif',
            'created_at' => now(),
        ], 'unit_usaha_id');

        self::pastikanKategoriDanTarif($unitId);

        if ($penggunaId !== null) {
            AuditLog::record([
                'bumdes_id' => $bumdesId,
                'pengguna_id' => $penggunaId,
                'aksi' => 'BUAT',
                'entitas' => 'unit_usaha',
                'entitas_id' => $unitId,
                'nilai_sesudah' => [
                    'nama_unit' => $namaUnit,
                    'jenis_usaha' => 'Air Bersih',
                    'status' => 'aktif',
                    'tgl_mulai' => $hariIni,
                ],
            ]);
        }

        return $unitId;
    }

    /**
     * Pastikan unit Air Bersih memiliki kategori pelanggan dan tarif standar.
     * Aman dipanggil berulang: unit yang sudah punya kategori dilewati.
     */
    public static function pastikanKategoriDanTarif(int $unitId): bool
    {
        $sudahAda = DB::table('kategori_pelanggan')
            ->where('unit_usaha_id', $unitId)
            ->exists();

        if ($sudahAda) {
            return false;
        }

        foreach (self::KATEGORI_TARIF as $kategori) {
            $kategoriId = (int) DB::table('kategori_pelanggan')->insertGetId([
                'unit_usaha_id' => $unitId,
                'nama_kategori' => $kategori['nama'],
                'deskripsi' => $kategori['deskripsi'],
            ], 'kategori_pelanggan_id');

            foreach ($kategori['tarif'] as $tarif) {
                DB::table('tarif')->insert([
                    'kategori_pelanggan_id' => $kategoriId,
                    'tarif_per_m3' => $tarif['per_m3'],
                    'biaya_tetap' => $tarif['tetap'],
                    'berlaku_mulai' => $tarif['mulai'],
                ]);
            }
        }

        return true;
    }
}
