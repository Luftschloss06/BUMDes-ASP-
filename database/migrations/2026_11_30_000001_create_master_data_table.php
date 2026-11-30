<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_data', function (Blueprint $table) {
            $table->id();
            $table->string('bumdes_code', 30)->default('ID-5301')->index();
            $table->foreignId('unit_usaha_id')
                ->constrained('unit_usahas')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Kategori: pelanggan | produk | layanan
            $table->enum('category', ['pelanggan', 'produk', 'layanan'])->index();
            $table->string('code', 50);
            $table->string('name');
            $table->text('description')->nullable();

            // Field Spesifik: Pelanggan
            $table->string('phone', 30)->nullable();
            $table->string('tarif_group', 120)->nullable();
            $table->string('meter_number', 60)->nullable();
            $table->string('address')->nullable();

            // Field Spesifik: Produk Barang
            $table->decimal('price', 15, 2)->nullable();
            $table->string('unit', 30)->nullable();
            $table->unsignedInteger('min_stock')->nullable();

            // Field Spesifik: Layanan / Jasa
            $table->decimal('service_fee', 15, 2)->nullable();
            $table->decimal('admin_fee', 15, 2)->nullable()->default(0);
            $table->string('billing_cycle', 60)->nullable();

            // Status & Metadata
            $table->enum('status', ['active', 'archived'])->default('active')->index();
            $table->boolean('is_draft')->default(false);
            $table->json('extra_metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes(); // Kebijakan UC-07: Data nonaktif/dihapus tidak hilang permanen

            // Isolasi keunikan kode per unit usaha
            $table->unique(['unit_usaha_id', 'code'], 'unique_code_per_unit_usaha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_data');
    }
};
