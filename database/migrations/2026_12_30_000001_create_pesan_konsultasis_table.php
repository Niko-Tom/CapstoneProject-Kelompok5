<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_konsultasis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_konsultasi', 30)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('nama_instansi', 150);
            $table->string('no_whatsapp', 20);
            $table->string('email', 120);
            $table->string('kategori_produk', 100);
            $table->unsignedInteger('estimasi_jumlah');
            $table->text('pesan_spesifikasi');
            $table->enum('status', ['baru', 'dibalas', 'selesai'])->default('baru');
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_konsultasis');
    }
};
