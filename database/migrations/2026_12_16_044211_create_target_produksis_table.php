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

            $table->foreignId('karyawan_id')
                ->constrained('karyawans')
                ->restrictOnDelete();

            $table->date('tanggal_produksi');
            $table->unsignedInteger('target_pcs');

            $table->enum('status_target', [
                'berjalan',
                'selesai',
                'dibatalkan',
            ])->default('berjalan');

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(['karyawan_id', 'tanggal_produksi']);
            $table->index(['tanggal_produksi', 'status_target']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_produksis');
    }
};
