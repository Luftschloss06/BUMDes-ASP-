<?php

namespace App\Console\Commands;

use App\Support\UnitUsahaAwal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Membuat unit Air Bersih awal untuk BUMDes yang belum memiliki unit usaha.
 *
 * BUMDes hasil registrasi sebelum perbaikan belum memiliki unit, sehingga
 * halaman PAM pada role pengelola mengembalikan 404. Perintah ini aman
 * dijalankan berulang: BUMDes yang sudah punya unit dilewati.
 */
class BuatUnitAwal extends Command
{
    protected $signature = 'db:buat-unit-awal
                            {--force : Jalankan tanpa konfirmasi}
                            {--soft : Jangan gagalkan deployment bila perbaikan tidak bisa dijalankan}';

    protected $description = 'Buat unit Air Bersih awal untuk BUMDes yang belum memiliki unit usaha';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Buat unit Air Bersih awal untuk BUMDes yang belum punya unit?', true)) {
            return self::FAILURE;
        }

        try {
            foreach (['bumdes', 'unit_usaha', 'jenis_usaha', 'pengguna', 'kategori_pelanggan', 'tarif'] as $table) {
                if (! Schema::hasTable($table)) {
                    $this->warn("Tabel {$table} belum ada; perbaikan dilewati.");

                    return self::SUCCESS;
                }
            }

            $daftar = DB::table('bumdes as b')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('unit_usaha as u')
                        ->whereColumn('u.bumdes_id', 'b.bumdes_id');
                })
                ->orderBy('b.bumdes_id')
                ->get(['b.bumdes_id', 'b.nama_bumdes']);

            $dibuat = 0;

            foreach ($daftar as $bumdes) {
                $penggunaId = DB::table('pengguna as p')
                    ->join('peran as r', 'r.peran_id', '=', 'p.peran_id')
                    ->where('p.bumdes_id', $bumdes->bumdes_id)
                    ->where('r.kode_peran', 'PENGELOLA')
                    ->orderBy('p.pengguna_id')
                    ->value('p.pengguna_id');

                if (! $penggunaId) {
                    $penggunaId = DB::table('pengguna')
                        ->where('bumdes_id', $bumdes->bumdes_id)
                        ->orderBy('pengguna_id')
                        ->value('pengguna_id');
                }

                if (! $penggunaId) {
                    $penggunaId = DB::table('pengguna')
                        ->whereNull('bumdes_id')
                        ->orderBy('pengguna_id')
                        ->value('pengguna_id');
                }

                DB::transaction(function () use ($bumdes, $penggunaId) {
                    UnitUsahaAwal::buatUntukBumdes(
                        (int) $bumdes->bumdes_id,
                        (string) $bumdes->nama_bumdes,
                        $penggunaId ? (int) $penggunaId : null
                    );
                });

                $dibuat++;
            }

            $unitTanpaKategori = DB::table('unit_usaha as u')
                ->join('jenis_usaha as j', 'j.jenis_usaha_id', '=', 'u.jenis_usaha_id')
                ->where('j.nama_jenis', 'Air Bersih')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('kategori_pelanggan as k')
                        ->whereColumn('k.unit_usaha_id', 'u.unit_usaha_id');
                })
                ->orderBy('u.unit_usaha_id')
                ->pluck('u.unit_usaha_id');

            $kategoriDibuat = 0;

            foreach ($unitTanpaKategori as $unitId) {
                if (UnitUsahaAwal::pastikanKategoriDanTarif((int) $unitId)) {
                    $kategoriDibuat++;
                }
            }

            $this->info("Selesai. {$dibuat} unit Air Bersih awal dibuat dan {$kategoriDibuat} unit dilengkapi kategori pelanggan serta tarif standar.");
        } catch (Throwable $e) {
            if ($this->option('soft')) {
                $this->warn('Pembuatan unit awal gagal, deployment tetap dilanjutkan: ' . $e->getMessage());

                return self::SUCCESS;
            }

            $this->error('Gagal membuat unit awal: ' . $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
