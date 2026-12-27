<?php

namespace Database\Seeders;

use App\Models\KategoriProduk;
use Illuminate\Database\Seeder;

class KategoriProdukSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'kode_kategori' => 'KAT-001',
                'nama_kategori' => 'Seragam Pabrik',
                'slug' => 'seragam-pabrik',
                'jenis_item' => 'produk',
                'deskripsi' => 'Seragam pabrik, operasional industri, dan lini manufaktur standar K3.',
                'urutan_tampil' => 1,
                'status_aktif' => 'aktif',
            ],
            [
                'kode_kategori' => 'KAT-002',
                'nama_kategori' => 'Kemeja Korporat',
                'slug' => 'kemeja-korporat',
                'jenis_item' => 'produk',
                'deskripsi' => 'Kemeja PDH/PDL instansi pemerintah, BUMN, perbankan, dan staf eksekutif.',
                'urutan_tampil' => 2,
                'status_aktif' => 'aktif',
            ],
            [
                'kode_kategori' => 'KAT-003',
                'nama_kategori' => 'Jaket & Windbreaker',
                'slug' => 'jaket-windbreaker',
                'jenis_item' => 'produk',
                'deskripsi' => 'Jaket lapangan, bomber, parka, dan outerwear pelindung cuaca.',
                'urutan_tampil' => 3,
                'status_aktif' => 'aktif',
            ],
            [
                'kode_kategori' => 'KAT-004',
                'nama_kategori' => 'Celana Kerja',
                'slug' => 'celana-kerja',
                'jenis_item' => 'produk',
                'deskripsi' => 'Celana kerja kargo, chino industri, dan celana operasional lapangan.',
                'urutan_tampil' => 4,
                'status_aktif' => 'aktif',
            ],
            [
                'kode_kategori' => 'KAT-005',
                'nama_kategori' => 'Wearpack Safety',
                'slug' => 'wearpack-safety',
                'jenis_item' => 'produk',
                'deskripsi' => 'Wearpack / coverall keselamatan kerja K3 dengan reflektor hi-vis.',
                'urutan_tampil' => 5,
                'status_aktif' => 'aktif',
            ],
            [
                'kode_kategori' => 'KAT-006',
                'nama_kategori' => 'Polo Shirt',
                'slug' => 'polo-shirt',
                'jenis_item' => 'produk',
                'deskripsi' => 'Kaos polo kerah bordir untuk event, komunitas, dan seragam smart-casual.',
                'urutan_tampil' => 6,
                'status_aktif' => 'aktif',
            ],
            [
                'kode_kategori' => 'KAT-007',
                'nama_kategori' => 'Material Kain',
                'slug' => 'material-kain',
                'jenis_item' => 'material_kain',
                'deskripsi' => 'Direktori pilihan material kain standar industri konveksi (Drill, Tropical, Oxford, Lacoste, Taslan).',
                'urutan_tampil' => 7,
                'status_aktif' => 'aktif',
            ],
        ];

        foreach ($categories as $category) {
            KategoriProduk::updateOrCreate(
                ['kode_kategori' => $category['kode_kategori']],
                $category
            );
        }
    }
}
