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
            $table->string('nama_singkat')->nullable()->after('nama_unit');
            $table->string('warna_ikon', 50)->default('text-primary')->after('ikon');
            $table->boolean('status_aktif')->default(true)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('unit_usahas', function (Blueprint $table) {
            $table->dropColumn(['nama_singkat', 'warna_ikon', 'status_aktif']);
        });
    }
};
