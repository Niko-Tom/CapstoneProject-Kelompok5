<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawans', function (Blueprint $table) {
            $table->string('bagian', 100)->default('Penjahit')->change();
        });

        DB::table('karyawans')->whereIn('bagian', ['Penjahit Utama', 'Penjahit Standar'])->update(['bagian' => 'Penjahit']);
        DB::table('karyawans')->where('bagian', 'Pemotong Pola')->update(['bagian' => 'Cutting']);
        DB::table('karyawans')->where('bagian', 'Operator Bordir')->update(['bagian' => 'Bordir']);
    }

    public function down(): void
    {
        Schema::table('karyawans', function (Blueprint $table) {
            $table->string('bagian', 100)->default('Penjahit Standar')->change();
        });
    }
};
