<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('master_pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('bumdes_kode', 30)->default('ID-5301')->index();
            $table->string('unit_kode', 30)->default('pam')->index();
            $table->string('kode_pelanggan', 30)->unique();
            $table->string('no_meteran', 50);
            $table->string('nama_pelanggan', 120);
            $table->string('keterangan_identitas', 120)->nullable();
            $table->string('inisial', 5)->default('PL');
            $table->boolean('is_institusi_sosial')->default(false);
            $table->string('no_telepon', 30)->default('-');
            $table->string('alamat_domisili', 255);
            $table->string('golongan_kode', 20)->default('rt');
            $table->string('golongan_nama', 80);
            $table->string('tarif_label', 80);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        Schema::create('master_produks', function (Blueprint $table) {
            $table->id();
            $table->string('bumdes_kode', 30)->default('ID-5301')->index();
            $table->string('unit_kode', 30)->default('pam')->index();
            $table->string('kode_produk', 30)->unique();
            $table->string('nama_produk', 150);
            $table->string('spesifikasi', 150)->nullable();
            $table->string('kategori_komoditas', 100);
            $table->unsignedBigInteger('harga_satuan')->default(0);
            $table->unsignedInteger('stok_gudang')->default(0);
            $table->string('satuan', 30)->default('Unit');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        Schema::create('master_layanans', function (Blueprint $table) {
            $table->id();
            $table->string('bumdes_kode', 30)->default('ID-5301')->index();
            $table->string('unit_kode', 30)->default('pam')->index();
            $table->string('kode_layanan', 30)->unique();
            $table->string('nama_layanan', 150);
            $table->string('deskripsi_tarif', 200)->nullable();
            $table->string('skema_tarif', 100);
            $table->string('biaya_administrasi', 100);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_layanans');
        Schema::dropIfExists('master_produks');
        Schema::dropIfExists('master_pelanggans');
    }
};
