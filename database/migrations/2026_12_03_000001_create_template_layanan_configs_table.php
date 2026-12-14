<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_layanan_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_usaha_id')->unique()->constrained('unit_usahas')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('template_key', 50)->default('pam');
            $table->boolean('is_active')->default(false);
            $table->string('siklus_catat', 120)->nullable();
            $table->string('jatuh_tempo', 120)->nullable();
            $table->decimal('denda_keterlambatan', 15, 2)->default(0);
            $table->string('invoice_format', 120)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_layanan_configs');
    }
};
