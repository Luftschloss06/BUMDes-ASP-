<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('DesaTirta2026!');

        $data = [
            ['Drs. H. Mulyadi Pratama', '3302190104680001', 'mulyadi.direktur', 'direktur', 'Direktur BUMDes', 'Pengambil Keputusan & Pelaporan Akhir', 'shield', 'aktif', '2024-01-10'],
            ['Bambang Sudirman, S.Kom', '3302191508850003', 'bambang.pengelola', 'pengelola', 'Pengelola BUMDes', 'Admin Operasional Utama Desa', 'manage_accounts', 'aktif', '2024-01-10'],
            ['Siti Aminah, S.E.', '3302194511900002', 'siti.keuangan', 'pengelola', 'Pengelola - Air Bersih PAM', 'Entri Transaksi & Kasir Meteran Air', 'water_damage', 'aktif', '2024-02-14'],
            ['Joko Prasetyo', '3302192109920004', 'joko.wisata', 'pengelola', 'Pengelola - Ekowisata Sendang', 'Tiketing Wahana & Retribusi Parkir', 'nature_people', 'aktif', '2024-03-20'],
            ['Ir. H. Suprapto', '3302190306650005', 'suprapto.kades', 'pemdes', 'Pemerintah Desa', 'Kepala Desa (Penasihat Ex-Officio)', 'account_balance', 'aktif', '2024-01-12'],
            ['Budi Santoso', '3302191907720002', 'budi.pengawas', 'pemdes', 'Pemerintah Desa', 'BPD Sukamaju (Badan Pengawas)', 'policy', 'nonaktif', '2024-04-05'],
            ['Dewi Lestari, S.Pd.', '3302196004880006', 'dewi.simpanpinjam', 'pengelola', 'Pengelola - Simpan Pinjam', 'Pencatatan Angsuran & Kas Unit', 'storefront', 'aktif', '2024-04-18'],
            ['Agus Hermawan', '3302190809830007', 'agus.pasar', 'pengelola', 'Pengelola - Pasar Desa', 'Penarikan Retribusi Lapak', 'storefront', 'aktif', '2024-05-02'],
            ['Rina Wulandari, S.Kom', '3302195612950008', 'rina.kiostani', 'pengelola', 'Pengelola - Kios Tani', 'Stok Pupuk & Penjualan Hasil Tani', 'storefront', 'aktif', '2024-05-21'],
            ['H. Slamet Riyadi, M.M.', '3302191402700009', 'slamet.direktur', 'direktur', 'Direktur BUMDes', 'Pengesahan Laporan Tutup Buku Bulanan', 'shield', 'aktif', '2024-06-03'],
            ['Eko Nugroho', '3302192705780010', 'eko.sekdes', 'pemdes', 'Pemerintah Desa', 'Sekretaris Desa (Pengawasan Neraca)', 'account_balance', 'aktif', '2024-06-11'],
            ['Wahyu Setiawan', '3302190111820011', 'wahyu.bpd', 'pemdes', 'Pemerintah Desa', 'BPD Sukamaju (Anggota Pengawas)', 'policy', 'nonaktif', '2024-07-08'],
            ['Nurul Hidayah, S.E.', '3302196403910012', 'nurul.bendahara', 'pemdes', 'Pemerintah Desa', 'Bendahara Desa (Dividen PADes)', 'account_balance', 'aktif', '2024-07-22'],
            ['Taufik Hidayat', '3302191009870013', 'taufik.kaur', 'pemdes', 'Pemerintah Desa', 'Kaur Perencanaan (Audit Trail)', 'policy', 'aktif', '2024-08-01'],
        ];

        foreach ($data as [$nama, $nik, $user, $peran, $label, $jabatan, $ikon, $status, $tgl]) {
            Pengguna::create([
                'nama' => $nama,
                'nik' => $nik,
                'username' => $user,
                'password' => $defaultPassword,
                'peran' => $peran,
                'label_peran' => $label,
                'jabatan' => $jabatan,
                'ikon' => $ikon,
                'status' => $status,
                'tanggal_dibuat' => $tgl,
            ]);
        }
    }
}
