<?php

namespace Database\Seeders;

use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Database\Seeder;

class TargetProduksiSeeder extends Seeder
{
    public function run(): void
    {
        $karyawans = Karyawan::aktif()->orderBy('id')->get();
        $details = DetailPesanan::with('pesanan')
            ->whereHas('pesanan', fn ($q) => $q->whereIn('status_pesanan', ['pending', 'dalam_proses']))
            ->orderBy('id')
            ->get();

        if ($karyawans->isEmpty() || $details->isEmpty()) {
            return;
        }

        $adminId = User::where('username', 'admin')->value('id');
        $today = now()->toDateString();

        $catatanByBagian = [
            'Penjahit' => 'Jahit kerah, manset, dan sambung badan seragam selesai rapi tanpa reject.',
            'Cutting' => 'Pemotongan pola massal kain drill dan penyortiran komponen ukuran sesuai SPK.',
            'Bordir' => 'Bordir komputer logo instansi dada kiri dan nama pegawai sesuai standar warna.',
            'Finishing' => 'Quality control jahitan, pasang kancing, bersihkan benang, dan lipat kemas.',
            'Tukang Press' => 'Setrika uap boiler dan press kerah kemeja dinas sebelum pengemasan akhir.',
        ];

        $presets = [
            ['target_pcs' => 25, 'realisasi_target_pcs' => 25, 'pcs_tambahan_lembur' => 5],
            ['target_pcs' => 25, 'realisasi_target_pcs' => 25, 'pcs_tambahan_lembur' => 3],
            ['target_pcs' => 30, 'realisasi_target_pcs' => 30, 'pcs_tambahan_lembur' => 0],
            ['target_pcs' => 25, 'realisasi_target_pcs' => 22, 'pcs_tambahan_lembur' => 0],
            ['target_pcs' => 20, 'realisasi_target_pcs' => 20, 'pcs_tambahan_lembur' => 2],
            ['target_pcs' => 20, 'realisasi_target_pcs' => 0, 'pcs_tambahan_lembur' => 0],
        ];

        foreach ($presets as $idx => $preset) {
            if ($idx >= $karyawans->count()) {
                break;
            }

            $karyawan = $karyawans[$idx];
            $detail = $details[$idx % $details->count()];

            $existing = TargetProduksi::where([
                'karyawan_id' => $karyawan->id,
                'detail_pesanan_id' => $detail->id,
                'tanggal_produksi' => $today,
            ])->first();

            $kode = $existing?->kode_produksi ?? TargetProduksi::generateNextCode($today);
            $status = TargetProduksi::computeStatus(
                $preset['target_pcs'],
                $preset['realisasi_target_pcs'],
                $preset['pcs_tambahan_lembur']
            );

            $catatan = $preset['realisasi_target_pcs'] === 0 && $preset['pcs_tambahan_lembur'] === 0
                ? "Penetapan target awal shift bagian {$karyawan->bagian}, menunggu realisasi akhir hari."
                : ($catatanByBagian[$karyawan->bagian] ?? "Pengerjaan sesuai target harian bagian {$karyawan->bagian}.");

            TargetProduksi::updateOrCreate(
                [
                    'karyawan_id' => $karyawan->id,
                    'detail_pesanan_id' => $detail->id,
                    'tanggal_produksi' => $today,
                ],
                [
                    'kode_produksi' => $kode,
                    'target_pcs' => $preset['target_pcs'],
                    'realisasi_target_pcs' => $preset['realisasi_target_pcs'],
                    'pcs_tambahan_lembur' => $preset['pcs_tambahan_lembur'],
                    'status_target' => $status,
                    'catatan' => $catatan,
                    'created_by' => $adminId,
                ]
            );
        }
    }
}
