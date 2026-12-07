<?php

namespace App\Support;

use App\Models\Bumdes;

/**
 * Resolusi tenant aktif (BUMDes) berdasarkan pengguna yang sedang login.
 *
 * Skema resmi `desa_tirta` bersifat multi-tenant: setiap pengguna terikat
 * pada satu `bumdes_id` (kecuali Admin Platform). Seluruh query aplikasi
 * harus dibatasi ke tenant ini.
 */
class Tenant
{
    public static function id(): ?int
    {
        $id = auth()->user()?->bumdes_id;

        return $id !== null ? (int) $id : null;
    }

    public static function code(): string
    {
        $user = auth()->user();

        if ($user && $user->relationLoaded('bumdes') && $user->bumdes) {
            return $user->bumdes->kode_bumdes;
        }

        if ($user && $user->bumdes_id) {
            $code = Bumdes::query()->whereKey($user->bumdes_id)->value('kode_bumdes');

            if ($code) {
                return $code;
            }
        }

        return (string) session('active_bumdes_code', 'BD01');
    }

    public static function kode(): string
    {
        return self::code();
    }

    public static function requireId(): int
    {
        $id = self::id();

        if ($id === null) {
            abort(403, 'Akun Admin Platform tidak terikat pada BUMDes operasional.');
        }

        return $id;
    }

    public static function profile(): ?Bumdes
    {
        $id = self::id();

        if ($id) {
            return Bumdes::query()->find($id);
        }

        return Bumdes::query()->orderBy('bumdes_id')->first();
    }

    public static function isAdminPlatform(): bool
    {
        return self::id() === null;
    }
}
