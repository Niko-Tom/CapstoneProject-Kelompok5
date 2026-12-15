<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_pengukurans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detail_pesanan_id')
                ->constrained('detail_pesanans')
                ->cascadeOnDelete();

            // Identitas pemakai
            $table->string('nama_pemakai', 150);
            $table->string('nip_id', 50)->nullable();
            $table->enum('jenis_kelamin', ['laki_laki', 'perempuan'])->default('laki_laki');

            // 5 parameter ukuran tubuh utama sesuai SRS Tabel 3.21 (satuan cm)
            $table->decimal('lingkar_bahu', 6, 2)->nullable();
            $table->decimal('lebar_dada', 6, 2)->nullable();
            $table->decimal('lingkar_pinggang', 6, 2)->nullable();
            $table->decimal('panjang_badan', 6, 2)->nullable();
            $table->decimal('panjang_lengan', 6, 2)->nullable();

            // Klasifikasi pola & status fitting
            $table->string('kategori_size', 40)->default('M');
            $table->boolean('is_custom')->default(false);
            $table->enum('status_fitting', ['lengkap', 'draf'])->default('lengkap');
            $table->text('catatan_khusus')->nullable();

            $table->timestamps();

            $table->index(['detail_pesanan_id', 'nama_pemakai']);
            $table->index(['jenis_kelamin', 'status_fitting', 'is_custom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_pengukurans');
    }
};
