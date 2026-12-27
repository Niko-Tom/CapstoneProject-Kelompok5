<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggajians', function (Blueprint $table) {
            $table->id();
            $table->string('kode_slip', 30)->unique();
            $table->foreignId('karyawan_id')
                ->constrained('karyawans')
                ->restrictOnDelete();
            $table->foreignId('target_produksi_id')
                ->nullable()
                ->constrained('target_produksis')
                ->restrictOnDelete();
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->date('tanggal_penggajian');
            $table->unsignedInteger('jumlah_pcs_target_selesai')->default(0);
            $table->decimal('tarif_borongan', 12, 2)->default(0);
            $table->decimal('gaji_pokok', 12, 2)->default(0);
            $table->unsignedInteger('jumlah_pcs_lembur')->default(0);
            $table->decimal('tarif_bonus_lembur', 12, 2)->default(0);
            $table->decimal('bonus_lembur', 12, 2)->default(0);
            $table->decimal('potongan', 12, 2)->default(0);
            $table->decimal('total_penghasilan', 12, 2)->default(0);
            $table->enum('status_pembayaran', ['pending', 'dibayar'])->default('pending');
            $table->string('metode_pembayaran', 50)->nullable();
            $table->timestamp('tanggal_dibayar')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['karyawan_id', 'tanggal_penggajian']);
            $table->index(['periode_mulai', 'periode_selesai']);
            $table->index('status_pembayaran');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggajians');
    }
};
