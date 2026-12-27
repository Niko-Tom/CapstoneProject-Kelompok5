<?php

namespace Database\Seeders;

use App\Models\Penggajian;
use App\Models\PenggajianDetail;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Database\Seeder;

class PenggajianSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('username', 'admin')->value('id');

        // Buat slip gaji historis untuk 2 pekan yang sudah selesai:
        // Pekan 1: -21 s/d -15 hari lalu (Status: dibayar)
        // Pekan 2: -14 s/d -8 hari lalu (Status: dibayar)
        // Sedangkan pekan berjalan (-7 s/d hari ini) sengaja dibiarkan BELUM DIGAJI
        // agar siap didemokan langsung di fitur Generate Slip Gaji!
        $periods = [
            [
                'start' => now()->subDays(21)->toDateString(),
                'end' => now()->subDays(15)->toDateString(),
                'pay_date' => now()->subDays(14)->toDateString(),
                'status' => 'dibayar',
                'metode' => 'Transfer Bank',
                'catatan' => 'Pembayaran upah borongan pekanan (Batch 1) — selesai diverifikasi.',
            ],
            [
                'start' => now()->subDays(14)->toDateString(),
                'end' => now()->subDays(8)->toDateString(),
                'pay_date' => now()->subDays(7)->toDateString(),
                'status' => 'dibayar',
                'metode' => 'Transfer Bank',
                'catatan' => 'Pembayaran upah borongan pekanan (Batch 2) — selesai diverifikasi.',
            ],
        ];

        foreach ($periods as $period) {
            $records = TargetProduksi::query()
                ->with(['karyawan', 'detailPesanan.pesanan'])
                ->siapDigaji()
                ->whereBetween('tanggal_produksi', [$period['start'], $period['end']])
                ->orderBy('karyawan_id')
                ->orderBy('tanggal_produksi')
                ->orderBy('id')
                ->get();

            if ($records->isEmpty()) {
                continue;
            }

            foreach ($records->groupBy('karyawan_id') as $karyawanId => $group) {
                $totalPcsNormal = 0;
                $totalPcsLembur = 0;
                $totalGajiPokok = 0.0;
                $totalBonusLembur = 0.0;
                $detailRows = [];

                foreach ($group as $tp) {
                    $detail = $tp->detailPesanan;
                    $bagian = $tp->karyawan?->bagian;
                    $pcsNormal = (int) $tp->realisasi_target_pcs;
                    $pcsLembur = (int) $tp->pcs_tambahan_lembur;
                    $tarifPokok = Penggajian::tarifUntukDivisi((float) ($detail?->tarif_borongan_pokok ?? 0), $bagian);
                    $tarifBonus = Penggajian::tarifUntukDivisi((float) ($detail?->tarif_bonus_lembur ?? 0), $bagian);

                    $calc = Penggajian::hitungKompensasi($pcsNormal, $tarifPokok, $pcsLembur, $tarifBonus);

                    $totalPcsNormal += $pcsNormal;
                    $totalPcsLembur += $pcsLembur;
                    $totalGajiPokok += $calc['gaji_pokok'];
                    $totalBonusLembur += $calc['bonus_lembur'];

                    $detailRows[] = [
                        'target_produksi_id' => $tp->id,
                        'tanggal_produksi' => $tp->tanggal_produksi->toDateString(),
                        'kode_pesanan' => $detail?->pesanan?->kode_pesanan ?? '-',
                        'nama_item' => $detail?->nama_item ?? '-',
                        'target_pcs' => (int) $tp->target_pcs,
                        'jumlah_pcs_target_selesai' => $pcsNormal,
                        'tarif_borongan' => $tarifPokok,
                        'gaji_pokok' => $calc['gaji_pokok'],
                        'jumlah_pcs_lembur' => $pcsLembur,
                        'tarif_bonus_lembur' => $tarifBonus,
                        'bonus_lembur' => $calc['bonus_lembur'],
                        'subtotal_penghasilan' => $calc['total_penghasilan'],
                    ];
                }

                $avgTarifPokok = $totalPcsNormal > 0 ? round($totalGajiPokok / $totalPcsNormal, 2) : 0.0;
                $avgTarifBonus = $totalPcsLembur > 0 ? round($totalBonusLembur / $totalPcsLembur, 2) : 0.0;
                $totalPenghasilan = round($totalGajiPokok + $totalBonusLembur, 2);

                $kodeSlip = Penggajian::generateNextCode($period['pay_date']);

                $penggajian = Penggajian::create([
                    'kode_slip' => $kodeSlip,
                    'karyawan_id' => (int) $karyawanId,
                    'target_produksi_id' => count($detailRows) === 1 ? $detailRows[0]['target_produksi_id'] : null,
                    'periode_mulai' => $period['start'],
                    'periode_selesai' => $period['end'],
                    'tanggal_penggajian' => $period['pay_date'],
                    'jumlah_pcs_target_selesai' => $totalPcsNormal,
                    'tarif_borongan' => $avgTarifPokok,
                    'gaji_pokok' => round($totalGajiPokok, 2),
                    'jumlah_pcs_lembur' => $totalPcsLembur,
                    'tarif_bonus_lembur' => $avgTarifBonus,
                    'bonus_lembur' => round($totalBonusLembur, 2),
                    'potongan' => 0,
                    'total_penghasilan' => $totalPenghasilan,
                    'status_pembayaran' => $period['status'],
                    'metode_pembayaran' => $period['metode'],
                    'tanggal_dibayar' => $period['status'] === 'dibayar' ? $period['pay_date'] . ' 16:00:00' : null,
                    'catatan' => $period['catatan'],
                    'created_by' => $adminId,
                ]);

                foreach ($detailRows as $row) {
                    PenggajianDetail::create(array_merge($row, [
                        'penggajian_id' => $penggajian->id,
                    ]));
                }
            }
        }
    }
}
