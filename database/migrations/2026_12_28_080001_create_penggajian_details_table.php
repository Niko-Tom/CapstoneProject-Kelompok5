<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggajian_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penggajian_id')
                ->constrained('penggajians')
                ->cascadeOnDelete();
            $table->foreignId('target_produksi_id')
                ->unique()
                ->constrained('target_produksis')
                ->restrictOnDelete();
            $table->date('tanggal_produksi');
            $table->string('kode_pesanan', 30);
            $table->string('nama_item', 150);
            $table->unsignedInteger('target_pcs')->default(0);
            $table->unsignedInteger('jumlah_pcs_target_selesai')->default(0);
            $table->decimal('tarif_borongan', 12, 2)->default(0);
            $table->decimal('gaji_pokok', 12, 2)->default(0);
            $table->unsignedInteger('jumlah_pcs_lembur')->default(0);
            $table->decimal('tarif_bonus_lembur', 12, 2)->default(0);
            $table->decimal('bonus_lembur', 12, 2)->default(0);
            $table->decimal('subtotal_penghasilan', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['penggajian_id', 'tanggal_produksi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggajian_details');
    }
};
