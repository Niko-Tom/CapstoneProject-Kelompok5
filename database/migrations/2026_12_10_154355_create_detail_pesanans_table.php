<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pesanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')
                ->constrained('pesanans')
                ->cascadeOnDelete();
            $table->foreignId('katalog_produk_id')
                ->constrained('katalog_produks')
                ->restrictOnDelete();
            $table->string('nama_item', 150);
            $table->string('bahan_kain', 120)->nullable();
            $table->string('kategori_jahit', 80)->nullable();
            $table->enum('metode_ukur', ['size_matrix', 'ukur_individu'])
                ->default('size_matrix');
            $table->unsignedInteger('qty_s')->default(0);
            $table->unsignedInteger('qty_m')->default(0);
            $table->unsignedInteger('qty_l')->default(0);
            $table->unsignedInteger('qty_xl')->default(0);
            $table->unsignedInteger('qty_xxl')->default(0);
            $table->unsignedInteger('qty_custom')->default(0);
            $table->unsignedInteger('jumlah_pesanan');
            $table->decimal('tarif_borongan_pokok', 12, 2)->default(0);
            $table->decimal('tarif_bonus_lembur', 12, 2)->default(0);
            $table->text('catatan_item')->nullable();
            $table->timestamps();

            $table->index(['pesanan_id', 'katalog_produk_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanans');
    }
};
