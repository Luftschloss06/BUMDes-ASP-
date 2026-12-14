<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transaksi_keuangans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_transaksi', 50)->unique();
            $table->dateTime('tanggal_transaksi');
            $table->foreignId('unit_usaha_id')->constrained('unit_usahas')->cascadeOnUpdate();
            $table->foreignId('akun_keuangan_id')->constrained('akun_keuangans')->cascadeOnUpdate();
            $table->enum('jenis_arus', ['in', 'out']);
            $table->text('uraian');
            $table->decimal('nominal', 15, 2);
            $table->string('pencatat_nama');
            $table->string('pencatat_jabatan');
            $table->enum('status', ['success', 'voided'])->default('success');
            $table->text('alasan_pembatalan')->nullable();
            $table->string('dibatalkan_oleh')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index(['tanggal_transaksi', 'status']);
            $table->index(['unit_usaha_id', 'jenis_arus']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_keuangans');
    }
};
