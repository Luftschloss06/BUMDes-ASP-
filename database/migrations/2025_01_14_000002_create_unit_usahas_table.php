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
        Schema::create('unit_usahas', function (Blueprint $table) {
            $table->id();
            $table->string('bumdes_kode', 30)->default('ID-5301')->index();
            $table->string('kode_unit', 30)->unique();
            $table->string('nama_unit', 150);
            $table->string('kategori', 60);
            $table->string('keterangan_singkat', 150)->nullable();
            $table->string('penanggung_jawab', 120);
            $table->string('jabatan_pj', 100)->default('Kepala Unit Usaha');
            $table->string('ikon', 50)->default('store');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->date('tanggal_dibuat');
            $table->timestamps();

            // Aturan UC06: Nama unit unik dalam satu tenant BUMDes
            $table->unique(['bumdes_kode', 'nama_unit']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unit_usahas');
    }
};
