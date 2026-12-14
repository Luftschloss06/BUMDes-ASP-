<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('akun_keuangans', function (Blueprint $table) {
            $table->string('nama_akun_jurnal')->nullable()->after('nama_akun');
            $table->string('kategori_akun')->default('Pendapatan Operasional Usaha')->after('nama_akun_jurnal');
        });

        Schema::table('transaksi_keuangans', function (Blueprint $table) {
            $table->string('nomor_jurnal', 50)->nullable()->unique()->after('nomor_transaksi');
            $table->string('nomor_kuitansi', 50)->nullable()->after('nomor_jurnal');
            $table->string('metode_pembayaran')->default('Tunai Loket Balai Desa')->after('jenis_arus');
            $table->string('pelanggan_nama')->nullable()->after('metode_pembayaran');
            $table->string('pelanggan_kode')->nullable()->after('pelanggan_nama');
            $table->string('lampiran_nama')->nullable()->after('nominal');
            $table->string('lampiran_keterangan')->nullable()->after('lampiran_nama');
            $table->string('lampiran_validasi')->nullable()->after('lampiran_keterangan');
            $table->string('lampiran_path')->nullable()->after('lampiran_validasi');
            $table->string('pencatat_kode')->default('USR-PGL-001')->after('pencatat_jabatan');
            $table->string('pencatat_lokasi')->default('Desa Sukamaju')->after('pencatat_kode');
            $table->string('badan_usaha')->default('BUMDes Tirta Mandiri')->after('pencatat_lokasi');
        });

        Schema::table('transaksi_audit_logs', function (Blueprint $table) {
            $table->string('judul')->nullable()->after('aksi');
            $table->string('ikon', 40)->default('done')->after('judul');
            $table->string('warna_badge', 40)->default('primary')->after('ikon');
            $table->string('aktor_kode')->nullable()->after('aktor_nama');
            $table->string('status_label')->nullable()->after('catatan');
            $table->dateTime('waktu_kejadian')->nullable()->after('status_label');
        });
    }

    public function down(): void
    {
        Schema::table('akun_keuangans', function (Blueprint $table) {
            $table->dropColumn(['nama_akun_jurnal', 'kategori_akun']);
        });

        Schema::table('transaksi_keuangans', function (Blueprint $table) {
            $table->dropColumn([
                'nomor_jurnal', 'nomor_kuitansi', 'metode_pembayaran', 'pelanggan_nama',
                'pelanggan_kode', 'lampiran_nama', 'lampiran_keterangan', 'lampiran_validasi',
                'lampiran_path', 'pencatat_kode', 'pencatat_lokasi', 'badan_usaha',
            ]);
        });

        Schema::table('transaksi_audit_logs', function (Blueprint $table) {
            $table->dropColumn(['judul', 'ikon', 'warna_badge', 'aktor_kode', 'status_label', 'waktu_kejadian']);
        });
    }
};
