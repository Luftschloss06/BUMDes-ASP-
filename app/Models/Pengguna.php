<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengguna extends Model
{
    protected $table = 'pengguna';

    protected $fillable = [
        'nama', 'nik', 'username', 'password', 'peran', 'label_peran', 'jabatan', 'ikon', 'status', 'tanggal_dibuat',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'tanggal_dibuat' => 'date',
    ];

    public const PERAN = [
        'pengelola' => 'Pengelola BUMDes',
        'direktur'  => 'Direktur BUMDes',
        'pemdes'    => 'Pemerintah Desa',
    ];

    public const DESKRIPSI_PERAN = [
        'pengelola' => 'Memegang peranan operasional harian kasir unit, stok air PAM, atau karcis wisata.',
        'direktur'  => 'Otorisasi transaksi, manajemen anggaran, validasi laporan keuangan berkala.',
        'pemdes'    => 'Akses penasihat & pengawas BPD untuk memantau buku transaksi dan deviden desa.',
    ];

    public const DEFAULT_JABATAN = [
        'pengelola' => 'Admin Operasional Unit Usaha Desa',
        'direktur'  => 'Pengambil Keputusan & Pelaporan Akhir',
        'pemdes'    => 'Pengawasan & Audit Transaksi Desa',
    ];

    public const IKON_PERAN = [
        'pengelola' => 'manage_accounts',
        'direktur'  => 'shield',
        'pemdes'    => 'account_balance',
    ];

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif');
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/[\s.,]+/', trim($this->nama), -1, PREG_SPLIT_NO_EMPTY);
        $kata = array_values(array_filter($kata, fn ($k) => !in_array(strtolower($k), ['drs', 'dr', 'ir', 'h', 'hj'])));

        return strtoupper(mb_substr($kata[0] ?? '?', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    }

    public function getKelasAvatarAttribute(): string
    {
        if ($this->status !== 'aktif') {
            return 'bg-surface-container-high text-outline';
        }

        if ($this->peran === 'direktur') {
            return 'bg-secondary-container text-on-secondary-container';
        }

        if ($this->peran === 'pemdes') {
            return 'bg-surface-container-highest text-on-surface';
        }

        if (str_contains(strtolower($this->label_peran), 'air')) {
            return 'bg-tertiary-fixed text-on-tertiary-fixed';
        }

        if (str_contains(strtolower($this->label_peran), 'wisata')) {
            return 'bg-secondary-fixed text-on-secondary-fixed';
        }

        return 'bg-primary-fixed text-on-primary-fixed';
    }

    public function getKelasChipPeranAttribute(): string
    {
        if ($this->status !== 'aktif') {
            return 'bg-surface-container-highest text-on-surface-variant';
        }

        return match ($this->peran) {
            'direktur' => 'bg-secondary-container/80 text-on-secondary-container',
            'pemdes'   => 'bg-tertiary-fixed text-on-tertiary-fixed',
            default    => 'bg-surface-container-high text-primary',
        };
    }
}
