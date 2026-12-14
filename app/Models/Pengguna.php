<?php

namespace App\Models;

/**
 * Alias domain untuk pengguna BUMDes.
 *
 * Model ini mewarisi seluruh perilaku autentikasi & akses `User`, tetapi
 * mempertahankan nama class lama agar controller/view administrasi akun
 * tidak perlu diubah total.
 */
class Pengguna extends User
{
    protected $table = 'pengguna';

    public const PERAN = [
        'pengelola' => 'Pengelola BUMDes',
        'direktur' => 'Direktur BUMDes',
        'pemdes' => 'Pemerintah Desa',
    ];

    public const DESKRIPSI_PERAN = [
        'pengelola' => 'Memegang peranan operasional harian kasir unit, stok air PAM, atau karcis wisata.',
        'direktur' => 'Otorisasi transaksi, manajemen anggaran, validasi laporan keuangan berkala.',
        'pemdes' => 'Akses penasihat & pengawas BPD untuk memantau buku transaksi dan deviden desa.',
    ];

    public const DEFAULT_JABATAN = [
        'pengelola' => 'Admin Operasional Unit Usaha Desa',
        'direktur' => 'Pengambil Keputusan & Pelaporan Akhir',
        'pemdes' => 'Pengawasan & Audit Transaksi Desa',
    ];

    public const IKON_PERAN = [
        'pengelola' => 'manage_accounts',
        'direktur' => 'shield',
        'pemdes' => 'account_balance',
    ];

    /**
     * Peta slug peran aplikasi -> kode peran pada tabel `peran`.
     */
    public const KODE_PERAN = [
        'pengelola' => 'PENGELOLA',
        'direktur' => 'DIREKTUR',
        'pemdes' => 'PEMERINTAH_DESA',
        'admin' => 'ADMIN_PLATFORM',
    ];
}
