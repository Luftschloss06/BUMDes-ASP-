<?php

namespace App\Console\Commands;

use App\Console\Concerns\MenjalankanBerkasSql;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Menambahkan kolom `bumdes.kecamatan` pada database yang dibuat sebelum
 * kolom tersebut ada, lalu menyegarkan view kompatibilitas `bumdes_profiles`.
 *
 * Registrasi BUMDes sudah mengumpulkan kecamatan, tetapi skema lama belum
 * menyimpannya. Perintah ini membuat data kecamatan bisa disimpan dan
 * ditampilkan/diubah pada halaman Profil BUMDes tanpa menghapus data.
 */
class PerbaikiKecamatan extends Command
{
    use MenjalankanBerkasSql;

    protected $signature = 'db:perbaiki-kecamatan
                            {--force : Jalankan tanpa konfirmasi}
                            {--soft : Jangan gagalkan deployment bila perbaikan tidak bisa dijalankan}';

    protected $description = 'Tambahkan kolom bumdes.kecamatan dan segarkan view profil BUMDes';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Tambahkan kolom kecamatan dan segarkan view profil?', true)) {
            return self::FAILURE;
        }

        try {
            if (! Schema::hasTable('bumdes')) {
                $this->warn('Tabel bumdes belum ada; skema database belum diimpor. Perbaikan dilewati.');

                return self::SUCCESS;
            }

            if (Schema::hasColumn('bumdes', 'kecamatan')) {
                $this->line('Kolom bumdes.kecamatan sudah ada.');
            } else {
                Schema::table('bumdes', function (Blueprint $table) {
                    $table->string('kecamatan', 100)->nullable()->after('desa');
                });
                $this->line('Kolom bumdes.kecamatan ditambahkan.');
            }

            DB::statement('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

            $jumlah = $this->jalankanBerkasSql(database_path('mysql/09_kompatibilitas_view.sql'));
            $this->line($jumlah.' statement view dijalankan.');
        } catch (Throwable $e) {
            if ($this->option('soft')) {
                $this->warn('Perbaikan kolom kecamatan gagal, deployment tetap dilanjutkan: '.$e->getMessage());

                return self::SUCCESS;
            }

            $this->error('Gagal memperbaiki kolom kecamatan: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->line('Kolom bumdes.kecamatan: '.(Schema::hasColumn('bumdes', 'kecamatan') ? 'ada' : 'TIDAK ADA'));
        $this->line('View bumdes_profiles.kecamatan: '.(Schema::hasColumn('bumdes_profiles', 'kecamatan') ? 'ada' : 'TIDAK ADA'));
        $this->info('Selesai. Kolom kecamatan dan view profil sudah siap.');

        return self::SUCCESS;
    }
}
