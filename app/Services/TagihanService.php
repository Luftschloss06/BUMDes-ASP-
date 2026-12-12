<?php

namespace App\Services;

use App\Support\DatabaseCollation;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Layanan operasi tulis pemakaian meter, tagihan, dan pembayaran pada skema
 * resmi `desa_tirta`.
 *
 * Semua proses kritis dijalankan lewat stored procedure agar pemakaian,
 * tagihan, jurnal, dan audit log konsisten dalam satu transaksi.
 */
class TagihanService
{
    /**
     * Mengambil (atau membuat) periode tagihan resmi untuk unit usaha.
     */
    public function periodeId(int $unitUsahaId, string $periodKey, ?string $jatuhTempo = null): int
    {
        [$tahun, $bulan] = $this->parsePeriode($periodKey);

        $id = DB::table('periode_tagihan')
            ->where('unit_usaha_id', $unitUsahaId)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->value('periode_id');

        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('periode_tagihan')->insertGetId([
            'unit_usaha_id' => $unitUsahaId,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'tgl_jatuh_tempo' => $jatuhTempo ?: now()->startOfMonth()->addMonth()->day(20)->toDateString(),
        ], 'periode_id');
    }

    /**
     * Mencatat pemakaian meter dan menerbitkan tagihan lewat
     * `sp_catat_pemakaian_tagihan`.
     */
    public function catatPemakaian(
        int $pelangganId,
        int $periodeId,
        ?int $meterAwal,
        int $meterAkhir,
        ?string $tglCatat = null
    ): int {
        $tagihanId = DatabaseCollation::jalankan(function () use ($pelangganId, $periodeId, $meterAwal, $meterAkhir, $tglCatat) {
            DB::select(
                'CALL sp_catat_pemakaian_tagihan(?, ?, ?, ?, ?, ?, @o_tagihan)',
                [
                    $pelangganId,
                    $periodeId,
                    $meterAwal,
                    $meterAkhir,
                    $tglCatat ?: now()->toDateString(),
                    auth()->id(),
                ]
            );

            return (int) (DB::selectOne('SELECT @o_tagihan AS id')->id ?? 0);
        });

        return $tagihanId;
    }

    /**
     * Mencatat pembayaran tagihan dan membentuk transaksi + jurnal lewat
     * `sp_catat_pembayaran`.
     */
    public function catatPembayaran(int $tagihanId, ?string $tglBayar = null, ?string $kasKode = null): int
    {
        $kasKode = $kasKode ?: $this->kasKode();

        $pembayaranId = DatabaseCollation::jalankan(function () use ($tagihanId, $tglBayar, $kasKode) {
            DB::select(
                'CALL sp_catat_pembayaran(?, ?, ?, ?, @o_pembayaran)',
                [
                    $tagihanId,
                    $tglBayar ?: now()->toDateString(),
                    $kasKode,
                    auth()->id(),
                ]
            );

            return (int) (DB::selectOne('SELECT @o_pembayaran AS id')->id ?? 0);
        });

        return $pembayaranId;
    }

    /**
     * Kode akun kas/bank utama milik BUMDes aktif.
     */
    public function kasKode(?string $preferred = null): string
    {
        $bumdesId = Tenant::requireId();

        if ($preferred) {
            $valid = DB::table('akun')
                ->where('bumdes_id', $bumdesId)
                ->where('kode_akun', $preferred)
                ->where('akun_kas', 1)
                ->where('status', 'aktif')
                ->exists();

            if ($valid) {
                return $preferred;
            }
        }

        $kode = DB::table('akun')
            ->where('bumdes_id', $bumdesId)
            ->where('akun_kas', 1)
            ->where('status', 'aktif')
            ->orderBy('kode_akun')
            ->value('kode_akun');

        if (! $kode) {
            throw new \RuntimeException('Belum ada akun kas/bank aktif pada BUMDes ini.');
        }

        return (string) $kode;
    }

    /**
     * Mengurai kunci periode `YYYY-MM`.
     *
     * @return array{0:int, 1:int}
     */
    private function parsePeriode(string $periodKey): array
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $periodKey, $m)) {
            throw new \RuntimeException('Format periode tagihan tidak valid.');
        }

        return [(int) $m[1], (int) $m[2]];
    }

    /**
     * Ekstrak pesan ramah dari SQLSTATE SIGNAL stored procedure.
     */
    public function pesanError(Throwable $e): string
    {
        if (DatabaseCollation::tidakCocok($e)) {
            return 'Data belum dapat disimpan karena pengaturan collation database belum sinkron. '
                . 'Jalankan "php artisan db:perbaiki-collation" atau hubungi administrator sistem.';
        }

        $message = $e->getMessage();

        if (preg_match('/SQLSTATE\[\w+\]:[^:]*:\s*\d*\s*(.+?)(?:\s*\(Connection|$)/s', $message, $m)) {
            return trim($m[1]);
        }

        if ($e instanceof \RuntimeException) {
            return $message;
        }

        return 'Operasi tagihan gagal diproses.';
    }
}
