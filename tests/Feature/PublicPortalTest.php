<?php

namespace Tests\Feature;

use App\Mail\KonsultasiProduksiMail;
use App\Models\DataPengukuran;
use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use App\Models\Pelanggan;
use App\Models\PesanKonsultasi;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    private function seedKatalogSample(): array
    {
        $katKemeja = KategoriProduk::create([
            'nama_kategori' => 'Kemeja Korporat',
            'jenis_item' => 'produk',
            'urutan_tampil' => 1,
            'status_aktif' => 'aktif',
        ]);

        $katWearpack = KategoriProduk::create([
            'nama_kategori' => 'Wearpack Safety',
            'jenis_item' => 'produk',
            'urutan_tampil' => 2,
            'status_aktif' => 'aktif',
        ]);

        $katKain = KategoriProduk::create([
            'nama_kategori' => 'Kain Drill',
            'jenis_item' => 'material_kain',
            'urutan_tampil' => 1,
            'status_aktif' => 'aktif',
        ]);

        $produkPublik = KatalogProduk::create([
            'kode_produk' => 'PRD-001',
            'jenis_item' => 'produk',
            'kategori_produk_id' => $katKemeja->id,
            'nama_produk' => 'Kemeja PDH Eksekutif Dinas',
            'kategori' => $katKemeja->nama_kategori,
            'deskripsi_spesifikasi' => 'Kemeja dinas bahan sejuk dan rapi.',
            'rekomendasi_bahan' => 'Taipan Tropical',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 12,
            'urutan_tampil' => 1,
            'tampil_publik' => true,
            'status_aktif' => 'aktif',
        ]);

        $produkPrivat = KatalogProduk::create([
            'kode_produk' => 'PRD-002',
            'jenis_item' => 'produk',
            'kategori_produk_id' => $katWearpack->id,
            'nama_produk' => 'Produk Rahasia Internal Draft',
            'kategori' => $katWearpack->nama_kategori,
            'deskripsi_spesifikasi' => 'Tidak boleh tampil di portal publik.',
            'harga_mulai_dari' => 200000,
            'min_order_pcs' => 12,
            'urutan_tampil' => 2,
            'tampil_publik' => false,
            'status_aktif' => 'aktif',
        ]);

        $kainPublik = KatalogProduk::create([
            'kode_produk' => 'KAI-001',
            'jenis_item' => 'material_kain',
            'kategori_produk_id' => $katKain->id,
            'nama_produk' => 'American Drill 1919',
            'kategori' => $katKain->nama_kategori,
            'deskripsi_spesifikasi' => 'Kain anyaman diagonal kokoh untuk seragam kerja.',
            'harga_mulai_dari' => 0,
            'min_order_pcs' => 12,
            'urutan_tampil' => 1,
            'tampil_publik' => true,
            'status_aktif' => 'aktif',
        ]);

        return compact('katKemeja', 'katWearpack', 'katKain', 'produkPublik', 'produkPrivat', 'kainPublik');
    }

    private function seedOrderWithProduction(): array
    {
        $seededKatalog = $this->seedKatalogSample();

        $pelanggan = Pelanggan::create([
            'kode_instansi' => 'INST-2026-0001',
            'nama_instansi' => 'Dinas Perhubungan Kulon Progo',
            'kategori' => 'Dinas / Pemda',
            'wilayah' => 'Kulon Progo, D.I. Yogyakarta',
            'alamat' => 'Jl. Pengasih No. 12, Kulon Progo',
            'nama_kontak_person' => 'Budi Santoso',
            'jabatan_pic' => 'Kepala Subbag Umum',
            'no_hp_wa' => '081234567890',
            'email' => 'pic.dishub@kulonprogo.go.id',
            'estimasi_anggota' => 60,
            'status_aktif' => 'aktif',
        ]);

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0101',
            'pelanggan_id' => $pelanggan->id,
            'tanggal_pesanan' => now()->subDays(5)->toDateString(),
            'deadline_produksi' => now()->addDays(10)->toDateString(),
            'metode_penyerahan' => 'kirim_instansi',
            'alamat_pengiriman' => 'Jl. Pengasih No. 12, Kulon Progo',
            'status_pesanan' => 'dalam_proses',
            'tahap_produksi' => 'jahit_perakitan',
            'progres_persen' => 45,
        ]);

        $detail = DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'katalog_produk_id' => $seededKatalog['produkPublik']->id,
            'nama_item' => 'Kemeja PDH Lapangan',
            'bahan_kain' => 'American Drill 1919',
            'kategori_jahit' => 'Konveksi Reguler',
            'metode_ukur' => 'size_matrix',
            'qty_s' => 10,
            'qty_m' => 20,
            'qty_l' => 20,
            'qty_xl' => 10,
            'qty_xxl' => 0,
            'qty_custom' => 0,
            'jumlah_pesanan' => 60,
            'tarif_borongan_pokok' => 27500,
            'tarif_bonus_lembur' => 8500,
        ]);

        DataPengukuran::create([
            'detail_pesanan_id' => $detail->id,
            'nama_pemakai' => 'Rahasia Pemakai Individu',
            'lingkar_pinggang' => 84.5,
            'lingkar_bahu' => 45.0,
            'lebar_dada' => 52.0,
            'panjang_badan' => 71.0,
            'panjang_lengan' => 60.5,
            'catatan_khusus' => 'Ukuran sensitif internal',
        ]);

        $cuttingWorker = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Slamet Rahasia Cutting',
            'no_hp' => '081200001111',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => now()->subYear()->toDateString(),
        ]);

        $sewingWorker = Karyawan::create([
            'nomor_identitas' => 'KRY-002',
            'nama_lengkap' => 'Siti Rahasia Penjahit',
            'no_hp' => '081200002222',
            'bagian' => 'Penjahit',
            'status' => 'aktif',
            'tanggal_masuk' => now()->subYear()->toDateString(),
        ]);

        TargetProduksi::create([
            'karyawan_id' => $cuttingWorker->id,
            'detail_pesanan_id' => $detail->id,
            'tanggal_produksi' => now()->subDays(3)->toDateString(),
            'target_pcs' => 60,
            'realisasi_target_pcs' => 60,
            'pcs_tambahan_lembur' => 0,
        ]);

        TargetProduksi::create([
            'karyawan_id' => $sewingWorker->id,
            'detail_pesanan_id' => $detail->id,
            'tanggal_produksi' => now()->subDay()->toDateString(),
            'target_pcs' => 30,
            'realisasi_target_pcs' => 30,
            'pcs_tambahan_lembur' => 0,
        ]);

        return compact('pelanggan', 'pesanan', 'detail', 'cuttingWorker', 'sewingWorker');
    }

    public function test_beranda_publik_dapat_diakses_tanpa_login_dan_menampilkan_katalog_publik(): void
    {
        $this->seedKatalogSample();

        $response = $this->get(route('public.home'));

        $response->assertOk()
            ->assertSee('CV Prasty Mandiri')
            ->assertSee('Kemeja PDH Eksekutif Dinas')
            ->assertSee('American Drill 1919')
            ->assertSee('Nanggulan, Kulon Progo')
            ->assertSee('Kemeja Korporat')
            ->assertDontSee('Produk Rahasia Internal Draft')
            ->assertDontSee('What Our Clients Say')
            ->assertDontSee('Bambang S.')
            ->assertDontSee('Tentang Kami')
            ->assertDontSee('>Layanan<', false);
    }

    public function test_navbar_publik_menyesuaikan_tautan_portal_saat_admin_login(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin_publik_test',
            'role' => 'admin',
        ]);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Masuk Portal Admin');

        $this->actingAs($admin)
            ->get(route('public.home'))
            ->assertOk()
            ->assertSee('Buka Dashboard Internal');
    }

    public function test_halaman_katalog_publik_dinamis_dan_filter_kategori_bekerja(): void
    {
        $this->seedKatalogSample();

        $this->get(route('public.katalog'))
            ->assertOk()
            ->assertSee('Kemeja PDH Eksekutif Dinas')
            ->assertSee('American Drill 1919')
            ->assertSee('Taipan Tropical')
            ->assertSee('Minta Penawaran Model Ini')
            ->assertDontSee('Color Fastness')
            ->assertDontSee('Produk Rahasia Internal Draft');

        $this->get(route('public.katalog', ['kategori' => 'Kemeja Korporat']))
            ->assertOk()
            ->assertSee('Kemeja PDH Eksekutif Dinas');

        $this->get(route('public.katalog', ['kategori' => 'Wearpack Safety']))
            ->assertOk()
            ->assertDontSee('Kemeja PDH Eksekutif Dinas');
    }

    public function test_halaman_portofolio_menampilkan_proyek_dan_rekam_jejak_selesai_tanpa_kebocoran_data(): void
    {
        $seededKatalog = $this->seedKatalogSample();

        $pelanggan = Pelanggan::create([
            'kode_instansi' => 'INST-2026-0099',
            'nama_instansi' => 'PT Mitra Rahasia Yogyakarta',
            'kategori' => 'Swasta',
            'wilayah' => 'Sleman, D.I. Yogyakarta',
            'alamat' => 'Jl. Kaliurang KM 10',
            'nama_kontak_person' => 'Rina Privat',
            'no_hp_wa' => '081999888777',
            'email' => 'rina.privat@mitra.co.id',
            'estimasi_anggota' => 40,
            'status_aktif' => 'aktif',
        ]);

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0099',
            'pelanggan_id' => $pelanggan->id,
            'tanggal_pesanan' => now()->subDays(20)->toDateString(),
            'deadline_produksi' => now()->subDays(2)->toDateString(),
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => 'selesai',
            'tahap_produksi' => 'siap_kirim',
            'progres_persen' => 100,
        ]);

        DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'katalog_produk_id' => $seededKatalog['produkPublik']->id,
            'nama_item' => 'Wearpack K3 Tambang',
            'bahan_kain' => 'Japan Drill Original',
            'kategori_jahit' => 'Heavy-Duty Safety',
            'metode_ukur' => 'size_matrix',
            'qty_l' => 40,
            'jumlah_pesanan' => 40,
            'tarif_borongan_pokok' => 42000,
            'tarif_bonus_lembur' => 10000,
        ]);

        $this->get(route('public.portofolio'))
            ->assertOk()
            ->assertSee('Wearpack K3 Tambang')
            ->assertSee('Sleman, D.I. Yogyakarta')
            ->assertDontSee('081999888777')
            ->assertDontSee('rina.privat@mitra.co.id')
            ->assertDontSee('42.000');

        $this->get(route('public.portofolio', ['kategori' => 'wearpack-k3']))
            ->assertOk()
            ->assertSee('Wearpack Safety Heavy-Duty');

        $this->get(route('public.portofolio', ['kategori' => 'tidak-valid']))
            ->assertOk()
            ->assertSee('6 PROYEK PILIHAN');
    }

    public function test_lacak_pesanan_menampilkan_progres_5_divisi_tanpa_membocorkan_data_internal(): void
    {
        $this->seedOrderWithProduction();

        // Kondisi awal sebelum pencarian
        $this->get(route('public.lacak'))
            ->assertOk()
            ->assertSee('Di Mana Menemukan Nomor SPK Anda?')
            ->assertDontSee('Mode Simulasi Aktif');

        // SPK tidak ditemukan
        $this->get(route('public.lacak', ['kode' => 'SPK-9999-9999']))
            ->assertOk()
            ->assertSee('Tidak Ditemukan');

        // SPK valid (dengan awalan # & huruf kecil — harus dinormalisasi)
        $response = $this->get(route('public.lacak', ['kode' => '#spk-2026-0101']));

        $response->assertOk()
            ->assertSee('#SPK-2026-0101')
            ->assertSee('Dinas Perhubungan Kulon Progo')
            ->assertSee('Kemeja PDH Lapangan')
            ->assertSee('Pola &amp; Pemotongan Kain (Cutting)', false)
            ->assertSee('Perakitan Jahit &amp; Obras (Penjahit)', false)
            ->assertSee('60 / 60 pcs')
            ->assertSee('30 / 60 pcs')
            ->assertSee('100% SELESAI')
            ->assertSee('50% BERJALAN')
            // Wajib tidak membocorkan data sensitif internal
            ->assertDontSee('081234567890')
            ->assertDontSee('pic.dishub@kulonprogo.go.id')
            ->assertDontSee('Slamet Rahasia Cutting')
            ->assertDontSee('Siti Rahasia Penjahit')
            ->assertDontSee('Rahasia Pemakai Individu')
            ->assertDontSee('27.500')
            ->assertDontSee('27500');
    }

    public function test_lacak_pesanan_verifikasi_opsional_pic_opsi_a(): void
    {
        $this->seedOrderWithProduction();

        // Cocok menggunakan format WA 62...
        $this->get(route('public.lacak', [
            'kode' => 'SPK-2026-0101',
            'kontak' => '6281234567890',
        ]))
            ->assertOk()
            ->assertSee('Terverifikasi PIC')
            ->assertSee('Detail Penyerahan Pesanan')
            ->assertSee('Budi Santoso');

        // Cocok menggunakan Email (case-insensitive)
        $this->get(route('public.lacak', [
            'kode' => 'SPK-2026-0101',
            'kontak' => 'PIC.DISHUB@KULONPROGO.GO.ID',
        ]))
            ->assertOk()
            ->assertSee('Terverifikasi PIC');

        // Tidak cocok -> tampilkan peringatan dan jangan bocorkan kontak/detail PIC asli
        $this->get(route('public.lacak', [
            'kode' => 'SPK-2026-0101',
            'kontak' => 'salah@instansi.id',
        ]))
            ->assertOk()
            ->assertSee('tidak cocok dengan PIC terdaftar')
            ->assertDontSee('Detail Penyerahan Pesanan')
            ->assertDontSee('081234567890')
            ->assertDontSee('pic.dishub@kulonprogo.go.id');
    }

    public function test_halaman_hubungi_kami_dan_submit_formulir_konsultasi_berhasil(): void
    {
        Mail::fake();
        $this->seedKatalogSample();

        $this->get(route('public.kontak', ['produk' => 'Kemeja PDH Eksekutif Dinas']))
            ->assertOk()
            ->assertSee('Formulir Konsultasi Produksi')
            ->assertSee('Kemeja Korporat')
            ->assertSee('Nanggulan, Kulon Progo')
            ->assertSee('Kemeja PDH Eksekutif Dinas');

        $response = $this->post(route('public.kontak.store'), [
            'nama_lengkap' => 'Andi Pratama',
            'nama_instansi' => 'RSUD Wates Kulon Progo',
            'no_whatsapp' => '0812-3456-7890',
            'email' => 'pengadaan@rsudwates.go.id',
            'kategori_produk' => 'Kemeja Korporat',
            'estimasi_jumlah' => 48,
            'pesan_spesifikasi' => 'Seragam PDH staf administrasi bahan Taipan Tropical lengan pendek bordir logo.',
        ]);

        $response->assertRedirect(route('public.kontak') . '#formulir-konsultasi')
            ->assertSessionHas('konsultasi_success');

        $this->assertDatabaseHas('pesan_konsultasis', [
            'nama_lengkap' => 'Andi Pratama',
            'nama_instansi' => 'RSUD Wates Kulon Progo',
            'no_whatsapp' => '081234567890',
            'email' => 'pengadaan@rsudwates.go.id',
            'estimasi_jumlah' => 48,
            'status' => 'baru',
        ]);

        $saved = PesanKonsultasi::first();
        $this->assertNotNull($saved);
        $this->assertMatchesRegularExpression('/^KSL-\d{4}-0001$/', $saved->kode_konsultasi);

        Mail::assertSent(KonsultasiProduksiMail::class);
    }

    public function test_validasi_formulir_konsultasi_menolak_wa_tidak_valid_dan_kuantitas_kurang_dari_12(): void
    {
        $response = $this->from(route('public.kontak'))->post(route('public.kontak.store'), [
            'nama_lengkap' => 'AB',
            'nama_instansi' => '',
            'no_whatsapp' => '0812345', // < 11 digit
            'email' => 'bukan-email',
            'kategori_produk' => '',
            'estimasi_jumlah' => 10, // < 12 pcs (aturan minimal 1 lusin SRS)
            'pesan_spesifikasi' => 'Terlalu singkat',
        ]);

        $response->assertRedirect(route('public.kontak'))
            ->assertSessionHasErrors([
                'nama_lengkap',
                'nama_instansi',
                'no_whatsapp',
                'email',
                'kategori_produk',
                'estimasi_jumlah',
            ]);

        $this->assertDatabaseCount('pesan_konsultasis', 0);
    }

    public function test_rute_internal_dan_ai_assistant_tetap_terkunci_untuk_tamu_publik(): void
    {
        $privateRoutes = [
            '/dashboard',
            '/karyawan',
            '/pelanggan',
            '/katalog-produk',
            '/kategori-produk',
            '/pesanan',
            '/pengukuran',
            '/produksi',
            '/penggajian',
            '/laporan',
            '/ai-assistant',
            '/ai-assistant/status',
        ];

        foreach ($privateRoutes as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }

        $this->post('/ai-assistant/chat', ['message' => 'test'])
            ->assertRedirect(route('login'));
    }
}
