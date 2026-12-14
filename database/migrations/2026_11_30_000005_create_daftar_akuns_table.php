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
        if (!Schema::hasTable('daftar_akuns')) {
            Schema::create('daftar_akuns', function (Blueprint $table) {
                $table->id();
                $table->string('bumdes_code', 30)->default('TMS-5301-PROV')->index();
                $table->enum('category', ['1', '2', '3', '4', '5'])->index(); // 1:Aset, 2:Kewajiban, 3:Ekuitas, 4:Pendapatan, 5:Beban
                $table->string('code', 15); // Contoh: 1-101
                $table->string('name');
                $table->string('sub_category', 80); // Contoh: Aset Lancar, Pendapatan Usaha
                $table->enum('normal_balance', ['DEBIT', 'KREDIT'])->default('DEBIT');
                $table->unsignedInteger('journal_usage_count')->default(0);
                $table->enum('status', ['AKTIF', 'NONAKTIF'])->default('AKTIF')->index();
                $table->boolean('is_system_locked')->default(false);
                $table->boolean('is_kemendesa_compliant')->default(true);
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(100);
                $table->timestamps();

                $table->unique(['bumdes_code', 'code']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kebijakan Anti-Hard Delete: pertahankan tabel bagan akun demi jejak audit
    }
};
