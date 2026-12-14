<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Layar 01: Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

    // Pemulihan kata sandi mandiri: verifikasi username + email, lalu sandi baru.
    Route::get('/lupa-sandi', [ForgotPasswordController::class, 'showRequest'])->name('password.request');
    Route::post('/lupa-sandi', [ForgotPasswordController::class, 'verify'])->middleware('throttle:reset-password')->name('password.verify');
    Route::get('/reset-sandi', [ForgotPasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-sandi', [ForgotPasswordController::class, 'update'])->middleware('throttle:reset-password')->name('password.update');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::redirect('/', '/login');

// Alur: Login -> beranda sesuai role (layar 03 / 18 / 19 / 20)
Route::middleware('auth')->group(function () {
    Route::get('/akun', function() { return redirect()->route('akun-peran.index'); })->middleware('role:admin')->name('akun.index');
    Route::get('/dashboard/pengelola', [App\Http\Controllers\DashboardPengelolaController::class, 'index'])->middleware('role:pengelola')->name('dashboard.pengelola');
    Route::get('/dashboard/direktur', [App\Http\Controllers\DashboardDirekturController::class, 'index'])->middleware('role:direktur')->name('dashboard.direktur');
    Route::get('/dashboard-direktur-bumdes', [App\Http\Controllers\DashboardDirekturController::class, 'index'])->middleware('role:direktur')->name('dashboard-direktur-bumdes');
    Route::get('/dashboard/pemdes', [App\Http\Controllers\DashboardPemdesController::class, 'index'])->middleware('role:pemdes')->name('dashboard.pemdes');
    Route::get('/dashboard-pemerintah-desa', [App\Http\Controllers\DashboardPemdesController::class, 'index'])->middleware('role:pemdes')->name('dashboard-pemerintah-desa');
    Route::get('/dashboard-pemerintah-desa/unduh-musdes/{format}', [App\Http\Controllers\DashboardPemdesController::class, 'unduhBerkasMusdes'])->whereIn('format', ['pdf', 'xlsx'])->middleware('role:pemdes')->name('pemdes.unduh-musdes');
    Route::get('/notifikasi', [App\Http\Controllers\NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca', [App\Http\Controllers\NotifikasiController::class, 'baca'])->name('notifikasi.baca');

    // Alias route pendek untuk navigasi lintas modul
    Route::get('/dashboard-pengelola', [App\Http\Controllers\DashboardPengelolaController::class, 'index'])->middleware('role:pengelola')->name('dashboard-pengelola');

    // Registrasi BUMDes — hanya admin
    Route::get('/bumdes/registrasi', [App\Http\Controllers\BumdesController::class, 'create'])->middleware('role:admin')->name('bumdes.create');
    Route::get('/bumdes/registrasi/cek-username', [App\Http\Controllers\BumdesController::class, 'checkUsername'])->middleware('role:admin')->name('bumdes.check-username');
    Route::post('/bumdes/registrasi', [App\Http\Controllers\BumdesController::class, 'store'])->middleware('role:admin')->name('bumdes.store');

    // Manajemen Akun dan Peran — admin penuh; pengelola hanya untuk Direktur/Pemdes di BUMDes-nya
    Route::prefix('administrasi')->middleware('role:admin,pengelola')->group(function () {
        Route::get('/akun-peran', [App\Http\Controllers\AkunPeranController::class, 'index'])->name('akun-peran.index');
        Route::post('/akun-peran', [App\Http\Controllers\AkunPeranController::class, 'store'])->name('akun-peran.store');
        Route::put('/akun-peran/{pengguna}', [App\Http\Controllers\AkunPeranController::class, 'update'])->name('akun-peran.update');
        Route::patch('/akun-peran/{pengguna}/toggle-status', [App\Http\Controllers\AkunPeranController::class, 'toggleStatus'])->name('akun-peran.toggle-status');
        Route::get('/akun-peran/ekspor', [App\Http\Controllers\AkunPeranController::class, 'ekspor'])->name('akun-peran.ekspor');
    });

    // Unit Usaha BUMDes — pengelola & admin
    Route::prefix('unit-usaha')->name('unit-usaha.')->middleware('role:pengelola,admin')->group(function () {
        Route::get('/', [App\Http\Controllers\UnitUsahaController::class, 'index'])->name('index');
        Route::get('/tambah', [App\Http\Controllers\UnitUsahaController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\UnitUsahaController::class, 'store'])->name('store');
        Route::put('/{unitUsaha}', [App\Http\Controllers\UnitUsahaController::class, 'update'])->name('update');
        Route::patch('/{unitUsaha}/toggle-status', [App\Http\Controllers\UnitUsahaController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Data Master Unit Usaha — pengelola & admin
    Route::prefix('data-master')->name('data-master.')->middleware('role:pengelola,admin')->group(function () {
        Route::get('/', [App\Http\Controllers\DataMasterController::class, 'index'])->name('index');
        Route::post('/pelanggan', [App\Http\Controllers\DataMasterController::class, 'storePelanggan'])->name('pelanggan.store');
        Route::put('/pelanggan/{id}', [App\Http\Controllers\DataMasterController::class, 'updatePelanggan'])->name('pelanggan.update');
        Route::patch('/pelanggan/{id}/toggle-status', [App\Http\Controllers\DataMasterController::class, 'togglePelangganStatus'])->name('pelanggan.toggle-status');
        Route::post('/produk', [App\Http\Controllers\DataMasterController::class, 'storeProduk'])->name('produk.store');
        Route::put('/produk/{id}', [App\Http\Controllers\DataMasterController::class, 'updateProduk'])->name('produk.update');
        Route::post('/layanan', [App\Http\Controllers\DataMasterController::class, 'storeLayanan'])->name('layanan.store');
        Route::put('/layanan/{id}', [App\Http\Controllers\DataMasterController::class, 'updateLayanan'])->name('layanan.update');
        Route::get('/export/{format}', [App\Http\Controllers\DataMasterController::class, 'export'])->name('export');
        Route::get('/tambah', [App\Http\Controllers\MasterDataFormController::class, 'create'])->name('create');
        Route::post('/tambah', [App\Http\Controllers\MasterDataFormController::class, 'store'])->name('store');
        Route::get('/tambah/generate-code', [App\Http\Controllers\MasterDataFormController::class, 'generateCode'])->name('generate-code');
        Route::get('/tambah/template-import', [App\Http\Controllers\MasterDataFormController::class, 'downloadTemplate'])->name('template-import');
    });

    // Pengaturan Template Layanan — khusus alur pengelola
    Route::prefix('template-layanan')->middleware('role:pengelola')->group(function () {
        Route::get('/', [App\Http\Controllers\TemplateLayananController::class, 'index'])->name('template-layanan');
        Route::post('/simpan', [App\Http\Controllers\TemplateLayananController::class, 'simpan'])->name('template-layanan.simpan');
        Route::post('/golongan', [App\Http\Controllers\TemplateLayananController::class, 'tambahGolongan'])->name('template-layanan.golongan.store');
        Route::get('/unduh-sop', [App\Http\Controllers\TemplateLayananController::class, 'unduhSop'])->name('template-layanan.unduh-sop');
    });

    // Data Pelanggan Layanan — khusus alur operasional pengelola
    Route::prefix('pelanggan-layanan')->name('pelanggan-layanan.')->middleware('role:pengelola')->group(function () {
        Route::get('/', [App\Http\Controllers\DataPelangganLayananController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\DataPelangganLayananController::class, 'store'])->name('store');
        Route::get('/template-impor', [App\Http\Controllers\DataPelangganLayananController::class, 'unduhTemplateImpor'])->name('template-impor');
    });

    // Input Pemakaian & Penerbitan Tagihan — khusus pengelola
    Route::prefix('catat-meter-tagihan')->middleware('role:pengelola')->group(function () {
        Route::get('/', [App\Http\Controllers\InputPemakaianTagihanController::class, 'index'])->name('catat-meter-tagihan');
        Route::post('/terbitkan', [App\Http\Controllers\InputPemakaianTagihanController::class, 'terbitkan'])->name('catat-meter-tagihan.terbitkan');
        Route::post('/draf', [App\Http\Controllers\InputPemakaianTagihanController::class, 'simpanDraf'])->name('catat-meter-tagihan.draf');
    });

    // Daftar Tagihan Pelanggan — khusus pengelola
    Route::prefix('daftar-tagihan')->middleware('role:pengelola')->group(function () {
        Route::get('/', [App\Http\Controllers\DaftarTagihanController::class, 'index'])->name('daftar-tagihan');
        Route::post('/bayar', [App\Http\Controllers\DaftarTagihanController::class, 'prosesPembayaran'])->name('daftar-tagihan.bayar');
    });

    // Pencatatan Pembayaran Tagihan — kasir loket khusus pengelola
    Route::prefix('catat-pembayaran-tagihan')->middleware('role:pengelola')->group(function () {
        Route::get('/', [App\Http\Controllers\PencatatanPembayaranTagihanController::class, 'index'])->name('catat-pembayaran-tagihan');
        Route::post('/simpan', [App\Http\Controllers\PencatatanPembayaranTagihanController::class, 'store'])->name('catat-pembayaran-tagihan.store');
    });

    // Daftar Tunggakan Layanan Air — khusus pengelola
    Route::prefix('daftar-tunggakan')->middleware('role:pengelola,direktur')->group(function () {
        Route::get('/', [App\Http\Controllers\DaftarTunggakanController::class, 'index'])->name('daftar-tunggakan');
        Route::get('/ekspor', [App\Http\Controllers\DaftarTunggakanController::class, 'export'])->name('daftar-tunggakan.export');
        Route::post('/kirim-wa', [App\Http\Controllers\DaftarTunggakanController::class, 'sendWhatsapp'])->middleware('role:pengelola')->name('daftar-tunggakan.send-wa');
        Route::post('/segel', [App\Http\Controllers\DaftarTunggakanController::class, 'issueSeal'])->middleware('role:pengelola')->name('daftar-tunggakan.seal');
    });

    // Transaksi Keuangan — pengelola & admin
    Route::prefix('transaksi-keuangan')->name('transaksi-keuangan.')->middleware('role:pengelola,admin,direktur,pemdes')->group(function () {
        Route::get('/', [App\Http\Controllers\TransaksiKeuanganController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\TransaksiKeuanganController::class, 'store'])->middleware('role:pengelola,admin')->name('store');
        Route::put('/{transaksi}', [App\Http\Controllers\TransaksiKeuanganController::class, 'update'])->middleware('role:pengelola,admin')->name('update');
        Route::post('/{transaksi}/void', [App\Http\Controllers\TransaksiKeuanganController::class, 'void'])->middleware('role:pengelola,admin')->name('void');
        Route::get('/export/xls', [App\Http\Controllers\TransaksiKeuanganController::class, 'exportXls'])->name('export.xls');
        Route::get('/export/pdf', [App\Http\Controllers\TransaksiKeuanganController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/tambah', [App\Http\Controllers\FormTransaksiController::class, 'create'])->middleware('role:pengelola,admin')->name('create');
        Route::post('/tambah', [App\Http\Controllers\FormTransaksiController::class, 'store'])->middleware('role:pengelola,admin')->name('form.store');
        Route::get('/{nomorTransaksi}', [App\Http\Controllers\TransaksiDetailController::class, 'show'])->name('show');
        Route::get('/{nomorTransaksi}/koreksi', [App\Http\Controllers\TransaksiKoreksiController::class, 'edit'])->middleware('role:pengelola,admin')->name('koreksi.edit');
        Route::put('/{nomorTransaksi}/koreksi', [App\Http\Controllers\TransaksiKoreksiController::class, 'update'])->middleware('role:pengelola,admin')->name('koreksi.update');
        Route::post('/{nomorTransaksi}/void-detail', [App\Http\Controllers\TransaksiPembatalanController::class, 'store'])->middleware('role:pengelola,admin')->name('detail.void');
        Route::get('/{nomorTransaksi}/kuitansi', [App\Http\Controllers\TransaksiDetailController::class, 'kuitansi'])->name('kuitansi');
        Route::get('/{nomorTransaksi}/lampiran/download', [App\Http\Controllers\TransaksiDetailController::class, 'downloadLampiran'])->name('lampiran.download');
    });

    // Daftar Akun Keuangan — pengelola & admin
    Route::prefix('daftar-akun')->name('daftar-akun.')->middleware('role:pengelola,admin')->group(function () {
        Route::get('/', [App\Http\Controllers\DaftarAkunController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\DaftarAkunController::class, 'store'])->name('store');
        Route::put('/{daftarAkun}', [App\Http\Controllers\DaftarAkunController::class, 'update'])->name('update');
        Route::patch('/{daftarAkun}/toggle-status', [App\Http\Controllers\DaftarAkunController::class, 'toggleStatus'])->name('toggle-status');
        Route::get('/export', [App\Http\Controllers\DaftarAkunController::class, 'export'])->name('export');
    });

    // Jurnal Otomatis — pengelola & admin
    Route::prefix('jurnal-otomatis')->name('jurnal-otomatis.')->middleware('role:pengelola,admin')->group(function () {
        Route::get('/', [App\Http\Controllers\JurnalOtomatisController::class, 'index'])->name('index');
        Route::get('/export-xlsx', [App\Http\Controllers\JurnalOtomatisController::class, 'exportXlsx'])->name('export-xlsx');
        Route::get('/print', [App\Http\Controllers\JurnalOtomatisController::class, 'printPdf'])->name('print');
    });

    // Audit Log & Jejak Aktivitas — akses baca untuk pengelola, admin, & direktur
    Route::prefix('audit-log')->name('audit-log.')->middleware('role:pengelola,admin,direktur')->group(function () {
        Route::get('/', [App\Http\Controllers\AuditLogController::class, 'index'])->name('index');
        Route::post('/verify-chain', [App\Http\Controllers\AuditLogController::class, 'verifyChain'])->name('verify-chain');
        Route::get('/export-csv', [App\Http\Controllers\AuditLogController::class, 'exportCsv'])->name('export-csv');
        Route::get('/print', [App\Http\Controllers\AuditLogController::class, 'printPdf'])->name('print');
        Route::get('/{auditLog}/proof', [App\Http\Controllers\AuditLogController::class, 'printProof'])->name('proof');
    });

    // Laporan Transaksi Rinci — khusus alur operasional pengelola
    Route::prefix('laporan-keuangan')->middleware('role:pengelola,direktur')->group(function () {
        Route::get('/transaksi-rinci', [App\Http\Controllers\LaporanTransaksiRinciController::class, 'index'])->name('laporan-transaksi-rinci');
        Route::get('/transaksi-rinci/ekspor', [App\Http\Controllers\LaporanTransaksiRinciController::class, 'eksporExcel'])->name('laporan-transaksi-rinci.ekspor');
    });

    // Laporan Laba Rugi — pengelola, direktur (read-only), & admin
    Route::prefix('laporan-keuangan')->middleware('role:pengelola,admin,direktur,pemdes')->group(function () {
        Route::get('/laba-rugi', [App\Http\Controllers\LaporanLabaRugiController::class, 'index'])->name('laporan-laba-rugi');
        Route::get('/laba-rugi/export-excel', [App\Http\Controllers\LaporanLabaRugiController::class, 'exportExcel'])->name('laporan-laba-rugi.export-excel');
    });

    // Ekspor Laporan Keuangan & Operasional — khusus alur pengelola
    Route::prefix('ekspor-laporan')->middleware('role:pengelola,direktur,pemdes')->group(function () {
        Route::get('/', [App\Http\Controllers\EksporLaporanController::class, 'index'])->name('ekspor-laporan');
        Route::get('/pratinjau', [App\Http\Controllers\EksporLaporanController::class, 'preview'])->name('ekspor-laporan.preview');
        Route::get('/unduh', [App\Http\Controllers\EksporLaporanController::class, 'download'])->name('ekspor-laporan.download');
    });

    // Profil BUMDes — pengelola & admin
    Route::prefix('profil-bumdes')->name('profil-bumdes.')->middleware('role:pengelola,admin')->group(function () {
        Route::get('/', [App\Http\Controllers\ProfilBumdesController::class, 'index'])->name('index');
        Route::put('/', [App\Http\Controllers\ProfilBumdesController::class, 'update'])->name('update');
        Route::get('/cetak-kop', [App\Http\Controllers\ProfilBumdesController::class, 'cetakKop'])->name('cetak-kop');
    });
});
