<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardPemdesController extends Controller
{
    /**
     * Menampilkan Dashboard Pengawasan Pemerintah Desa (Mode Verifikasi & Read-Only).
     */
    public function index(Request $request)
    {
        $selectedPeriod = $request->input('period', '2024-10');
        $selectedUnit = $request->input('unit', 'all');

        $data = $this->buildSupervisoryData($selectedPeriod, $selectedUnit);

        return view('dashboard.pemdes', $data);
    }

    /**
     * Mengunduh ringkasan berkas pertanggungjawaban Musdes dalam format PDF atau Excel (.xlsx/.csv).
     */
    public function unduhBerkasMusdes(Request $request, string $format)
    {
        $selectedPeriod = $request->input('period', '2024-10');
        $selectedUnit = $request->input('unit', 'all');
        $data = $this->buildSupervisoryData($selectedPeriod, $selectedUnit);

        $filename = 'Bundel_Musdes_BUMDes_' . $selectedPeriod . '.' . ($format === 'xlsx' ? 'csv' : 'html');
        $mimeType = $format === 'xlsx' ? 'text/csv; charset=UTF-8' : 'text/html; charset=UTF-8';

        if ($format === 'xlsx') {
            $lines = [
                "BUNDEL PERTANGGUNGJAWABAN MUSDES - BUMDES TIRTA MANDIRI SEJAHTERA",
                "Periode," . ($data['periodOptions'][$selectedPeriod] ?? $selectedPeriod),
                "Cakupan Unit," . ($data['unitOptions'][$selectedUnit] ?? $selectedUnit),
                "",
                "Komponen Keuangan,Nominal (Rp)",
                "Total Omzet Pemasukan," . $data['metrics']['pemasukan'],
                "Total Beban Usaha BUMDes," . $data['metrics']['beban'],
                "Laba Bersih BUMDes (Surplus)," . $data['metrics']['laba_bersih'],
                "Proyeksi PADes (40%)," . $data['dividen']['pades'],
                "Penambahan Modal (30%)," . $data['dividen']['modal'],
                "Dana Cadangan (20%)," . $data['dividen']['cadangan'],
                "Dana Sosial (10%)," . $data['dividen']['sosial'],
            ];
            $content = "\xEF\xBB\xBF" . implode("\n", $lines);
        } else {
            $content = view('dashboard.pemdes', $data)->render();
        }

        return response($content, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Menyusun data pengawasan fiskal BUMDes, proyeksi PADes, skema dividen Musdes,
     * dan evaluasi performa 4 unit usaha (dapat dihubungkan ke Eloquent Model).
     */
    private function buildSupervisoryData(string $selectedPeriod, string $selectedUnit): array
    {
        $periodOptions = [
            '2024-10' => 'T.A. 2024 - Oktober (Bulan Berjalan)',
            '2024-Q3' => 'T.A. 2024 - Triwulan III (Juli - Sept)',
            '2024-Q2' => 'T.A. 2024 - Triwulan II (Apr - Jun)',
            '2024-Q1' => 'T.A. 2024 - Triwulan I (Jan - Mar)',
            '2023-FULL' => 'T.A. 2023 - Konsolidasi Tahunan',
        ];

        $unitOptions = [
            'all' => 'Konsolidasi Desa (Seluruh 4 Unit)',
            'air' => 'PAM Tirta Sejahtera',
            'sembako' => 'Toko Sembako Berkah',
            'wisata' => 'Ekowisata Sendang Geulis',
            'alsintan' => 'Sewa Alsintan & Traktor',
        ];

        $periodMultiplier = match ($selectedPeriod) {
            '2024-Q3' => 2.72,
            '2024-Q2' => 2.55,
            '2024-Q1' => 2.38,
            '2023-FULL' => 9.80,
            default => 1.0,
        };

        $unitBase = [
            'all' => [
                'pemasukan' => 48650000,
                'growth' => '+14,2%',
                'beban' => 16320000,
                'rasio_beban' => '33,5% dari omzet',
                'efisiensi_pagu' => 'Hemat 4,8% dr pagu',
                'laba_bersih' => 32330000,
                'marjin' => 'Marjin 66,4%',
                'jumlah_transaksi' => 142,
            ],
            'air' => [
                'pemasukan' => 28200000,
                'growth' => '+15,8%',
                'beban' => 6570000,
                'rasio_beban' => '23,3% dari omzet',
                'efisiensi_pagu' => 'Hemat 6,1% dr pagu',
                'laba_bersih' => 21630000,
                'marjin' => 'Marjin 76,7%',
                'jumlah_transaksi' => 68,
            ],
            'sembako' => [
                'pemasukan' => 7850000,
                'growth' => '+8,4%',
                'beban' => 5200000,
                'rasio_beban' => '66,2% dari omzet',
                'efisiensi_pagu' => 'Hemat 2,5% dr pagu',
                'laba_bersih' => 2650000,
                'marjin' => 'Marjin 33,7%',
                'jumlah_transaksi' => 39,
            ],
            'wisata' => [
                'pemasukan' => 10600000,
                'growth' => '+18,6%',
                'beban' => 2750000,
                'rasio_beban' => '25,9% dari omzet',
                'efisiensi_pagu' => 'Hemat 5,2% dr pagu',
                'laba_bersih' => 7850000,
                'marjin' => 'Marjin 74,0%',
                'jumlah_transaksi' => 26,
            ],
            'alsintan' => [
                'pemasukan' => 2000000,
                'growth' => '+4,1%',
                'beban' => 1800000,
                'rasio_beban' => '90,0% dari omzet',
                'efisiensi_pagu' => 'Sesuai pagu subsidi',
                'laba_bersih' => 200000,
                'marjin' => 'Marjin 10,0%',
                'jumlah_transaksi' => 9,
            ],
        ];

        $selected = $unitBase[$selectedUnit] ?? $unitBase['all'];
        $pemasukan = (int) round($selected['pemasukan'] * $periodMultiplier);
        $beban = (int) round($selected['beban'] * $periodMultiplier);
        $labaBersih = (int) round($selected['laba_bersih'] * $periodMultiplier);
        $jumlahTransaksi = (int) round($selected['jumlah_transaksi'] * $periodMultiplier);

        // Skema pembagian laba bersih sesuai SK AD/ART No. 04 (40% PADes, 30% Modal, 20% Cadangan, 10% Sosial)
        $pades = (int) round($labaBersih * 0.40);
        $modal = (int) round($labaBersih * 0.30);
        $cadangan = (int) round($labaBersih * 0.20);
        $sosial = $labaBersih - ($pades + $modal + $cadangan);

        $unitCards = [
            [
                'key' => 'air',
                'badge' => 'Layanan Publik Utama',
                'badge_class' => 'bg-primary/10 text-primary',
                'icon' => 'water_drop',
                'icon_class' => 'text-primary',
                'nama' => 'PAM Tirta Sejahtera',
                'deskripsi' => 'Menyuplai 420 KK dengan tarif air desa terjangkau',
                'label_masuk' => 'Pemasukan:',
                'masuk' => (int) round(28200000 * $periodMultiplier),
                'label_beban' => 'Beban Operasional:',
                'beban' => (int) round(6570000 * $periodMultiplier),
                'surplus' => (int) round(21630000 * $periodMultiplier),
                'footer_icon' => 'check',
                'footer_info' => 'Tagihan Terbayar 98%',
                'footer_status' => 'Unggulan',
                'footer_status_class' => 'text-secondary',
            ],
            [
                'key' => 'sembako',
                'badge' => 'Kestabilan Pangan',
                'badge_class' => 'bg-secondary-container/40 text-on-secondary-container',
                'icon' => 'store',
                'icon_class' => 'text-secondary',
                'nama' => 'Toko Sembako Berkah',
                'deskripsi' => 'Stabilisasi harga beras, minyak, dan gula di tingkat RT',
                'label_masuk' => 'Pemasukan:',
                'masuk' => (int) round(7850000 * $periodMultiplier),
                'label_beban' => 'Beban Kulakan:',
                'beban' => (int) round(5200000 * $periodMultiplier),
                'surplus' => (int) round(2650000 * $periodMultiplier),
                'footer_icon' => 'inventory_2',
                'footer_info' => 'Margin 33,7%',
                'footer_status' => 'Stabil',
                'footer_status_class' => 'text-secondary',
            ],
            [
                'key' => 'wisata',
                'badge' => 'Pemberdayaan Pemuda',
                'badge_class' => 'bg-tertiary-fixed text-on-tertiary-fixed',
                'icon' => 'forest',
                'icon_class' => 'text-tertiary',
                'nama' => 'Wisata Sendang Geulis',
                'deskripsi' => 'Wahana air alam & kedai kopi dikelola Karang Taruna',
                'label_masuk' => 'Pemasukan Tiket:',
                'masuk' => (int) round(10600000 * $periodMultiplier),
                'label_beban' => 'Beban Perawatan:',
                'beban' => (int) round(2750000 * $periodMultiplier),
                'surplus' => (int) round(7850000 * $periodMultiplier),
                'footer_icon' => 'confirmation_number',
                'footer_info' => '1.412 Wisatawan',
                'footer_status' => 'Tumbuh Cepat',
                'footer_status_class' => 'text-primary',
            ],
            [
                'key' => 'alsintan',
                'badge' => 'Dukungan Petani',
                'badge_class' => 'bg-surface-container-high text-on-surface-variant',
                'icon' => 'agriculture',
                'icon_class' => 'text-on-surface-variant',
                'nama' => 'Sewa Alsintan & Traktor',
                'deskripsi' => 'Jasa traktor & mesin rontok padi subsidi gabungan kelompok tani',
                'label_masuk' => 'Pemasukan Sewa:',
                'masuk' => (int) round(2000000 * $periodMultiplier),
                'label_beban' => 'Beban BBM & Servis:',
                'beban' => (int) round(1800000 * $periodMultiplier),
                'surplus' => (int) round(200000 * $periodMultiplier),
                'footer_icon' => 'local_shipping',
                'footer_info' => '24 Hektar Sawah',
                'footer_status' => 'Fungsi Sosial',
                'footer_status_class' => 'text-on-surface-variant',
            ],
        ];

        return [
            'periodOptions' => $periodOptions,
            'unitOptions' => $unitOptions,
            'selectedPeriod' => $selectedPeriod,
            'selectedUnit' => $selectedUnit,
            'desaInfo' => 'Pemerintah Desa Sukamaju, Kec. Ciawi, Kab. Bogor',
            'entitasNama' => 'BUMDes Tirta Mandiri Sejahtera',
            'pengawasNama' => 'Kades Suryanto / BPD Sukamaju',
            'statusKunciBuku' => 'Buku Kas Terkunci per 31 Okt 2024, 17:00 WIB',
            'metrics' => [
                'pemasukan' => $pemasukan,
                'growth' => $selected['growth'],
                'beban' => $beban,
                'rasio_beban' => $selected['rasio_beban'],
                'efisiensi_pagu' => $selected['efisiensi_pagu'],
                'laba_bersih' => $labaBersih,
                'marjin' => $selected['marjin'],
                'jumlah_transaksi' => $jumlahTransaksi,
            ],
            'dividen' => [
                'pades' => $pades,
                'modal' => $modal,
                'cadangan' => $cadangan,
                'sosial' => $sosial,
            ],
            'unitCards' => $unitCards,
        ];
    }
}
