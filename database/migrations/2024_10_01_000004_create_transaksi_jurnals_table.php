<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transaksi_jurnals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_keuangan_id')->constrained('transaksi_keuangans')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->enum('posisi', ['debit', 'kredit']);
            $table->string('kode_akun', 20);
            $table->string('nama_akun');
            $table->string('sub_keterangan')->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('kredit', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_jurnals');
    }
};
