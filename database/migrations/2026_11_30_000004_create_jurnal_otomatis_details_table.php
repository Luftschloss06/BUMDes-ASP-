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
        if (!Schema::hasTable('jurnal_otomatis_details')) {
            Schema::create('jurnal_otomatis_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jurnal_otomatis_id')
                    ->constrained('jurnal_otomatis')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('line_order')->default(1);
                $table->string('account_code', 15)->index(); // Contoh: 1-101, 4-101
                $table->string('account_name');
                $table->string('account_sub_info')->nullable();
                $table->string('classification', 80); // Aset Lancar, Pendapatan Operasional, dll.
                $table->unsignedBigInteger('debit')->default(0);
                $table->unsignedBigInteger('credit')->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jurnal_otomatis_details');
    }
};
