<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('katalog_produks', function (Blueprint $table) {
            $table->foreignId('kategori_produk_id')
                ->nullable()
                ->after('jenis_item')
                ->constrained('kategori_produks')
                ->restrictOnDelete();
        });

        // Petakan data katalog yang sudah ada agar otomatis terhubung ke kategori_produks
        $existingRows = DB::table('katalog_produks')
            ->select('id', 'kategori', 'jenis_item')
            ->get();

        $counter = (int) DB::table('kategori_produks')->count();

        foreach ($existingRows as $row) {
            $nama = trim((string) $row->kategori);
            if ($nama === '') {
                continue;
            }

            $kat = DB::table('kategori_produks')
                ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower($nama, 'UTF-8')])
                ->first();

            if (! $kat) {
                $counter++;
                $baseSlug = Str::slug($nama) ?: 'kategori-' . $counter;
                $slug = $baseSlug;
                $suffix = 2;
                while (DB::table('kategori_produks')->where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $suffix;
                    $suffix++;
                }

                $katId = DB::table('kategori_produks')->insertGetId([
                    'kode_kategori' => 'KAT-' . str_pad((string) $counter, 3, '0', STR_PAD_LEFT),
                    'nama_kategori' => $nama,
                    'slug' => $slug,
                    'jenis_item' => $row->jenis_item === 'material_kain' ? 'material_kain' : 'produk',
                    'deskripsi' => null,
                    'urutan_tampil' => $counter,
                    'status_aktif' => 'aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $katId = $kat->id;
            }

            DB::table('katalog_produks')
                ->where('id', $row->id)
                ->update(['kategori_produk_id' => $katId]);
        }
    }

    public function down(): void
    {
        Schema::table('katalog_produks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_produk_id');
        });
    }
};
