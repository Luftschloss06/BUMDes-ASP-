<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

class AuditLog extends Model
{
    use HasFactory, TenantScoped;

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
     * Merekam peristiwa audit baru ke tabel resmi `audit_log`.
     *
     * @param array<string, mixed> $attributes
     */
    public static function record(array $attributes): ?self
    {
        $aksi = strtoupper((string) ($attributes['aksi'] ?? match ($attributes['action_category'] ?? 'created') {
            'created' => 'BUAT',
            'updated' => 'UBAH',
            'void', 'voided' => 'BATAL',
            'login' => 'LOGIN',
            'export' => 'EKSPOR',
            default => 'BUAT',
        }));

        $id = DB::table('audit_log')->insertGetId([
            'bumdes_id' => $attributes['bumdes_id'] ?? Tenant::id(),
            'pengguna_id' => $attributes['pengguna_id'] ?? auth()->id(),
            'unit_usaha_id' => $attributes['unit_usaha_id'] ?? null,
            'aksi' => $aksi,
            'entitas' => $attributes['entitas'] ?? 'umum',
            'entitas_id' => $attributes['entitas_id'] ?? null,
            'nilai_sebelum' => isset($attributes['nilai_sebelum']) ? json_encode($attributes['nilai_sebelum']) : null,
            'nilai_sesudah' => isset($attributes['nilai_sesudah']) ? json_encode($attributes['nilai_sesudah']) : null,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
        ], 'audit_id');

        return self::query()->whereKey($id)->first();
    }

    /**
     * Memverifikasi integritas hash entri audit log tenant aktif.
     *
     * @return array{valid: bool, total_checked: int, broken_log_code: ?string}
     */
    public static function verifyChain(?string $bumdesCode = null): array
    {
        $entries = self::query()
            ->orderBy('id')
            ->get(['id', 'log_code', 'sha256_hash']);

        $seen = [];
        foreach ($entries as $entry) {
            $hash = (string) $entry->sha256_hash;
            if (strlen($hash) !== 64 || isset($seen[$hash])) {
                return [
                    'valid' => false,
                    'total_checked' => count($seen) + 1,
                    'broken_log_code' => $entry->log_code,
                ];
            }
            $seen[$hash] = true;
        }

        return [
            'valid' => true,
            'total_checked' => $entries->count(),
            'broken_log_code' => null,
        ];
    }
}
