<?php

namespace Database\Seeders;

use App\Models\DaftarAkun;
use Illuminate\Database\Seeder;

class DaftarAkunSeeder extends Seeder
{
    /**
     * Seed 48 Bagan Akun Standar BUMDes (SAK-ETAP & Kemendesa v2.4)
     * untuk tenant TMS-5301-PROV (Tirta Mandiri Sejahtera).
     */
    public function run(): void
    {
        $bumdesCode = 'TMS-5301-PROV';

        $accounts = [
            // 7 Akun Utama yang tampil di halaman pertama (urut sesuai tampilan desain)
            ['1', '1-101', 'Kas Operasional Utama', 'Aset Lancar', 'DEBIT', 284, 'AKTIF', true, 'Kas fisik bendahara kantor pusat BUMDes', 1],
            ['1', '1-102', 'Bank Rekening BUMDes (BRI)', 'Aset Lancar', 'DEBIT', 142, 'AKTIF', false, 'Rekening giro operasional No. 0321-01-000492-30-1', 2],
            ['2', '2-101', 'Hutang Usaha Pihak Ketiga', 'Liabilitas Jangka Pendek', 'KREDIT', 37, 'AKTIF', false, 'Kewajiban pengadaan suku cadang & pipa distribusi', 3],
            ['3', '3-101', 'Penyertaan Modal Desa (APBDes)', 'Ekuitas / Modal', 'KREDIT', 12, 'AKTIF', true, 'Modal dasar awal dan tambahan dari transfer kas desa', 4],
            ['4', '4-101', 'Pendapatan Usaha Air Bersih (PAMDes)', 'Pendapatan Usaha', 'KREDIT', 512, 'AKTIF', false, 'Retribusi bulanan pemakaian meteran air warga 8 Dusun', 5],
            ['5', '5-101', 'Beban Listrik PLN & Pompa Air', 'Beban Operasional', 'DEBIT', 64, 'AKTIF', false, 'Biaya daya operasional genset dan gardu pompa utama', 6],
            ['5', '5-109', 'Beban Sewa Alat Traktor (Unit Lama)', 'Beban Operasional', 'DEBIT', 18, 'NONAKTIF', false, 'Unit usaha telah dialihkan ke KUD Mandiri tahun 2023', 7],

            // Sisa Kelompok 1-000 Aset (14 akun tambahan -> total 16 akun Aset)
            ['1', '1-103', 'Kas Kecil Unit PAMDes', 'Aset Lancar', 'DEBIT', 95, 'AKTIF', false, 'Kas operasional harian loket pembayaran air bersih', 10],
            ['1', '1-104', 'Bank BPD NTT - Rekening Cadangan', 'Aset Lancar', 'DEBIT', 24, 'AKTIF', false, 'Rekening penampungan dana cadangan pemeliharaan jaringan', 11],
            ['1', '1-105', 'Piutang Retribusi Air Pelanggan', 'Aset Lancar', 'DEBIT', 88, 'AKTIF', false, 'Tagihan pemakaian air rumah tangga belum terbayar', 12],
            ['1', '1-106', 'Piutang Usaha Unit Perdagangan', 'Aset Lancar', 'DEBIT', 19, 'AKTIF', false, 'Piutang penjualan sarana produksi pertanian warga', 13],
            ['1', '1-107', 'Cadangan Kerugian Piutang', 'Aset Lancar', 'KREDIT', 4, 'AKTIF', false, 'Penyisihan estimasi piutang retribusi tak tertagih', 14],
            ['1', '1-108', 'Persediaan Suku Cadang & Pipa PVC', 'Aset Lancar', 'DEBIT', 41, 'AKTIF', false, 'Stok meteran air, pipa distribusi, dan katup sambungan', 15],
            ['1', '1-109', 'Persediaan Bahan Kimia Penjernih', 'Aset Lancar', 'DEBIT', 33, 'AKTIF', false, 'Stok kaporit dan tawas instalasi pengolahan air', 16],
            ['1', '1-110', 'Sewa Dibayar di Muka', 'Aset Lancar', 'DEBIT', 6, 'AKTIF', false, 'Pembayaran sewa lahan bak penampungan air dusun', 17],
            ['1', '1-201', 'Tanah & Lahan Instalasi Sumber Air', 'Aset Tetap', 'DEBIT', 2, 'AKTIF', true, 'Aset tanah hak guna pengelolaan sumber mata air desa', 18],
            ['1', '1-202', 'Bangunan & Bak Reservoir Utama', 'Aset Tetap', 'DEBIT', 8, 'AKTIF', false, 'Konstruksi bak penampungan dan rumah pompa induk', 19],
            ['1', '1-203', 'Jaringan Perpipaan Distribusi Desa', 'Aset Tetap', 'DEBIT', 15, 'AKTIF', false, 'Jaringan pipa induk dan distribusi 8 wilayah dusun', 20],
            ['1', '1-204', 'Mesin Pompa Submersible & Genset', 'Aset Tetap', 'DEBIT', 11, 'AKTIF', false, 'Perangkat pompa tekanan tinggi dan generator cadangan', 21],
            ['1', '1-205', 'Peralatan Kantor & Komputer Loket', 'Aset Tetap', 'DEBIT', 9, 'AKTIF', false, 'Perangkat komputer kasir, printer thermal, dan mebel', 22],
            ['1', '1-209', 'Akumulasi Penyusutan Aset Tetap', 'Aset Tetap', 'KREDIT', 24, 'AKTIF', true, 'Akumulasi penyusutan periodik aset tetap BUMDes', 23],

            // Sisa Kelompok 2-000 Kewajiban (7 akun tambahan -> total 8 akun Kewajiban)
            ['2', '2-102', 'Hutang Biaya Listrik & Operasional', 'Liabilitas Jangka Pendek', 'KREDIT', 22, 'AKTIF', false, 'Akrual tagihan utilitas bulanan yang masih harus dibayar', 30],
            ['2', '2-103', 'Hutang Honorarium Pengurus & Teknis', 'Liabilitas Jangka Pendek', 'KREDIT', 18, 'AKTIF', false, 'Kewajiban insentif petugas pencatat meteran lapangan', 31],
            ['2', '2-104', 'Pendapatan Diterima di Muka', 'Liabilitas Jangka Pendek', 'KREDIT', 14, 'AKTIF', false, 'Deposit pembayaran langganan air di muka oleh pelanggan', 32],
            ['2', '2-105', 'Hutang Pajak PPh / PPN Terutang', 'Liabilitas Jangka Pendek', 'KREDIT', 9, 'AKTIF', false, 'Kewajiban pemotongan dan penyetoran pajak negara', 33],
            ['2', '2-109', 'Titipan Dana Sosial Warga (Arsip)', 'Liabilitas Jangka Pendek', 'KREDIT', 7, 'NONAKTIF', false, 'Rekening penampungan lama sebelum pemisahan kas sosial', 34],
            ['2', '2-201', 'Pinjaman Jangka Panjang Bank', 'Liabilitas Jangka Panjang', 'KREDIT', 5, 'AKTIF', false, 'Fasilitas kredit investasi perluasan jaringan pipa', 35],
            ['2', '2-202', 'Kewajiban Dana Bergulir Program', 'Liabilitas Jangka Panjang', 'KREDIT', 3, 'AKTIF', false, 'Kewajiban pengembalian dana penguatan modal', 36],

            // Sisa Kelompok 3-000 Ekuitas (5 akun tambahan -> total 6 akun Ekuitas)
            ['3', '3-102', 'Penyertaan Modal Masyarakat Desa', 'Ekuitas / Modal', 'KREDIT', 6, 'AKTIF', false, 'Kontribusi modal kelompok swadaya masyarakat desa', 40],
            ['3', '3-103', 'Hibah & Bantuan Peralatan Pemerintah', 'Ekuitas / Modal', 'KREDIT', 4, 'AKTIF', false, 'Aset hibah sarana air bersih dari pemerintah daerah', 41],
            ['3', '3-104', 'Cadangan Umum Laba Ditahan', 'Ekuitas / Modal', 'KREDIT', 10, 'AKTIF', false, 'Akumulasi sisa hasil usaha yang dicadangkan BUMDes', 42],
            ['3', '3-200', 'Ikhtisar Laba Rugi', 'Ekuitas / Modal', 'KREDIT', 12, 'AKTIF', true, 'Akun perantara penutupan buku akhir tahun anggaran', 43],
            ['3', '3-201', 'Laba / Rugi Tahun Berjalan', 'Ekuitas / Modal', 'KREDIT', 12, 'AKTIF', true, 'Selisih bersih pendapatan dan beban periode berjalan', 44],

            // Sisa Kelompok 4-000 Pendapatan (10 akun tambahan -> total 11 akun Pendapatan)
            ['4', '4-102', 'Pendapatan Sambungan Baru (SR)', 'Pendapatan Usaha', 'KREDIT', 76, 'AKTIF', false, 'Biaya pemasangan instalasi meteran sambungan rumah baru', 50],
            ['4', '4-103', 'Pendapatan Denda Keterlambatan', 'Pendapatan Usaha', 'KREDIT', 49, 'AKTIF', false, 'Denda administrasi keterlambatan pembayaran tagihan air', 51],
            ['4', '4-104', 'Pendapatan Jasa Penyambungan Kembali', 'Pendapatan Usaha', 'KREDIT', 21, 'AKTIF', false, 'Biaya aktivasi ulang sambungan meteran tersegel', 52],
            ['4', '4-105', 'Pendapatan Pengisian Air Tangki Desa', 'Pendapatan Usaha', 'KREDIT', 34, 'AKTIF', false, 'Penjualan air bersih curah melalui armada tangki', 53],
            ['4', '4-106', 'Pendapatan Unit Perdagangan & Saprotan', 'Pendapatan Usaha', 'KREDIT', 63, 'AKTIF', false, 'Penjualan pupuk, benih, dan kebutuhan pokok warga', 54],
            ['4', '4-107', 'Pendapatan Jasa Sewa Gedung & Aula', 'Pendapatan Usaha', 'KREDIT', 19, 'AKTIF', false, 'Retribusi penyewaan fasilitas balai pertemuan BUMDes', 55],
            ['4', '4-108', 'Pendapatan Agen Laku Pandai & PPOB', 'Pendapatan Usaha', 'KREDIT', 112, 'AKTIF', false, 'Komisi layanan pembayaran listrik, pulsa, dan transfer', 56],
            ['4', '4-109', 'Pendapatan Jasa Pengelolaan Sampah (Arsip)', 'Pendapatan Usaha', 'KREDIT', 15, 'NONAKTIF', false, 'Layanan kebersihan dialihkan ke Pokdarwis tahun 2024', 57],
            ['4', '4-201', 'Pendapatan Jasa Giro & Bunga Bank', 'Pendapatan Lain-lain', 'KREDIT', 24, 'AKTIF', false, 'Bunga rekening giro bank operasional BUMDes', 58],
            ['4', '4-202', 'Pendapatan Lain-lain di Luar Usaha', 'Pendapatan Lain-lain', 'KREDIT', 7, 'AKTIF', false, 'Penerimaan insidental non-operasional utama', 59],

            // Sisa Kelompok 5-000 Beban (5 akun tambahan -> total 7 akun Beban)
            ['5', '5-102', 'Beban Pemeliharaan Pipa & Meteran', 'Beban Operasional', 'DEBIT', 53, 'AKTIF', false, 'Biaya perbaikan kebocoran pipa dan kalibrasi meteran', 60],
            ['5', '5-103', 'Beban Bahan Kimia & Uji Kualitas Air', 'Beban Operasional', 'DEBIT', 29, 'AKTIF', false, 'Pembelian kaporit, tawas, dan pengujian laboratorium air', 61],
            ['5', '5-104', 'Beban Gaji & Honorarium Pengelola', 'Beban Administrasi & Umum', 'DEBIT', 48, 'AKTIF', false, 'Honorarium pengurus harian, kasir, dan teknisi lapangan', 62],
            ['5', '5-105', 'Beban ATK, Kuitansi & Cetakan Loket', 'Beban Administrasi & Umum', 'DEBIT', 31, 'AKTIF', false, 'Pengadaan kertas thermal, buku kas, dan alat tulis kantor', 63],
            ['5', '5-106', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'DEBIT', 24, 'AKTIF', false, 'Beban alokasi penyusutan aset tetap unit usaha', 64],
        ];

        foreach ($accounts as $row) {
            DaftarAkun::updateOrCreate(
                [
                    'bumdes_code' => $bumdesCode,
                    'code' => $row[1],
                ],
                [
                    'category' => $row[0],
                    'name' => $row[2],
                    'sub_category' => $row[3],
                    'normal_balance' => $row[4],
                    'journal_usage_count' => $row[5],
                    'status' => $row[6],
                    'is_system_locked' => $row[7],
                    'is_kemendesa_compliant' => true,
                    'description' => $row[8],
                    'sort_order' => $row[9],
                ]
            );
        }
    }
}
