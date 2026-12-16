<?php

namespace Database\Seeders;

use App\Models\DataPengukuran;
use App\Models\DetailPesanan;
use Illuminate\Database\Seeder;

class DataPengukuranSeeder extends Seeder
{
    public function run(): void
    {
        $details = DetailPesanan::with('pesanan')->orderBy('id')->get();
        if ($details->isEmpty()) {
            return;
        }

        $detailFirst = $details->first();
        $detailSecond = $details->skip(1)->first() ?? $detailFirst;
        $detailThird = $details->skip(2)->first() ?? $detailFirst;

        $samples = [
            [
                'detail_pesanan_id' => $detailFirst->id,
                'nama_pemakai' => 'Hendra Setiawan',
                'nip_id' => '198503122008011002',
                'jenis_kelamin' => 'laki_laki',
                'lingkar_bahu' => 46.0,
                'lebar_dada' => 104.0,
                'lingkar_pinggang' => 88.0,
                'panjang_badan' => 74.0,
                'panjang_lengan' => 61.0,
                'is_custom' => false,
                'status_fitting' => 'lengkap',
                'catatan_khusus' => null,
            ],
            [
                'detail_pesanan_id' => $detailFirst->id,
                'nama_pemakai' => 'Bambang Ardianto, SE',
                'nip_id' => '197906152005021004',
                'jenis_kelamin' => 'laki_laki',
                'lingkar_bahu' => 49.5,
                'lebar_dada' => 118.0,
                'lingkar_pinggang' => 112.0,
                'panjang_badan' => 76.0,
                'panjang_lengan' => 63.0,
                'is_custom' => true,
                'status_fitting' => 'lengkap',
                'catatan_khusus' => 'Perut buncit +3cm, kelonggaran pinggang ditambah agar nyaman duduk.',
            ],
            [
                'detail_pesanan_id' => $detailSecond->id,
                'nama_pemakai' => 'Ratna Nurjanah, S.Tr',
                'nip_id' => '199408222019032006',
                'jenis_kelamin' => 'perempuan',
                'lingkar_bahu' => 39.0,
                'lebar_dada' => 92.0,
                'lingkar_pinggang' => 76.0,
                'panjang_badan' => 69.0,
                'panjang_lengan' => 55.0,
                'is_custom' => false,
                'status_fitting' => 'lengkap',
                'catatan_khusus' => null,
            ],
            [
                'detail_pesanan_id' => $detailThird->id,
                'nama_pemakai' => 'Dimas Prasetyo',
                'nip_id' => 'SL-0882',
                'jenis_kelamin' => 'laki_laki',
                'lingkar_bahu' => 47.0,
                'lebar_dada' => 108.0,
                'lingkar_pinggang' => 90.0,
                'panjang_badan' => 75.0,
                'panjang_lengan' => 62.0,
                'is_custom' => false,
                'status_fitting' => 'lengkap',
                'catatan_khusus' => null,
            ],
            [
                'detail_pesanan_id' => $detailSecond->id,
                'nama_pemakai' => 'Siti Aisyah Maharani',
                'nip_id' => '199704112022032011',
                'jenis_kelamin' => 'perempuan',
                'lingkar_bahu' => 37.5,
                'lebar_dada' => 86.0,
                'lingkar_pinggang' => 68.0,
                'panjang_badan' => 72.0,
                'panjang_lengan' => 59.0,
                'is_custom' => true,
                'status_fitting' => 'lengkap',
                'catatan_khusus' => 'Panjang lengan +4cm model manset kancing 2 hijab friendly.',
            ],
            [
                'detail_pesanan_id' => $detailThird->id,
                'nama_pemakai' => 'Agus Wahyudi',
                'nip_id' => 'SL-0914',
                'jenis_kelamin' => 'laki_laki',
                'lingkar_bahu' => 44.0,
                'lebar_dada' => 98.0,
                'lingkar_pinggang' => 82.0,
                'panjang_badan' => 71.0,
                'panjang_lengan' => 59.0,
                'is_custom' => false,
                'status_fitting' => 'lengkap',
                'catatan_khusus' => null,
            ],
        ];

        foreach ($samples as $sample) {
            DataPengukuran::updateOrCreate(
                [
                    'detail_pesanan_id' => $sample['detail_pesanan_id'],
                    'nama_pemakai' => $sample['nama_pemakai'],
                ],
                $sample
            );
        }
    }
}
