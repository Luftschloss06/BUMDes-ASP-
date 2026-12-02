<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    protected $fillable = [
        'bumdes_code',
        'log_code',
        'logged_date',
        'logged_time',
        'actor_key',
        'actor_name',
        'actor_role',
        'actor_initials',
        'actor_ip',
        'action_category',
        'action_label',
        'object_ref',
        'unit_key',
        'unit_name',
        'summary_html',
        'summary_plain',
        'reason_note',
        'previous_state',
        'new_state',
        'changed_properties_count',
        'previous_hash',
        'sha256_hash',
        'merkle_root',
        'sort_order',
    ];

    protected $casts = [
        'logged_date' => 'date',
        'previous_state' => 'array',
        'new_state' => 'array',
        'changed_properties_count' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Protokol Anti-Tamper (Immutable Ledger):
     * Mencegah segala bentuk modifikasi (UPDATE) atau penghapusan (DELETE) entri audit log.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Protokol Anti-Tamper: Entri Audit Log bersifat immutable dan tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Protokol Anti-Tamper: Entri Audit Log bersifat immutable dan tidak dapat dihapus.');
        });
    }

    public function scopeForTenant(Builder $query, string $bumdesCode = 'TMS-5301-PROV'): Builder
    {
        return $query->where('bumdes_code', $bumdesCode);
    }

    public function getFormattedDateAttribute(): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        if (!$this->logged_date) {
            return '-';
        }

        return $this->logged_date->format('d') . ' '
            . ($months[(int) $this->logged_date->format('n')] ?? $this->logged_date->format('M')) . ' '
            . $this->logged_date->format('Y');
    }

    public function getFormattedTimestampAttribute(): string
    {
        return $this->formatted_date . ', ' . $this->logged_time . ' WIB';
    }

    /**
     * Menghitung hash kriptografis SHA-256 deterministik dari muatan entri audit.
     */
    public static function computeEntryHash(array $payload, string $previousHash): string
    {
        $canonical = json_encode([
            'bumdes_code' => $payload['bumdes_code'] ?? 'TMS-5301-PROV',
            'log_code' => $payload['log_code'],
            'logged_date' => (string) $payload['logged_date'],
            'logged_time' => (string) $payload['logged_time'],
            'actor_name' => $payload['actor_name'],
            'action_category' => $payload['action_category'],
            'object_ref' => $payload['object_ref'],
            'summary_plain' => $payload['summary_plain'],
            'previous_hash' => $previousHash,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash('sha256', (string) $canonical);
    }

    /**
     * Merekam peristiwa audit baru secara berantai (Hash-Chained Immutable Entry).
     * Dapat dipanggil dari controller atau observer modul lain di Desa Tirta App.
     */
    public static function record(array $attributes): self
    {
        $bumdesCode = $attributes['bumdes_code'] ?? 'TMS-5301-PROV';
        $lastEntry = self::forTenant($bumdesCode)->orderByDesc('id')->first();
        $previousHash = $lastEntry
            ? $lastEntry->sha256_hash
            : str_repeat('0', 64);

        $computedHash = $attributes['sha256_hash'] ?? self::computeEntryHash($attributes, $previousHash);

        return self::create(array_merge([
            'bumdes_code' => $bumdesCode,
            'actor_ip' => request()?->ip() ?? '127.0.0.1',
            'merkle_root' => '#MTR-2024-Q4-019',
            'sort_order' => 100,
        ], $attributes, [
            'previous_hash' => $previousHash,
            'sha256_hash' => $computedHash,
        ]));
    }

    /**
     * Memverifikasi integritas rantai SHA-256 seluruh entri audit log tenant.
     *
     * @return array{valid: bool, total_checked: int, broken_log_code: ?string}
     */
    public static function verifyChain(string $bumdesCode = 'TMS-5301-PROV'): array
    {
        $entries = self::forTenant($bumdesCode)->orderBy('id')->get();
        $expectedPrevHash = str_repeat('0', 64);
        $checked = 0;

        foreach ($entries as $entry) {
            $checked++;
            if ($entry->previous_hash !== $expectedPrevHash) {
                return [
                    'valid' => false,
                    'total_checked' => $checked,
                    'broken_log_code' => $entry->log_code,
                ];
            }

            $recalculated = self::computeEntryHash([
                'bumdes_code' => $entry->bumdes_code,
                'log_code' => $entry->log_code,
                'logged_date' => $entry->logged_date?->format('Y-m-d'),
                'logged_time' => $entry->logged_time,
                'actor_name' => $entry->actor_name,
                'action_category' => $entry->action_category,
                'object_ref' => $entry->object_ref,
                'summary_plain' => $entry->summary_plain,
            ], $expectedPrevHash);

            if (!hash_equals($entry->sha256_hash, $recalculated)) {
                return [
                    'valid' => false,
                    'total_checked' => $checked,
                    'broken_log_code' => $entry->log_code,
                ];
            }

            $expectedPrevHash = $entry->sha256_hash;
        }

        return [
            'valid' => true,
            'total_checked' => $checked,
            'broken_log_code' => null,
        ];
    }
}
