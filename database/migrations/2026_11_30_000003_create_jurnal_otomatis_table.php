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
        if (!Schema::hasTable('jurnal_otomatis')) {
            Schema::create('jurnal_otomatis', function (Blueprint $table) {
                $table->id();
                $table->string('bumdes_code', 30)->default('TMS-5301-PROV')->index();
                $table->string('journal_number', 35); // Contoh: JRN-20241024-0089
                $table->date('journal_date')->index();
                $table->time('journal_time');
                $table->string('period_code', 15)->default('2024-10')->index(); // 2024-10, 2024-09, 2024-08
                $table->string('source_transaction_number', 40)->index(); // Contoh: TRX-TRT-20241024-001
                $table->string('unit_usaha', 100)->index();
                $table->string('description');
                $table->string('sub_description')->nullable();
                $table->enum('entry_type', ['AUTO', 'REVERSING'])->default('AUTO')->index();
                $table->string('reversed_journal_number', 35)->nullable();
                $table->unsignedBigInteger('total_debit')->default(0);
                $table->unsignedBigInteger('total_credit')->default(0);
                $table->enum('status', ['BALANCED', 'REVERSED'])->default('BALANCED')->index();
                $table->string('posting_engine', 60)->default('Auto-Post v2.1 (Instant)');
                $table->string('audit_hash', 64);
                $table->text('audit_note')->nullable();
                $table->unsignedInteger('sort_order')->default(1000);
                $table->timestamps();

                $table->unique(['bumdes_code', 'journal_number']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Prinsip Immutability SAK-ETAP: tabel jurnal audit tidak dihapus
    }
};
