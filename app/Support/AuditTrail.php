<?php

namespace App\Support;

use App\Models\AuditLog;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Arr;

/**
 * Pembantu pencatatan audit trail untuk perubahan data master.
 *
 * Semua entri ditulis ke tabel resmi `audit_log` dengan aksi yang sesuai
 * (BUAT/UBAH/BATAL). Hanya atribut yang benar-benar berubah yang disimpan
 * pada `nilai_sebelum`/`nilai_sesudah` agar jejak audit mudah dibaca.
 */
class AuditTrail
{
    /**
     * Catat pembuatan entitas baru.
     *
     * @param array<string, mixed> $after
     */
    public static function created(string $entitas, $entitasId, array $after, ?int $unitUsahaId = null): void
    {
        AuditLog::record([
            'aksi' => 'BUAT',
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'unit_usaha_id' => $unitUsahaId ?? self::unitId($after),
            'nilai_sesudah' => self::scalars($after),
        ]);
    }

    /**
     * Catat perubahan entitas (hanya field yang berubah).
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    public static function updated(string $entitas, $entitasId, array $before, array $after, ?int $unitUsahaId = null): void
    {
        [$changedBefore, $changedAfter] = self::diff($before, $after);

        if ($changedAfter === []) {
            return;
        }

        AuditLog::record([
            'aksi' => 'UBAH',
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'unit_usaha_id' => $unitUsahaId ?? self::unitId($after) ?? self::unitId($before),
            'nilai_sebelum' => $changedBefore,
            'nilai_sesudah' => $changedAfter,
        ]);
    }

    /**
     * Catat perubahan status (aktif/nonaktif) sebagai aksi UBAH.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    public static function statusChanged(string $entitas, $entitasId, array $before, array $after, ?int $unitUsahaId = null): void
    {
        self::updated($entitas, $entitasId, $before, $after, $unitUsahaId);
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private static function diff(array $before, array $after): array
    {
        $changedBefore = [];
        $changedAfter = [];

        foreach ($after as $key => $value) {
            $old = Arr::get($before, $key);

            if (self::normalize($old) === self::normalize($value)) {
                continue;
            }

            $changedBefore[$key] = self::scalar($old);
            $changedAfter[$key] = self::scalar($value);
        }

        return [$changedBefore, $changedAfter];
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private static function scalars(array $values): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            $result[$key] = self::scalar($value);
        }

        return $result;
    }

    /**
     * Ubah nilai menjadi tipe yang aman untuk JSON audit.
     */
    private static function scalar($value)
    {
        if ($value instanceof CarbonInterface || $value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            return $value->toArray();
        }

        return $value;
    }

    private static function normalize($value): string
    {
        return json_encode(self::scalar($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function unitId(array $values): ?int
    {
        $id = $values['unit_usaha_id'] ?? null;

        return $id !== null && $id !== '' ? (int) $id : null;
    }
}
