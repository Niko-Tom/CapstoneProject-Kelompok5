<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Akun Admin
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator CV Prasty Mandiri',
                'email' => 'admin@prastymandiri.com',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        // Akun Pemilik (Dimas Tri Nugroho)
        User::updateOrCreate(
            ['username' => 'pemilik'],
            [
                'name' => 'Dimas Tri Nugroho',
                'email' => 'owner@prastymandiri.com',
                'password' => Hash::make('pemilik123'),
                'role' => 'pemilik',
            ]
        );

        $this->call([
            KaryawanSeeder::class,
            PelangganSeeder::class,
            KategoriProdukSeeder::class,
            KatalogProdukSeeder::class,
            PesananSeeder::class,
            DataPengukuranSeeder::class,
            TargetProduksiSeeder::class,
            BobotDivisiSeeder::class,
            PenggajianSeeder::class,
        ]);
    }
}
