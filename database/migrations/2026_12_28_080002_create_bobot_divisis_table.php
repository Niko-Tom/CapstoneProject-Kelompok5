<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel konfigurasi bobot persentase pembagian tarif borongan per divisi kerja.
     * Memungkinkan Admin/Pemilik menyesuaikan proporsi upah tiap divisi secara dinamis
     * tanpa mengubah kode program (total seluruh divisi wajib 100%).
     */
    public function up(): void
    {
        Schema::create('bobot_divisis', function (Blueprint $table) {
            $table->id();
            $table->string('bagian', 50)->unique();
            $table->decimal('persentase', 5, 2);
            $table->string('keterangan', 180)->nullable();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bobot_divisis');
    }
};
