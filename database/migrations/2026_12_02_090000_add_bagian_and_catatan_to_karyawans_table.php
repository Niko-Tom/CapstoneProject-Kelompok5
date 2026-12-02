<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawans', function (Blueprint $table) {
            $table->string('bagian', 100)->default('Penjahit Standar')->after('no_hp');
            $table->text('catatan_khusus')->nullable()->after('tanggal_masuk');
        });
    }

    public function down(): void
    {
        Schema::table('karyawans', function (Blueprint $table) {
            $table->dropColumn(['bagian', 'catatan_khusus']);
        });
    }
};
