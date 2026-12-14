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
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('bumdes_code', 30)->default('TMS-5301-PROV')->index();
                $table->string('log_code', 35); // Contoh: LOG-2024-1024-0892
                $table->date('logged_date')->index();
                $table->time('logged_time');
                $table->string('actor_key', 30)->index(); // hartono, siti, bambang, system
                $table->string('actor_name', 100);
                $table->string('actor_role', 60);
                $table->string('actor_initials', 5)->default('SY');
                $table->string('actor_ip', 45)->default('127.0.0.1');
                $table->enum('action_category', ['create', 'update', 'void', 'coa', 'config', 'depreciation'])->index();
                $table->string('action_label', 60);
                $table->string('object_ref', 50)->index(); // Contoh: #TRX-TRT-20241024-001
                $table->string('unit_key', 30)->index(); // pam, sembako, wisata, pengeringan, holding, all
                $table->string('unit_name', 100);
                $table->text('summary_html');
                $table->string('summary_plain');
                $table->text('reason_note')->nullable();
                $table->json('previous_state')->nullable();
                $table->json('new_state')->nullable();
                $table->unsignedTinyInteger('changed_properties_count')->default(1);
                $table->string('previous_hash', 64);
                $table->string('sha256_hash', 64);
                $table->string('merkle_root', 40)->default('#MTR-2024-Q4-019');
                $table->unsignedInteger('sort_order')->default(1000);
                $table->timestamps();

                $table->unique(['bumdes_code', 'log_code']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Protokol Anti-Tamper: tabel audit_logs bersifat immutable dan tidak dihapus otomatis
    }
};
