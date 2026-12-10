<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanans', function (Blueprint $table) {
            $table->id();

            // Informasi SPK
            $table->string('nomor_spk')->unique();
            $table->date('tanggal_spk');

            // Informasi pelanggan
            $table->string('pelanggan_instansi');
            $table->string('pic')->nullable();
            $table->string('lokasi_pengiriman')->nullable();

            // Informasi pesanan
            $table->date('tenggat');
            $table->enum('status', [
                'Menunggu Produksi',
                'Dalam Proses Jahit',
                'Selesai',
                'Dikirim'
            ])->default('Menunggu Produksi');

            $table->text('catatan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanans');
    }
};
