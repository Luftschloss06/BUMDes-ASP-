<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan_layanans', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable()->after('posted_at');
            $table->string('payment_method', 20)->nullable()->after('paid_at');
            $table->string('payment_account', 30)->nullable()->after('payment_method');
            $table->string('payment_note', 255)->nullable()->after('payment_account');
            $table->decimal('paid_amount', 15, 2)->nullable()->after('payment_note');
            $table->index(['unit_usaha_id', 'periode', 'status'], 'tagihan_unit_periode_status_idx');
            $table->index('paid_at', 'tagihan_paid_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('tagihan_layanans', function (Blueprint $table) {
            $table->dropIndex('tagihan_unit_periode_status_idx');
            $table->dropIndex('tagihan_paid_at_idx');
            $table->dropColumn([
                'paid_at',
                'payment_method',
                'payment_account',
                'payment_note',
                'paid_amount',
            ]);
        });
    }
};
