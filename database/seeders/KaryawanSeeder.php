<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use Illuminate\Database\Seeder;

class KaryawanSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            [
                'nomor_identitas' => 'KRY-001',
                'nama_lengkap' => 'Ahmad Fauzi',
                'no_hp' => '0812-3456-7891',
                'bagian' => 'Penjahit',
                'status' => 'aktif',
                'tanggal_masuk' => '2023-01-12',
                'catatan_khusus' => 'Teralokasi pada Stasiun Mesin Jahit Single Needle (Line 2). Spesialis jahit kerah kemeja drill dan PDH.',
            ],
            [
                'nomor_identitas' => 'KRY-002',
                'nama_lengkap' => 'Siti Nurhaliza',
                'no_hp' => '0813-9876-5432',
                'bagian' => 'Penjahit',
                'status' => 'aktif',
                'tanggal_masuk' => '2023-03-05',
                'catatan_khusus' => 'Penjahit obras dan sambung badan seragam kerja instansi.',
            ],
            [
                'nomor_identitas' => 'KRY-003',
                'nama_lengkap' => 'Joko Santoso',
                'no_hp' => '0857-1234-9876',
                'bagian' => 'Cutting',
                'status' => 'aktif',
                'tanggal_masuk' => '2022-02-18',
                'catatan_khusus' => 'Penanggung jawab potong pola massal kain drill dan katun.',
            ],
            [
                'nomor_identitas' => 'KRY-004',
                'nama_lengkap' => 'Tri Wahyuni',
                'no_hp' => '0821-4567-8901',
                'bagian' => 'Bordir',
                'status' => 'aktif',
                'tanggal_masuk' => '2023-06-10',
                'catatan_khusus' => 'Operator mesin bordir komputer 6 kepala untuk logo instansi dan nama dada.',
            ],
            [
                'nomor_identitas' => 'KRY-005',
                'nama_lengkap' => 'Agus Hermawan',
                'no_hp' => '0878-1122-3344',
                'bagian' => 'Finishing',
                'status' => 'aktif',
                'tanggal_masuk' => '2023-08-24',
                'catatan_khusus' => 'Quality control akhir, pasang kancing, pengecekan benang, dan pengemasan pesanan.',
            ],
            [
                'nomor_identitas' => 'KRY-006',
                'nama_lengkap' => 'Rudi Hartono',
                'no_hp' => '0819-7788-9900',
                'bagian' => 'Tukang Press',
                'status' => 'aktif',
                'tanggal_masuk' => '2023-11-14',
                'catatan_khusus' => 'Spesialis setrika uap boiler dan press kerah kemeja dinas sebelum pengemasan.',
            ],
        ];

        foreach ($samples as $sample) {
            Karyawan::updateOrCreate(
                ['nomor_identitas' => $sample['nomor_identitas']],
                $sample
            );
        }
    }
}
