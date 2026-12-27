<?php

namespace Database\Seeders;

use App\Models\BobotDivisi;
use Illuminate\Database\Seeder;

class BobotDivisiSeeder extends Seeder
{
    public function run(): void
    {
        foreach (BobotDivisi::DEFAULT_ROWS as $row) {
            BobotDivisi::updateOrCreate(
                ['bagian' => $row['bagian']],
                [
                    'persentase' => $row['persentase'],
                    'keterangan' => $row['keterangan'],
                    'urutan' => $row['urutan'],
                ]
            );
        }
    }
}
