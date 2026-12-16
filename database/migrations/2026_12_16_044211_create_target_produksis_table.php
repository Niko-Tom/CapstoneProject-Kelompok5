<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_produksis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_produksi', 30)->unique();

            $table->foreignId('karyawan_id')
                ->constrained('karyawans')
                ->restrictOnDelete();

            $table->foreignId('detail_pesanan_id')
                ->constrained('detail_pesanans')
                ->restrictOnDelete();

            $table->date('tanggal_produksi');
            $table->unsignedInteger('target_pcs');
            $table->unsignedInteger('realisasi_target_pcs')->default(0);
            $table->unsignedInteger('pcs_tambahan_lembur')->default(0);

            $table->enum('status_target', [
                'berjalan',
                'kurang_dari_target',
                'tercapai',
                'melebihi_target',
                'dibatalkan',
            ])->default('berjalan');

            $table->text('catatan')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['karyawan_id', 'detail_pesanan_id', 'tanggal_produksi'],
                'target_karyawan_detail_tgl_unique'
            );
            $table->index(['tanggal_produksi', 'status_target']);
            $table->index('detail_pesanan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_produksis');
    }
};
