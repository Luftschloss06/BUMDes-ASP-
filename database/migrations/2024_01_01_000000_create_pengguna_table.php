<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('nik', 16)->nullable()->unique();
            $t->string('username')->unique();
            $t->string('password')->nullable();
            $t->enum('peran', ['pengelola', 'direktur', 'pemdes']);
            $t->string('label_peran');          // teks chip, mis. "Pengelola - Air Bersih PAM"
            $t->string('jabatan');              // keterangan kewenangan di bawah chip
            $t->string('ikon')->default('manage_accounts');
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->date('tanggal_dibuat');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};
