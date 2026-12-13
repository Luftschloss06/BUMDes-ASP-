<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Pengguna aplikasi pada skema resmi `desa_tirta`.
 *
 * Tabel `pengguna` menyimpan kredensial di kolom `password_hash` dan peran
 * melalui relasi `peran_id` (bukan kolom `role` tunggal).
 */
class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    protected $primaryKey = 'pengguna_id';

    /**
     * Tabel pengguna hanya memiliki `created_at`.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'bumdes_id',
        'peran_id',
        'nama_lengkap',
        'username',
        'email',
        'password_hash',
        'status',
        'notifikasi_dibaca_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'notifikasi_dibaca_at' => 'datetime',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    /**
     * Kolom `remember_token` tidak ada pada skema resmi.
     */
    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // Sengaja tidak dipersistenkan: skema resmi tidak menyediakan kolom ini.
    }

    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'peran_id', 'peran_id');
    }

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class, 'bumdes_id', 'bumdes_id');
    }

    public function getRoleAttribute(): string
    {
        $kode = $this->peran?->kode_peran;

        return match ($kode) {
            'ADMIN_PLATFORM' => 'admin',
            'PENGELOLA' => 'pengelola',
            'DIREKTUR' => 'direktur',
            'PEMERINTAH_DESA' => 'pemdes',
            default => strtolower((string) $kode),
        };
    }

    public function getNameAttribute(): string
    {
        return (string) $this->nama_lengkap;
    }

    public function getNamaAttribute(): string
    {
        return (string) $this->nama_lengkap;
    }

    public function getLabelPeranAttribute(): string
    {
        return (string) ($this->peran?->nama_peran ?? 'Pengguna');
    }

    public function getJabatanAttribute(): string
    {
        return (string) ($this->peran?->nama_peran ?? 'Pengguna');
    }

    public function getIkonAttribute(): string
    {
        return match ($this->role) {
            'direktur' => 'shield',
            'pemdes' => 'account_balance',
            'admin' => 'admin_panel_settings',
            default => 'manage_accounts',
        };
    }

    public function getTanggalDibuatAttribute()
    {
        return $this->created_at;
    }

    public function getIdAttribute(): ?int
    {
        return $this->pengguna_id !== null ? (int) $this->pengguna_id : null;
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/[\s.,]+/', trim((string) $this->nama_lengkap), -1, PREG_SPLIT_NO_EMPTY);
        $kata = array_values(array_filter($kata, fn ($k) => ! in_array(strtolower($k), ['drs', 'dr', 'ir', 'h', 'hj'])));

        return strtoupper(mb_substr($kata[0] ?? '?', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    }

    public function getKelasAvatarAttribute(): string
    {
        if ($this->status !== 'aktif') {
            return 'bg-surface-container-high text-outline';
        }

        return match ($this->role) {
            'direktur' => 'bg-secondary-container text-on-secondary-container',
            'pemdes' => 'bg-surface-container-highest text-on-surface',
            default => 'bg-primary-fixed text-on-primary-fixed',
        };
    }

    public function getKelasChipPeranAttribute(): string
    {
        if ($this->status !== 'aktif') {
            return 'bg-surface-container-highest text-on-surface-variant';
        }

        return match ($this->role) {
            'direktur' => 'bg-secondary-container/80 text-on-secondary-container',
            'pemdes' => 'bg-tertiary-fixed text-on-tertiary-fixed',
            default => 'bg-surface-container-high text-primary',
        };
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function getRouteKeyName(): string
    {
        return 'pengguna_id';
    }
}
