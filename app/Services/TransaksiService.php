<?php

namespace App\Services;

use App\Models\Akun;
use App\Support\DatabaseCollation;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Layanan operasi tulis transaksi keuangan pada skema resmi `desa_tirta`.
 *
 * Pembuatan & pembatalan transaksi selalu melewati stored procedure agar
 * penomoran, jurnal seimbang, dan audit log berjalan dalam satu transaksi.
 */
class TransaksiService
{
    /**
     * Mencatat transaksi baru melalui `sp_catat_transaksi`.
     *
     * @param  array{tanggal:string, unit_usaha_id:int, akun_id:int, jenis:string, jumlah:float, keterangan:?string, pelanggan_id:?int, produk_id:?int}  $data
     */
    public function catat(array $data): int
    {
        $bumdesId = Tenant::requireId();
        $akun = Akun::query()
            ->where('bumdes_id', $bumdesId)
            ->findOrFail($data['akun_id']);

        $kasKode = $this->kasKode($bumdesId);
        $jenis = $data['jenis'] === 'in' ? 'pemasukan' : 'pengeluaran';

        return DatabaseCollation::jalankan(function () use ($bumdesId, $data, $jenis, $akun, $kasKode) {
            DB::select(
                'CALL sp_catat_transaksi(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @o_transaksi)',
                [
                    $bumdesId,
                    $data['unit_usaha_id'],
                    $data['tanggal'],
                    $jenis,
                    $akun->kode_akun,
                    $kasKode,
                    $data['pelanggan_id'] ?? null,
                    $data['produk_id'] ?? null,
                    $data['jumlah'],
                    $data['keterangan'] ?? null,
                    auth()->id(),
                ]
            );

            return (int) (DB::selectOne('SELECT @o_transaksi AS id')->id ?? 0);
        });
    }

    /**
     * Membatalkan transaksi melalui `sp_batalkan_transaksi`.
     */
    public function batalkan(int $transaksiId, string $alasan, ?string $tanggal = null): int
    {
        return DatabaseCollation::jalankan(function () use ($transaksiId, $alasan, $tanggal) {
            DB::select(
                'CALL sp_batalkan_transaksi(?, ?, ?, ?, @o_jurnal)',
                [
                    $transaksiId,
                    $alasan,
                    auth()->id(),
                    $tanggal ?? now()->toDateString(),
                ]
            );

            return (int) (DB::selectOne('SELECT @o_jurnal AS id')->id ?? 0);
        });
    }

    /**
     * Mengoreksi transaksi sesuai kebijakan audit skema resmi: transaksi lama
     * dibatalkan (jurnal pembalik) lalu dicatat ulang sebagai transaksi baru.
     *
     * @param  array{unit_usaha_id:int, akun_id:int, jenis:string, jumlah:float, keterangan:?string, tanggal:?string, alasan:?string}  $data
     * @return int ID transaksi pengganti
     */
    public function koreksi(int $transaksiId, array $data): int
    {
        $bumdesId = Tenant::requireId();

        $transaksi = DB::table('transaksi')
            ->where('transaksi_id', $transaksiId)
            ->where('bumdes_id', $bumdesId)
            ->first();

        if (! $transaksi) {
            throw new \RuntimeException('Transaksi tidak ditemukan pada BUMDes ini.');
        }

        if ($transaksi->status !== 'aktif') {
            throw new \RuntimeException('Transaksi yang sudah dibatalkan tidak dapat dikoreksi.');
        }

        $this->batalkan($transaksiId, $data['alasan'] ?? 'Koreksi transaksi: dibatalkan otomatis untuk pencatatan ulang');

        return $this->catat([
            'tanggal' => $data['tanggal'] ?? $transaksi->tanggal,
            'unit_usaha_id' => $data['unit_usaha_id'],
            'akun_id' => $data['akun_id'],
            'jenis' => $data['jenis'],
            'jumlah' => $data['jumlah'],
            'keterangan' => $data['keterangan'] ?? null,
            'pelanggan_id' => $transaksi->pelanggan_id,
            'produk_id' => $transaksi->produk_id,
        ]);
    }

    /**
     * Menyisipkan jejak audit resmi.
     *
     * @param  array<string, mixed>  $data
     */
    public function audit(array $data): void
    {
        DB::table('audit_log')->insert([
            'bumdes_id' => $data['bumdes_id'] ?? Tenant::requireId(),
            'pengguna_id' => $data['pengguna_id'] ?? auth()->id(),
            'unit_usaha_id' => $data['unit_usaha_id'] ?? null,
            'waktu' => now(),
            'aksi' => $data['aksi'] ?? 'BUAT',
            'entitas' => $data['entitas'] ?? 'umum',
            'entitas_id' => $data['entitas_id'] ?? null,
            'nilai_sebelum' => isset($data['nilai_sebelum']) ? json_encode($data['nilai_sebelum']) : null,
            'nilai_sesudah' => isset($data['nilai_sesudah']) ? json_encode($data['nilai_sesudah']) : null,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
        ]);
    }

    /**
     * Kode akun kas/bank utama milik BUMDes.
     */
    public function kasKode(int $bumdesId): string
    {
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

        // Exception domain (bukan SQL) membawa pesan yang sudah ramah pengguna.
        if ($e instanceof \RuntimeException) {
            return $message;
        }

        return 'Operasi transaksi gagal diproses.';
    }
}
