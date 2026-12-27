<?php

namespace Database\Seeders;

use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Database\Seeder;

class TargetProduksiSeeder extends Seeder
{
    public function run(): void
    {
        $karyawansByKode = Karyawan::aktif()->get()->keyBy('nomor_identitas');
        if ($karyawansByKode->isEmpty()) {
            return;
        }

        $pesanans = Pesanan::with('detailPesanans')->get()->keyBy('kode_pesanan');
        if ($pesanans->isEmpty()) {
            return;
        }

        $adminId = User::where('username', 'admin')->value('id');

        $findDetail = function (string $kodePesanan, int $index = 0) use ($pesanans): ?DetailPesanan {
            $order = $pesanans->get($kodePesanan);
            if (! $order) {
                return null;
            }

            return $order->detailPesanans->values()->get($index);
        };

        $seedPlan = [];

        // =========================================================================
        // 1) SPK-2026-0005 (Bank BPD DIY — Status: Dikirim — 100 Pcs Polo Shirt)
        //    Tgl Pesan: -28 hr | Tenggat: -4 hr | Pengerjaan estafet: -20 s/d -14 hr
        //    Kapasitas realistis: 10–35 pcs/orang/hari (total 100/100 di 5 divisi)
        // =========================================================================
        if ($d5 = $findDetail('SPK-2026-0005', 0)) {
            $seedPlan = array_merge($seedPlan, [
                // Cutting (35 + 35 + 30 = 100)
                ['kry' => 'KRY-003', 'detail' => $d5, 'days_ago' => 20, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Pemotongan pola polo Lacoste CVC batch 1 (ukuran S & M).'],
                ['kry' => 'KRY-003', 'detail' => $d5, 'days_ago' => 19, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Pemotongan pola polo Lacoste CVC batch 2 (ukuran L).'],
                ['kry' => 'KRY-003', 'detail' => $d5, 'days_ago' => 18, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'Pelunasan cutting polo batch 3 (ukuran XL & XXL) genap 100 pcs.'],

                // Bordir (35 + 35 + 30 = 100)
                ['kry' => 'KRY-004', 'detail' => $d5, 'days_ago' => 19, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Bordir HD logo Bank BPD DIY dada kiri gelombang 1.'],
                ['kry' => 'KRY-004', 'detail' => $d5, 'days_ago' => 18, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Bordir logo Bank BPD DIY gelombang 2 selesai rapi.'],
                ['kry' => 'KRY-004', 'detail' => $d5, 'days_ago' => 17, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'Pelunasan bordir logo polo gelombang 3 genap 100 pcs.'],

                // Penjahit (KRY-001: 23+17+15=55; KRY-002: 17+18+10=45 -> total 100, lembur +5)
                ['kry' => 'KRY-001', 'detail' => $d5, 'days_ago' => 18, 'target' => 20, 'normal' => 20, 'lembur' => 3, 'catatan' => 'Jahit kerah list navy & placket kancing gelombang 1 (+3 pcs lembur).'],
                ['kry' => 'KRY-002', 'detail' => $d5, 'days_ago' => 18, 'target' => 17, 'normal' => 17, 'lembur' => 0, 'catatan' => 'Jahit obras sambung badan & lengan gelombang 1 tepat target.'],
                ['kry' => 'KRY-001', 'detail' => $d5, 'days_ago' => 17, 'target' => 15, 'normal' => 15, 'lembur' => 2, 'catatan' => 'Jahit polo gelombang 2 (+2 pcs lembur kejar jadwal finishing).'],
                ['kry' => 'KRY-002', 'detail' => $d5, 'days_ago' => 17, 'target' => 18, 'normal' => 18, 'lembur' => 0, 'catatan' => 'Jahit sambung lengan & manset rib gelombang 2 selesai.'],
                ['kry' => 'KRY-001', 'detail' => $d5, 'days_ago' => 16, 'target' => 15, 'normal' => 15, 'lembur' => 0, 'catatan' => 'Penyelesaian jahit polo batch akhir (15 pcs).'],
                ['kry' => 'KRY-002', 'detail' => $d5, 'days_ago' => 16, 'target' => 10, 'normal' => 10, 'lembur' => 0, 'catatan' => 'Pelunasan jahit polo 10 pcs hingga genap 100 pcs.'],

                // Finishing (35 + 35 + 30 = 100)
                ['kry' => 'KRY-005', 'detail' => $d5, 'days_ago' => 17, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Pasang kancing polo, buang benang, & QC batch 1.'],
                ['kry' => 'KRY-005', 'detail' => $d5, 'days_ago' => 16, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Quality control akhir polo batch 2 lolos tanpa reject.'],
                ['kry' => 'KRY-005', 'detail' => $d5, 'days_ago' => 15, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'Pelunasan QC & sortir ukuran batch 3 genap 100 pcs.'],

                // Tukang Press (35 + 35 + 30 = 100)
                ['kry' => 'KRY-006', 'detail' => $d5, 'days_ago' => 16, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Setrika uap & lipat plastik polo batch 1.'],
                ['kry' => 'KRY-006', 'detail' => $d5, 'days_ago' => 15, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Press kerah & pengemasan polo batch 2.'],
                ['kry' => 'KRY-006', 'detail' => $d5, 'days_ago' => 14, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'Press akhir & pengepakan dus siap kirim ke BPD DIY Bantul.'],
            ]);
        }

        // =========================================================================
        // 2) SPK-2026-0004 (Politeknik ATK — Status: Selesai — 150 Baju + 150 Celana)
        //    Tgl Pesan: -18 hr | Tenggat: +2 hr | Pengerjaan estafet: -17 s/d -8 hr
        //    Kapasitas realistis: 25–50 pcs/orang/hari (overlap dgn SPK-0005 & SPK-0001)
        // =========================================================================
        if ($d4a = $findDetail('SPK-2026-0004', 0)) {
            $seedPlan = array_merge($seedPlan, [
                // Cutting Baju Bengkel (50 + 50 + 50 = 150)
                ['kry' => 'KRY-003', 'detail' => $d4a, 'days_ago' => 17, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Cutting kain Japan Drill Baju Bengkel gelombang 1.'],
                ['kry' => 'KRY-003', 'detail' => $d4a, 'days_ago' => 16, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Cutting Baju Bengkel gelombang 2 (ukuran M & L).'],
                ['kry' => 'KRY-003', 'detail' => $d4a, 'days_ago' => 15, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Pelunasan cutting Baju Bengkel gelombang 3 genap 150 pcs.'],

                // Bordir Baju Bengkel (40 + 40 + 35 + 35 = 150)
                ['kry' => 'KRY-004', 'detail' => $d4a, 'days_ago' => 16, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Bordir emblem Politeknik ATK dada kiri batch 1.'],
                ['kry' => 'KRY-004', 'detail' => $d4a, 'days_ago' => 15, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Bordir emblem Politeknik ATK batch 2.'],
                ['kry' => 'KRY-004', 'detail' => $d4a, 'days_ago' => 14, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Bordir emblem Politeknik ATK batch 3.'],
                ['kry' => 'KRY-004', 'detail' => $d4a, 'days_ago' => 13, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Pelunasan bordir emblem batch 4 genap 150 pcs.'],

                // Penjahit Baju Bengkel (3 hari x 2 orang x 25 = 150)
                ['kry' => 'KRY-001', 'detail' => $d4a, 'days_ago' => 15, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit badan & saku dada baju bengkel tahap 1.'],
                ['kry' => 'KRY-002', 'detail' => $d4a, 'days_ago' => 15, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit lengan & obras bahu baju bengkel tahap 1.'],
                ['kry' => 'KRY-001', 'detail' => $d4a, 'days_ago' => 14, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit kerah & placket baju bengkel tahap 2.'],
                ['kry' => 'KRY-002', 'detail' => $d4a, 'days_ago' => 14, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit sambung badan baju bengkel tahap 2.'],
                ['kry' => 'KRY-001', 'detail' => $d4a, 'days_ago' => 13, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Pelunasan jahit baju bengkel tahap 3.'],
                ['kry' => 'KRY-002', 'detail' => $d4a, 'days_ago' => 13, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Pelunasan jahit baju bengkel genap 150 pcs.'],

                // Finishing Baju Bengkel (50 + 50 + 50 = 150)
                ['kry' => 'KRY-005', 'detail' => $d4a, 'days_ago' => 14, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'QC jahitan & pasang kancing baju bengkel batch 1.'],
                ['kry' => 'KRY-005', 'detail' => $d4a, 'days_ago' => 13, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'QC kancing & buang benang baju bengkel batch 2.'],
                ['kry' => 'KRY-005', 'detail' => $d4a, 'days_ago' => 12, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Pelunasan QC baju bengkel batch 3 genap 150 pcs.'],

                // Tukang Press Baju Bengkel (50 + 50 + 50 = 150)
                ['kry' => 'KRY-006', 'detail' => $d4a, 'days_ago' => 13, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Setrika uap & lipat baju bengkel batch 1.'],
                ['kry' => 'KRY-006', 'detail' => $d4a, 'days_ago' => 12, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Setrika uap & sortir ukuran per kelas batch 2.'],
                ['kry' => 'KRY-006', 'detail' => $d4a, 'days_ago' => 11, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Pelunasan press & kemas plastik baju bengkel 150 pcs.'],
            ]);
        }

        if ($d4b = $findDetail('SPK-2026-0004', 1)) {
            $seedPlan = array_merge($seedPlan, [
                // Cutting Celana Kerja (50 + 50 + 50 = 150)
                ['kry' => 'KRY-003', 'detail' => $d4b, 'days_ago' => 14, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Cutting kain American Drill Celana Kerja batch 1.'],
                ['kry' => 'KRY-003', 'detail' => $d4b, 'days_ago' => 13, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Cutting Celana Kerja batch 2 sesuai size matrix.'],
                ['kry' => 'KRY-003', 'detail' => $d4b, 'days_ago' => 12, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Pelunasan cutting Celana Kerja batch 3 genap 150 pcs.'],

                // Bordir Label Saku Celana Kerja (40 + 40 + 35 + 35 = 150)
                ['kry' => 'KRY-004', 'detail' => $d4b, 'days_ago' => 12, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Bordir label identitas saku celana kerja batch 1.'],
                ['kry' => 'KRY-004', 'detail' => $d4b, 'days_ago' => 11, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Bordir label identitas saku celana kerja batch 2.'],
                ['kry' => 'KRY-004', 'detail' => $d4b, 'days_ago' => 10, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Bordir label identitas saku celana kerja batch 3.'],
                ['kry' => 'KRY-004', 'detail' => $d4b, 'days_ago' => 9, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Pelunasan bordir label saku celana genap 150 pcs.'],

                // Penjahit Celana Kerja (3 hari x 2 orang x 25 = 150 — selalu <= Bordir kumulatif)
                ['kry' => 'KRY-001', 'detail' => $d4b, 'days_ago' => 11, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit pinggang karet & bar-tack saku celana tahap 1.'],
                ['kry' => 'KRY-002', 'detail' => $d4b, 'days_ago' => 11, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit resleting & obras kaki celana tahap 1.'],
                ['kry' => 'KRY-001', 'detail' => $d4b, 'days_ago' => 10, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit saku kargo & pinggang celana tahap 2.'],
                ['kry' => 'KRY-002', 'detail' => $d4b, 'days_ago' => 10, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Jahit kelim bawah celana tahap 2.'],
                ['kry' => 'KRY-001', 'detail' => $d4b, 'days_ago' => 9, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Pelunasan jahit celana kerja tahap 3.'],
                ['kry' => 'KRY-002', 'detail' => $d4b, 'days_ago' => 9, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Pelunasan jahit celana kerja genap 150 pcs.'],

                // Finishing Celana Kerja (50 + 50 + 50 = 150 — selalu <= Penjahit kumulatif)
                ['kry' => 'KRY-005', 'detail' => $d4b, 'days_ago' => 10, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'QC kancing kait & benang celana kerja batch 1.'],
                ['kry' => 'KRY-005', 'detail' => $d4b, 'days_ago' => 9, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'QC akhir celana kerja batch 2 lulus inspeksi.'],
                ['kry' => 'KRY-005', 'detail' => $d4b, 'days_ago' => 8, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Pelunasan QC celana kerja genap 150 pcs.'],

                // Tukang Press Celana Kerja (50 + 50 + 50 = 150 — selalu <= Finishing kumulatif)
                ['kry' => 'KRY-006', 'detail' => $d4b, 'days_ago' => 9, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Setrika uap & lipat celana kerja batch 1.'],
                ['kry' => 'KRY-006', 'detail' => $d4b, 'days_ago' => 8, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Setrika uap & kemas plastik celana kerja batch 2.'],
                ['kry' => 'KRY-006', 'detail' => $d4b, 'days_ago' => 7, 'target' => 50, 'normal' => 50, 'lembur' => 0, 'catatan' => 'Pelunasan press & kemas paket seragam Politeknik ATK siap ambil.'],
            ]);
        }

        // =========================================================================
        // 3) SPK-2026-0001 (Dinas Perhubungan — Status: Dalam Proses — 80 + 40 Pcs)
        //    Tgl Pesan: -10 hr | Tenggat: +12 hr | Pengerjaan: -9 s/d hari ini (0)
        // =========================================================================
        if ($d1a = $findDetail('SPK-2026-0001', 0)) {
            $seedPlan = array_merge($seedPlan, [
                // Cutting d1a (40 + 40 = 80)
                ['kry' => 'KRY-003', 'detail' => $d1a, 'days_ago' => 9, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Pemotongan pola Kemeja PDH Pria batch 1 (Taipan Tropical Navy).'],
                ['kry' => 'KRY-003', 'detail' => $d1a, 'days_ago' => 8, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Pelunasan cutting Kemeja PDH Pria batch 2 genap 80 pcs.'],

                // Bordir d1a (40 + 40 = 80)
                ['kry' => 'KRY-004', 'detail' => $d1a, 'days_ago' => 8, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Bordir monogram instansi & nama pegawai Kemeja PDH tahap 1.'],
                ['kry' => 'KRY-004', 'detail' => $d1a, 'days_ago' => 7, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Pelunasan bordir Kemeja PDH Pria tahap 2 genap 80 pcs.'],

                // Penjahit d1a (15 + 20 + 15 + 12 + 18 = 80)
                ['kry' => 'KRY-001', 'detail' => $d1a, 'days_ago' => 8, 'target' => 15, 'normal' => 15, 'lembur' => 0, 'catatan' => 'Jahit kerah tegak & saku Kemeja PDH gelombang 1.'],
                ['kry' => 'KRY-001', 'detail' => $d1a, 'days_ago' => 7, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Jahit badan & placket kancing Kemeja PDH gelombang 2.'],
                ['kry' => 'KRY-002', 'detail' => $d1a, 'days_ago' => 7, 'target' => 15, 'normal' => 15, 'lembur' => 0, 'catatan' => 'Jahit lengan & manset Kemeja PDH gelombang 2.'],
                ['kry' => 'KRY-002', 'detail' => $d1a, 'days_ago' => 6, 'target' => 15, 'normal' => 12, 'lembur' => 0, 'catatan' => 'Jahit Kemeja PDH gelombang 3 (sisa 3 pcs lanjut shift berikutnya).'],
                ['kry' => 'KRY-001', 'detail' => $d1a, 'days_ago' => 0, 'target' => 15, 'normal' => 15, 'lembur' => 3, 'catatan' => 'Pelunasan jahit Kemeja PDH Pria hari ini (+3 pcs lembur genap 80 pcs).'],

                // Finishing d1a (30 + 30 = 60/80)
                ['kry' => 'KRY-005', 'detail' => $d1a, 'days_ago' => 6, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'QC jahitan & pasang kancing Kemeja PDH Pria batch 1.'],
                ['kry' => 'KRY-005', 'detail' => $d1a, 'days_ago' => 0, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'QC akhir, pasang kancing, dan bersihkan benang batch 2 hari ini.'],

                // Tukang Press d1a (30 + 0 menunggu = 30/80)
                ['kry' => 'KRY-006', 'detail' => $d1a, 'days_ago' => 5, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'Setrika uap & press kerah Kemeja PDH batch 1 selesai rapi.'],
                ['kry' => 'KRY-006', 'detail' => $d1a, 'days_ago' => 0, 'target' => 25, 'normal' => 0, 'lembur' => 0, 'catatan' => 'Penetapan target setrika uap shift sore, menunggu realisasi akhir hari.'],
            ]);
        }

        if ($d1b = $findDetail('SPK-2026-0001', 1)) {
            $seedPlan = array_merge($seedPlan, [
                ['kry' => 'KRY-003', 'detail' => $d1b, 'days_ago' => 7, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Cutting 40 pcs Kemeja PDH Muslimah / Tunik tuntas.'],
                ['kry' => 'KRY-004', 'detail' => $d1b, 'days_ago' => 6, 'target' => 40, 'normal' => 40, 'lembur' => 0, 'catatan' => 'Bordir logo instansi dada kiri 40 pcs Tunik Muslimah selesai.'],
                ['kry' => 'KRY-002', 'detail' => $d1b, 'days_ago' => 5, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Jahit tunik & manset wudhu friendly gelombang 1.'],
                ['kry' => 'KRY-002', 'detail' => $d1b, 'days_ago' => 0, 'target' => 18, 'normal' => 18, 'lembur' => 2, 'catatan' => 'Pelunasan jahit Kemeja PDH Muslimah hari ini (+2 pcs lembur genap 40 pcs).'],
                ['kry' => 'KRY-005', 'detail' => $d1b, 'days_ago' => 3, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'QC jahitan & kancing manset Tunik Muslimah batch 1.'],
                ['kry' => 'KRY-006', 'detail' => $d1b, 'days_ago' => 2, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Setrika uap & lipat rapi Tunik Muslimah batch 1.'],
            ]);
        }

        // =========================================================================
        // 4) SPK-2026-0002 (PT Karya Konstruksi — Status: Dalam Proses — 180 Pcs)
        //    Tgl Pesan: -7 hr | Tenggat: +5 hr | Pengerjaan: -6 s/d hari ini (0)
        //    Estafet ketat tiap hari: Cutting 178 >= Bordir 170 >= Penjahit 145 >= Finishing 95 >= Press 60
        // =========================================================================
        if ($d2 = $findDetail('SPK-2026-0002', 0)) {
            $seedPlan = array_merge($seedPlan, [
                // Cutting d2 (35 + 35 + 35 + 25 + 20 + 28 = 178/180)
                ['kry' => 'KRY-003', 'detail' => $d2, 'days_ago' => 6, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Cutting wearpack safety American Drill batch 1.'],
                ['kry' => 'KRY-003', 'detail' => $d2, 'days_ago' => 5, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Cutting wearpack safety batch 2 (ukuran M & L).'],
                ['kry' => 'KRY-003', 'detail' => $d2, 'days_ago' => 4, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Cutting wearpack safety batch 3 (ukuran L).'],
                ['kry' => 'KRY-003', 'detail' => $d2, 'days_ago' => 3, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Cutting wearpack safety batch 4 (ukuran XL).'],
                ['kry' => 'KRY-003', 'detail' => $d2, 'days_ago' => 1, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Cutting wearpack safety batch 5 (revisi tambahan XL).'],
                ['kry' => 'KRY-003', 'detail' => $d2, 'days_ago' => 0, 'target' => 30, 'normal' => 28, 'lembur' => 0, 'catatan' => 'Cutting wearpack batch 6 hari ini (28/30 pcs selesai; sisa 2 pcs besok).'],

                // Bordir d2 (35 + 35 + 30 + 25 + 20 + 25 = 170/180 — selalu <= Cutting kumulatif!)
                ['kry' => 'KRY-004', 'detail' => $d2, 'days_ago' => 5, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Bordir logo K3 lengan kanan wearpack batch 1.'],
                ['kry' => 'KRY-004', 'detail' => $d2, 'days_ago' => 4, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Bordir logo K3 lengan kanan wearpack batch 2.'],
                ['kry' => 'KRY-004', 'detail' => $d2, 'days_ago' => 3, 'target' => 30, 'normal' => 30, 'lembur' => 0, 'catatan' => 'Bordir logo K3 lengan kanan wearpack batch 3.'],
                ['kry' => 'KRY-004', 'detail' => $d2, 'days_ago' => 2, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Bordir logo K3 lengan kanan wearpack batch 4.'],
                ['kry' => 'KRY-004', 'detail' => $d2, 'days_ago' => 1, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Bordir logo K3 lengan kanan wearpack batch 5.'],
                ['kry' => 'KRY-004', 'detail' => $d2, 'days_ago' => 0, 'target' => 20, 'normal' => 20, 'lembur' => 5, 'catatan' => 'Bordir logo K3 batch 6 hari ini (+5 pcs lembur, total 170/180 pcs).'],

                // Penjahit d2 (40 + 40 + 38 + 27 = 145/180 — selalu <= Bordir kumulatif!)
                ['kry' => 'KRY-001', 'detail' => $d2, 'days_ago' => 4, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Jahit rantai ganda & pasang reflektor 3M wearpack batch 1.'],
                ['kry' => 'KRY-002', 'detail' => $d2, 'days_ago' => 4, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Jahit saku HT & lengan wearpack batch 1.'],
                ['kry' => 'KRY-001', 'detail' => $d2, 'days_ago' => 3, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Jahit wearpack & reflektor 3M batch 2.'],
                ['kry' => 'KRY-002', 'detail' => $d2, 'days_ago' => 3, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Jahit resleting & kerah wearpack batch 2.'],
                ['kry' => 'KRY-001', 'detail' => $d2, 'days_ago' => 2, 'target' => 20, 'normal' => 20, 'lembur' => 0, 'catatan' => 'Jahit wearpack safety batch 3 tepat target.'],
                ['kry' => 'KRY-002', 'detail' => $d2, 'days_ago' => 2, 'target' => 18, 'normal' => 18, 'lembur' => 0, 'catatan' => 'Jahit sambung badan wearpack batch 3.'],
                ['kry' => 'KRY-001', 'detail' => $d2, 'days_ago' => 1, 'target' => 15, 'normal' => 15, 'lembur' => 0, 'catatan' => 'Jahit wearpack safety batch 4 (ukuran XL).'],
                ['kry' => 'KRY-002', 'detail' => $d2, 'days_ago' => 1, 'target' => 15, 'normal' => 12, 'lembur' => 0, 'catatan' => 'Jahit reflektor punggung wearpack batch 4 (12/15 pcs).'],

                // Finishing d2 (35 + 35 + 25 = 95/180 — selalu <= Penjahit kumulatif!)
                ['kry' => 'KRY-005', 'detail' => $d2, 'days_ago' => 3, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'QC reflektor 3M & cek jahitan rantai wearpack batch 1.'],
                ['kry' => 'KRY-005', 'detail' => $d2, 'days_ago' => 2, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'QC kancing snap & buang benang wearpack batch 2.'],
                ['kry' => 'KRY-005', 'detail' => $d2, 'days_ago' => 1, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'QC akhir wearpack batch 3 siap lanjut press.'],

                // Tukang Press d2 (35 + 25 = 60/180 — selalu <= Finishing kumulatif!)
                ['kry' => 'KRY-006', 'detail' => $d2, 'days_ago' => 2, 'target' => 35, 'normal' => 35, 'lembur' => 0, 'catatan' => 'Setrika uap & lipat wearpack safety batch 1.'],
                ['kry' => 'KRY-006', 'detail' => $d2, 'days_ago' => 1, 'target' => 25, 'normal' => 25, 'lembur' => 0, 'catatan' => 'Setrika uap & kemas wearpack safety batch 2.'],
            ]);
        }

        foreach ($seedPlan as $entry) {
            $karyawan = $karyawansByKode->get($entry['kry']);
            $detail = $entry['detail'];
            if (! $karyawan || ! $detail) {
                continue;
            }

            $tanggal = now()->subDays($entry['days_ago'])->toDateString();

            $existing = TargetProduksi::where([
                'karyawan_id' => $karyawan->id,
                'detail_pesanan_id' => $detail->id,
                'tanggal_produksi' => $tanggal,
            ])->first();

            $kode = $existing?->kode_produksi ?? TargetProduksi::generateNextCode($tanggal);
            $status = TargetProduksi::computeStatus(
                (int) $entry['target'],
                (int) $entry['normal'],
                (int) $entry['lembur']
            );

            TargetProduksi::updateOrCreate(
                [
                    'karyawan_id' => $karyawan->id,
                    'detail_pesanan_id' => $detail->id,
                    'tanggal_produksi' => $tanggal,
                ],
                [
                    'kode_produksi' => $kode,
                    'target_pcs' => (int) $entry['target'],
                    'realisasi_target_pcs' => (int) $entry['normal'],
                    'pcs_tambahan_lembur' => (int) $entry['lembur'],
                    'status_target' => $status,
                    'catatan' => $entry['catatan'],
                    'created_by' => $adminId,
                ]
            );
        }

        // Sinkronkan progres_persen & tahap_produksi seluruh pesanan dengan hasil produksi riil
        $pesanans->each(fn (Pesanan $order) => $order->syncProductionProgress());
    }
}
