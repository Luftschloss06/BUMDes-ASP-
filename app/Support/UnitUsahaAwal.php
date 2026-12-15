<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan unit usaha awal (Air Bersih) untuk BUMDes yang belum memiliki unit.
 *
 * Halaman PAM pada role pengelola membutuhkan minimal satu unit aktif
 * berkategori Air Bersih. Tanpa unit, halaman tersebut mengembalikan 404.
 */
class UnitUsahaAwal
{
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
}
