<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_pelanggans', function (Blueprint $table) {
            $table->foreignId('unit_usaha_id')->nullable()->after('id')->constrained('unit_usahas')->nullOnDelete();
            $table->string('nik', 20)->nullable()->after('keterangan_identitas');
            $table->string('rt_rw', 40)->nullable()->after('alamat_domisili');
            $table->string('dusun_key', 40)->nullable()->index()->after('rt_rw');
            $table->string('dusun_nama', 120)->nullable()->after('dusun_key');
            $table->decimal('meter_akhir', 12, 2)->default(0)->after('dusun_nama');
            $table->string('meter_status', 40)->default('Belum dicatat')->after('meter_akhir');
            $table->boolean('is_sealed')->default(false)->after('meter_status');
        });
    }

    public function down(): void
    {
        Schema::table('master_pelanggans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_usaha_id');
            $table->dropColumn([
                'nik',
                'rt_rw',
                'dusun_key',
                'dusun_nama',
                'meter_akhir',
                'meter_status',
                'is_sealed',
            ]);
        });
    }
};
