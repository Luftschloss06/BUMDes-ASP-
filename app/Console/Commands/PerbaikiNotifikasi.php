<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Menambahkan kolom status baca notifikasi pada tabel pengguna untuk database
 * yang dibuat sebelum fitur notifikasi topbar ada.
 */
class PerbaikiNotifikasi extends Command
{
    protected $signature = 'db:perbaiki-notifikasi
                            {--force : Jalankan tanpa konfirmasi}
                            {--soft : Jangan gagalkan deployment bila perbaikan tidak bisa dijalankan}';

    protected $description = 'Tambahkan kolom pengguna.notifikasi_dibaca_at untuk status baca notifikasi';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Tambahkan kolom status baca notifikasi sekarang?', true)) {
            return self::FAILURE;
        }

        try {
            if (! Schema::hasTable('pengguna')) {
                $this->warn('Tabel pengguna belum ada; skema database belum diimpor. Perbaikan dilewati.');

                return self::SUCCESS;
            }

            if (Schema::hasColumn('pengguna', 'notifikasi_dibaca_at')) {
                $this->line('Kolom pengguna.notifikasi_dibaca_at sudah ada.');
            } else {
                Schema::table('pengguna', function (Blueprint $table) {
                    $table->timestamp('notifikasi_dibaca_at')->nullable()->after('status');
                });
                $this->line('Kolom pengguna.notifikasi_dibaca_at ditambahkan.');
            }
        } catch (Throwable $e) {
            if ($this->option('soft')) {
                $this->warn('Perbaikan notifikasi gagal, deployment tetap dilanjutkan: '.$e->getMessage());

                return self::SUCCESS;
            }

            $this->error('Gagal menambahkan kolom notifikasi: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Selesai. Status baca notifikasi siap digunakan.');

        return self::SUCCESS;
    }
}
