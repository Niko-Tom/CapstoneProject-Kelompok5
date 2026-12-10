<?php

namespace Database\Seeders;

use App\Models\DetailPesanan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\Seeder;

class PesananSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')->first();
        $pelanggans = Pelanggan::all()->keyBy('kode_instansi');
        $produks = KatalogProduk::produk()->get()->keyBy('kode_produk');

        if ($pelanggans->isEmpty() || $produks->isEmpty()) {
            return;
        }

        $orders = [
            [
                'kode_pesanan' => 'SPK-2026-0001',
                'pelanggan_kode' => 'INST-2026-0001',
                'tanggal_pesanan' => now()->subDays(10)->toDateString(),
                'deadline_produksi' => now()->addDays(12)->toDateString(),
                'metode_penyerahan' => 'kirim_instansi',
                'status_pesanan' => 'dalam_proses',
                'tahap_produksi' => 'jahit_perakitan',
                'progres_persen' => 65,
                'catatan' => 'Bordir monogram logo resmi instansi pada dada kiri (lebar 6.5 cm). Nama pegawai dibordir langsung di atas saku kanan benang putih senada. Toleransi jahitan ±1.5 cm.',
                'catatan_revisi' => null,
                'items' => [
                    [
                        'produk_kode' => 'PRD-002',
                        'nama_item' => 'Kemeja PDH Pria Lengan Panjang',
                        'bahan_kain' => 'Taipan Tropical Navy #24',
                        'kategori_jahit' => 'Tailoring Standar',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 15,
                        'qty_m' => 35,
                        'qty_l' => 20,
                        'qty_xl' => 10,
                        'qty_xxl' => 0,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 80,
                        'tarif_borongan_pokok' => 28000,
                        'tarif_bonus_lembur' => 5000,
                        'catatan_item' => 'Kerah tegak dengan interlining, kancing tertutup placket rapi.',
                    ],
                    [
                        'produk_kode' => 'PRD-002',
                        'nama_item' => 'Kemeja PDH Muslimah / Tunik (Wanita)',
                        'bahan_kain' => 'Taipan Tropical Navy #24',
                        'kategori_jahit' => 'Tailoring Standar',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 0,
                        'qty_m' => 20,
                        'qty_l' => 15,
                        'qty_xl' => 5,
                        'qty_xxl' => 0,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 40,
                        'tarif_borongan_pokok' => 30000,
                        'tarif_bonus_lembur' => 5500,
                        'catatan_item' => 'Panjang tunik standar dinas + manset kancing wudhu friendly.',
                    ],
                ],
            ],
            [
                'kode_pesanan' => 'SPK-2026-0002',
                'pelanggan_kode' => 'INST-2026-0002',
                'tanggal_pesanan' => now()->subDays(7)->toDateString(),
                'deadline_produksi' => now()->addDays(5)->toDateString(),
                'metode_penyerahan' => 'kirim_instansi',
                'status_pesanan' => 'dalam_proses',
                'tahap_produksi' => 'potong_kain',
                'progres_persen' => 35,
                'catatan' => 'Reflektor 3M Scotchlite 5 cm pada dada, punggung, dan lengan. Logo K3 bordir lengan kanan.',
                'catatan_revisi' => 'Penyesuaian penambahan 10 pcs ukuran XL sesuai memo pengadaan.',
                'items' => [
                    [
                        'produk_kode' => 'PRD-005',
                        'nama_item' => 'Wearpack Safety Katun Twill + Reflektor 3M',
                        'bahan_kain' => 'American Drill 1919 Orange-Navy',
                        'kategori_jahit' => 'Heavy-Duty Safety',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 10,
                        'qty_m' => 40,
                        'qty_l' => 70,
                        'qty_xl' => 45,
                        'qty_xxl' => 15,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 180,
                        'tarif_borongan_pokok' => 38000,
                        'tarif_bonus_lembur' => 7000,
                        'catatan_item' => 'Jahitan rantai ganda pada titik renggang, saku HT dada kiri.',
                    ],
                ],
            ],
            [
                'kode_pesanan' => 'SPK-2026-0003',
                'pelanggan_kode' => 'INST-2026-0003',
                'tanggal_pesanan' => now()->subDays(3)->toDateString(),
                'deadline_produksi' => now()->addDays(20)->toDateString(),
                'metode_penyerahan' => 'kirim_instansi',
                'status_pesanan' => 'pending',
                'tahap_produksi' => 'menunggu_ukur',
                'progres_persen' => 10,
                'catatan' => 'Jadwal pengukuran on-site tim medis gelombang 1 dilakukan di aula RSUD.',
                'catatan_revisi' => null,
                'items' => [
                    [
                        'produk_kode' => 'PRD-001',
                        'nama_item' => 'Seragam Medis Scrubs Anti-Bakteri',
                        'bahan_kain' => 'Taipan Tropical Sage Green',
                        'kategori_jahit' => 'Konveksi Reguler',
                        'metode_ukur' => 'ukur_individu',
                        'qty_s' => 0,
                        'qty_m' => 0,
                        'qty_l' => 0,
                        'qty_xl' => 0,
                        'qty_xxl' => 0,
                        'qty_custom' => 120,
                        'jumlah_pesanan' => 120,
                        'tarif_borongan_pokok' => 26000,
                        'tarif_bonus_lembur' => 4500,
                        'catatan_item' => 'Pengukuran badan per individu (5 parameter antropometri).',
                    ],
                ],
            ],
            [
                'kode_pesanan' => 'SPK-2026-0004',
                'pelanggan_kode' => 'INST-2026-0004',
                'tanggal_pesanan' => now()->subDays(18)->toDateString(),
                'deadline_produksi' => now()->addDays(2)->toDateString(),
                'metode_penyerahan' => 'ambil_workshop',
                'status_pesanan' => 'selesai',
                'tahap_produksi' => 'siap_kirim',
                'progres_persen' => 100,
                'catatan' => 'Kemas per kelas/program studi dengan label ukuran jelas di luar plastik.',
                'catatan_revisi' => null,
                'items' => [
                    [
                        'produk_kode' => 'PRD-001',
                        'nama_item' => 'Baju Bengkel Praktek Mahasiswa',
                        'bahan_kain' => 'Japan Drill Original Biru Dongker',
                        'kategori_jahit' => 'Konveksi Reguler',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 20,
                        'qty_m' => 50,
                        'qty_l' => 45,
                        'qty_xl' => 25,
                        'qty_xxl' => 10,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 150,
                        'tarif_borongan_pokok' => 25000,
                        'tarif_bonus_lembur' => 4500,
                        'catatan_item' => 'Bordir emblem Politeknik ATK di dada kiri.',
                    ],
                    [
                        'produk_kode' => 'PRD-004',
                        'nama_item' => 'Celana Kerja Praktek Bengkel',
                        'bahan_kain' => 'American Drill 1919 Biru Dongker',
                        'kategori_jahit' => 'Konveksi Reguler',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 20,
                        'qty_m' => 50,
                        'qty_l' => 45,
                        'qty_xl' => 25,
                        'qty_xxl' => 10,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 150,
                        'tarif_borongan_pokok' => 22000,
                        'tarif_bonus_lembur' => 4000,
                        'catatan_item' => 'Penguatan saku bar-tack dan pinggang karet samping.',
                    ],
                ],
            ],
            [
                'kode_pesanan' => 'SPK-2026-0005',
                'pelanggan_kode' => 'INST-2026-0005',
                'tanggal_pesanan' => now()->subDays(28)->toDateString(),
                'deadline_produksi' => now()->subDays(4)->toDateString(),
                'metode_penyerahan' => 'kirim_instansi',
                'status_pesanan' => 'dikirim',
                'tahap_produksi' => 'terkirim',
                'progres_persen' => 100,
                'catatan' => 'Seragam hari Jumat & event operasional Bank BPD DIY Cabang Bantul.',
                'catatan_revisi' => null,
                'items' => [
                    [
                        'produk_kode' => 'PRD-006',
                        'nama_item' => 'Polo Shirt Lacoste CVC Bordir Komputer',
                        'bahan_kain' => 'Lacoste CVC 24s Royal Blue',
                        'kategori_jahit' => 'Tailoring Standar',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 12,
                        'qty_m' => 30,
                        'qty_l' => 36,
                        'qty_xl' => 18,
                        'qty_xxl' => 4,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 100,
                        'tarif_borongan_pokok' => 18000,
                        'tarif_bonus_lembur' => 3500,
                        'catatan_item' => 'Kerah putih list navy, bordir HD logo bank dada kiri.',
                    ],
                ],
            ],
        ];

        foreach ($orders as $orderData) {
            $pelanggan = $pelanggans->get($orderData['pelanggan_kode']) ?? $pelanggans->first();

            $pesanan = Pesanan::updateOrCreate(
                ['kode_pesanan' => $orderData['kode_pesanan']],
                [
                    'pelanggan_id' => $pelanggan->id,
                    'tanggal_pesanan' => $orderData['tanggal_pesanan'],
                    'deadline_produksi' => $orderData['deadline_produksi'],
                    'metode_penyerahan' => $orderData['metode_penyerahan'],
                    'alamat_pengiriman' => $pelanggan->alamat,
                    'status_pesanan' => $orderData['status_pesanan'],
                    'tahap_produksi' => $orderData['tahap_produksi'],
                    'progres_persen' => $orderData['progres_persen'],
                    'catatan' => $orderData['catatan'],
                    'catatan_revisi' => $orderData['catatan_revisi'],
                    'created_by' => $admin?->id,
                ]
            );

            // Hindari duplikasi detail saat seeder dijalankan ulang
            if ($pesanan->detailPesanans()->count() === 0) {
                foreach ($orderData['items'] as $itemData) {
                    $produk = $produks->get($itemData['produk_kode']) ?? $produks->first();

                    DetailPesanan::create([
                        'pesanan_id' => $pesanan->id,
                        'katalog_produk_id' => $produk->id,
                        'nama_item' => $itemData['nama_item'],
                        'bahan_kain' => $itemData['bahan_kain'],
                        'kategori_jahit' => $itemData['kategori_jahit'],
                        'metode_ukur' => $itemData['metode_ukur'],
                        'qty_s' => $itemData['qty_s'],
                        'qty_m' => $itemData['qty_m'],
                        'qty_l' => $itemData['qty_l'],
                        'qty_xl' => $itemData['qty_xl'],
                        'qty_xxl' => $itemData['qty_xxl'],
                        'qty_custom' => $itemData['qty_custom'],
                        'jumlah_pesanan' => $itemData['jumlah_pesanan'],
                        'tarif_borongan_pokok' => $itemData['tarif_borongan_pokok'],
                        'tarif_bonus_lembur' => $itemData['tarif_bonus_lembur'],
                        'catatan_item' => $itemData['catatan_item'],
                    ]);
                }
            }
        }
    }
}
