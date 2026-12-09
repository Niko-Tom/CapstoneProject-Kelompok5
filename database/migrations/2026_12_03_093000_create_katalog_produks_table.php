<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('katalog_produks', function (Blueprint $table) {
            $table->id();
            $table->string('kode_produk', 30)->unique();
            $table->string('slug', 150)->unique();
            $table->enum('jenis_item', ['produk', 'material_kain'])->default('produk');
            $table->string('nama_produk', 120);
            $table->string('kategori', 60);
            $table->string('label_seri', 80)->nullable();
            $table->string('badge_unggulan', 80)->nullable();
            $table->text('deskripsi_spesifikasi');
            $table->text('rekomendasi_bahan')->nullable();
            $table->text('karakteristik_fisik')->nullable();
            $table->text('cocok_untuk')->nullable();
            $table->text('opsi_kustomisasi')->nullable();
            $table->decimal('harga_mulai_dari', 12, 2)->default(0);
            $table->unsignedInteger('min_order_pcs')->default(12);
            $table->string('foto_produk', 255)->nullable();
            $table->unsignedSmallInteger('urutan_tampil')->default(0);
            $table->boolean('tampil_publik')->default(true);
            $table->enum('status_aktif', ['aktif', 'non-aktif'])->default('aktif');
            $table->timestamps();

            $table->index(['jenis_item', 'kategori']);
            $table->index(['status_aktif', 'tampil_publik', 'urutan_tampil']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('katalog_produks');
    }
};
