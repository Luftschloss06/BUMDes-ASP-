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
        Schema::table('unit_usahas', function (Blueprint $table) {
            $table->text('deskripsi_operasional')->nullable()->after('keterangan_singkat');
            $table->boolean('use_subscription_template')->default(false)->after('status');
            $table->boolean('pasang_struktur_meteran')->default(false)->after('use_subscription_template');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('unit_usahas', function (Blueprint $table) {
            $table->dropColumn([
                'deskripsi_operasional',
                'use_subscription_template',
                'pasang_struktur_meteran',
            ]);
        });
    }
};
