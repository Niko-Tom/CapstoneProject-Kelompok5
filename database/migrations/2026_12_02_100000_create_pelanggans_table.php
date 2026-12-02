<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_instansi', 30)->unique();
            $table->string('nama_instansi', 150)->unique();
            $table->enum('kategori', ['Dinas / Pemda', 'Swasta', 'Pendidikan'])->default('Dinas / Pemda');
            $table->string('npwp', 50)->nullable();
            $table->string('wilayah', 100)->nullable();
            $table->text('alamat');
            $table->string('nama_kontak_person', 100);
            $table->string('jabatan_pic', 100)->nullable();
            $table->string('no_hp_wa', 20);
            $table->string('email', 100)->nullable();
            $table->unsignedInteger('estimasi_anggota')->default(0);
            $table->enum('status_aktif', ['aktif', 'non-aktif'])->default('aktif');
            $table->text('catatan_khusus')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggans');
    }
};
