<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Penanganan perbedaan collation antara database dan stored procedure.
 *
 * Parameter dan variabel lokal stored procedure mewarisi collation default
 * database saat procedure dibuat. Pada MySQL 8 (misalnya Railway) default-nya
 * `utf8mb4_0900_ai_ci`, sedangkan tabel aplikasi memakai `utf8mb4_unicode_ci`,
 * sehingga perbandingan seperti `nomor_tagihan LIKE CONCAT(v_prefix, '%')`
 * gagal dengan error 1267 "Illegal mix of collations".
 *
 * Kelas ini mendeteksi error tersebut, membuat ulang stored procedure dengan
 * collation eksplisit, lalu menjalankan ulang operasi satu kali. Dengan begitu
 * alur pencatatan tetap berjalan meskipun database lama belum sempat
 * menjalankan `php artisan db:perbaiki-collation`.
 */
class DatabaseCollation
{
    /**
     * Apakah exception berasal dari perbedaan collation (MySQL error 1267)?
     */
    public static function tidakCocok(Throwable $e): bool
    {
        $message = $e->getMessage();

        return str_contains($message, 'Illegal mix of collations')
            || str_contains($message, 'General error: 1267');
    }

    /**
     * Jalankan operasi; bila gagal karena collation, perbaiki procedure lalu
     * coba sekali lagi.
     *
     * @template T
     *
     * @param  callable():T  $operasi
     * @return T
     */
    public static function jalankan(callable $operasi): mixed
    {
        try {
            return $operasi();
        } catch (Throwable $e) {
            if (! self::tidakCocok($e)) {
                throw $e;
            }

            if (! self::perbaikiSkema()) {
                throw $e;
            }

            return $operasi();
        }
    }

    /**
     * Bangun ulang view kompatibilitas dan seluruh stored procedure agar
     * collation-nya eksplisit dan seragam dengan tabel.
     */
    public static function perbaikiSkema(): bool
    {
        try {
            Artisan::call('db:perbaiki-kecamatan', ['--force' => true, '--soft' => true]);
            Artisan::call('db:perbaiki-collation', ['--force' => true]);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
