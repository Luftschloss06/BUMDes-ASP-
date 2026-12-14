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
        if (!Schema::hasTable('transaksi_keuangans')) {
            Schema::create('transaksi_keuangans', function (Blueprint $table) {
                $table->id();
                $table->string('reference_code', 40)->unique();
                $table->enum('tx_type', ['income', 'expense'])->default('income');
                $table->string('unit_usaha');
                $table->date('tx_date');
                $table->string('coa_code', 20);
                $table->string('coa_name');
                $table->decimal('amount', 15, 2);
                $table->text('notes');
                $table->string('customer_name')->nullable();
                $table->string('product_service')->nullable();
                $table->string('attachment_path')->nullable();
                $table->string('attachment_original_name')->nullable();
                $table->enum('status', ['draft', 'posted', 'corrected', 'voided'])->default('posted');
                $table->string('void_reference', 40)->nullable();
                $table->text('void_reason')->nullable();
                $table->string('recorded_by')->default('Bpk. Hartono');
                $table->ipAddress('client_ip')->nullable();
                $table->timestamps();

                $table->index(['tx_date', 'tx_type']);
                $table->index('unit_usaha');
            });
        } else {
            Schema::table('transaksi_keuangans', function (Blueprint $table) {
                if (!Schema::hasColumn('transaksi_keuangans', 'void_reference')) {
                    $table->string('void_reference', 40)->nullable()->after('status');
                }
                if (!Schema::hasColumn('transaksi_keuangans', 'void_reason')) {
                    $table->text('void_reason')->nullable()->after('void_reference');
                }
            });
        }

        if (!Schema::hasTable('jurnal_umums')) {
            Schema::create('jurnal_umums', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaksi_keuangan_id')
                    ->constrained('transaksi_keuangans')
                    ->cascadeOnDelete();
                $table->string('jenis_jurnal', 30)->default('normal'); // normal, adjustment, reversal
                $table->date('tanggal_jurnal');
                $table->string('kode_akun', 20);
                $table->string('nama_akun');
                $table->string('keterangan_akun')->nullable();
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('kredit', 15, 2)->default(0);
                $table->timestamps();
            });
        } else {
            Schema::table('jurnal_umums', function (Blueprint $table) {
                if (!Schema::hasColumn('jurnal_umums', 'jenis_jurnal')) {
                    $table->string('jenis_jurnal', 30)->default('normal')->after('transaksi_keuangan_id');
                }
            });
        }

        if (!Schema::hasTable('transaksi_koreksis')) {
            Schema::create('transaksi_koreksis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaksi_keuangan_id')
                    ->constrained('transaksi_keuangans')
                    ->cascadeOnDelete();
                $table->string('audit_code', 40)->unique();
                $table->string('void_reference', 40)->nullable();
                $table->string('reason_category', 40)->nullable();
                $table->enum('action_type', ['correction', 'void'])->default('correction');
                $table->json('before_snapshot');
                $table->json('after_snapshot');
                $table->decimal('delta_amount', 15, 2)->default(0);
                $table->text('correction_reason');
                $table->string('evidence_path')->nullable();
                $table->string('evidence_original_name')->nullable();
                $table->string('corrected_by')->default('Bpk. Hartono');
                $table->ipAddress('client_ip')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi_koreksis');
    }
};
