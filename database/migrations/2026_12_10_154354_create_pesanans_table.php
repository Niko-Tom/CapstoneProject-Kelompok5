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
            $table->string('kode_pesanan', 30)->unique();
            $table->foreignId('pelanggan_id')
                ->constrained('pelanggans')
                ->restrictOnDelete();
            $table->date('tanggal_pesanan');
            $table->date('deadline_produksi');
            $table->enum('metode_penyerahan', ['kirim_instansi', 'ambil_workshop'])
                ->default('kirim_instansi');
            $table->text('alamat_pengiriman')->nullable();
            $table->enum('status_pesanan', [
                'pending',
                'dalam_proses',
                'selesai',
                'dikirim',
                'dibatalkan',
            ])->default('pending');
            $table->enum('tahap_produksi', [
                'menunggu_ukur',
                'potong_kain',
                'jahit_perakitan',
                'finishing_qc',
                'siap_kirim',
                'terkirim',
            ])->default('menunggu_ukur');
            $table->unsignedTinyInteger('progres_persen')->default(0);
            $table->text('catatan')->nullable();
            $table->text('catatan_revisi')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['status_pesanan', 'deadline_produksi']);
            $table->index(['pelanggan_id', 'tanggal_pesanan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanans');
    }
};
