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
        Schema::create('bumdes_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('kode_bumdes', 30)->default('ID-5301');
            $table->string('nama_bumdes', 150);
            $table->string('tagline', 200)->nullable();
            $table->string('direktur_utama', 150);
            $table->string('nama_desa', 100);
            $table->string('kecamatan', 100);
            $table->string('kabupaten', 100);
            $table->text('alamat');
            $table->string('kontak', 100)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('logo_path')->nullable();

            // Legalitas & Kepatuhan
            $table->string('nomor_perdes', 80)->default('SK Perdes No. 04/2021');
            $table->unsignedSmallInteger('tahun_berdiri')->default(2021);
            $table->unsignedSmallInteger('jumlah_unit_usaha')->default(4);
            $table->decimal('skor_kepatuhan', 5, 1)->default(98.4);
            $table->string('nomor_ahu', 100)->default('AHU-00129.AH.01.2021');
            $table->string('nib', 50)->default('9120003418291');
            $table->string('kbli', 120)->default('KBLI 36001 (Air Bersih)');
            $table->string('status_badan_hukum', 100)->default('Aktif Beroperasi Penuh');

            // Metadata Pengelola
            $table->string('nama_pengelola', 150)->default('Bambang Sudirman, S.Kom');
            $table->string('username_pengelola', 80)->default('@bambang.pengelola');
            $table->string('jabatan_pengelola', 80)->default('Administrator');
            $table->string('updated_by', 100)->default('Pengelola BUMDes');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bumdes_profiles');
    }
};
