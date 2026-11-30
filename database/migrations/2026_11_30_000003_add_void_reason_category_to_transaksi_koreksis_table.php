<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('transaksi_koreksis', 'reason_category')) {
            Schema::table('transaksi_koreksis', function (Blueprint $table) {
                $table->string('reason_category', 40)->nullable()->after('action_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transaksi_koreksis', 'reason_category')) {
            Schema::table('transaksi_koreksis', function (Blueprint $table) {
                $table->dropColumn('reason_category');
            });
        }
    }
};
