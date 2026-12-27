<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_produks', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kategori', 20)->unique();
            $table->string('nama_kategori', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->enum('jenis_item', ['produk', 'material_kain'])->default('produk');
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('urutan_tampil')->default(0);
            $table->enum('status_aktif', ['aktif', 'non-aktif'])->default('aktif');
            $table->timestamps();

            $table->index(['jenis_item', 'status_aktif']);
            $table->index('urutan_tampil');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_produks');
    }
};
