<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transaksi_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_keuangan_id')->constrained('transaksi_keuangans')->cascadeOnDelete();
            $table->string('aksi', 30); // CREATED, UPDATED, VOIDED
            $table->string('aktor_nama');
            $table->string('aktor_peran');
            $table->text('catatan')->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_audit_logs');
    }
};
