<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan_layanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_usaha_id')->constrained('unit_usahas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('master_pelanggan_id')->constrained('master_pelanggans')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('periode', 7);
            $table->string('nomor_invoice', 80)->unique();
            $table->decimal('meter_awal', 12, 2);
            $table->decimal('meter_akhir', 12, 2);
            $table->decimal('volume', 12, 2);
            $table->decimal('blok1_total', 15, 2)->default(0);
            $table->decimal('blok2_total', 15, 2)->default(0);
            $table->decimal('beban_tetap', 15, 2)->default(0);
            $table->decimal('denda', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->date('jatuh_tempo')->nullable();
            $table->enum('status', ['draft', 'posted', 'voided'])->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('transaksi_keuangan_id')->nullable()->constrained('transaksi_keuangans')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['master_pelanggan_id', 'periode'], 'tagihan_pelanggan_periode_unique');
            $table->index(['unit_usaha_id', 'periode', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_layanans');
    }
};
