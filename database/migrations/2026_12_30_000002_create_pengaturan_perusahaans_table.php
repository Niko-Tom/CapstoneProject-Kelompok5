<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_perusahaans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_perusahaan', 120);
            $table->string('tagline', 120);
            $table->string('nama_pemilik', 100);
            $table->text('deskripsi_singkat');
            $table->string('judul_alamat', 120);
            $table->string('alamat_singkat', 180);
            $table->text('alamat_lengkap');
            $table->string('jam_senin_jumat', 60);
            $table->string('jam_sabtu', 60);
            $table->string('jam_ringkas', 100);
            $table->string('no_whatsapp', 20);
            $table->string('whatsapp_tampil', 30);
            $table->string('email_resmi', 120);
            $table->string('maps_lat', 30)->default('-7.7524');
            $table->string('maps_lng', 30)->default('110.2058');
            $table->string('maps_url', 500);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_perusahaans');
    }
};
