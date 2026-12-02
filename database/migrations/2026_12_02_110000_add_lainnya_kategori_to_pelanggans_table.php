<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            $table->string('kategori', 50)->default('Dinas / Pemda')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            $table->enum('kategori', ['Dinas / Pemda', 'Swasta', 'Pendidikan'])->default('Dinas / Pemda')->change();
        });
    }
};
