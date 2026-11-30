<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_koreksis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksi_koreksis', 'void_reference')) {
                $table->string('void_reference', 40)->nullable()->after('audit_code');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('transaksi_koreksis', 'void_reference')) {
            Schema::table('transaksi_koreksis', function (Blueprint $table) {
                $table->dropColumn('void_reference');
            });
        }
    }
};
