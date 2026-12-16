<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PesananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Pelanggan $pelangganAktif;

    private Pelanggan $pelangganNonAktif;

    private KatalogProduk $produkKemeja;

    private KatalogProduk $produkCelana;

    private KatalogProduk $produkNonAktif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin',
            'name' => 'Administrator CV Prasty Mandiri',
            'email' => 'admin@prastymandiri.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        $this->pelangganAktif = Pelanggan::create([
            'kode_instansi' => 'INST-2026-0001',
            'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
            'kategori' => 'Dinas / Pemda',
            'alamat' => 'Jl. Babarsari No. 34, Sleman, DIY',
            'nama_kontak_person' => 'Bambang Setyawan',
            'no_hp_wa' => '081234567890',
            'estimasi_anggota' => 120,
            'status_aktif' => 'aktif',
        ]);

        $this->pelangganNonAktif = Pelanggan::create([
            'kode_instansi' => 'INST-2026-0002',
            'nama_instansi' => 'Instansi Nonaktif Lama',
            'kategori' => 'Swasta',
            'alamat' => 'Jl. Malioboro No. 1, Yogyakarta',
            'nama_kontak_person' => 'Siti Aminah',
            'no_hp_wa' => '081298765432',
            'estimasi_anggota' => 50,
            'status_aktif' => 'non-aktif',
        ]);

        $this->produkKemeja = KatalogProduk::create([
            'kode_produk' => 'PRD-001',
            'jenis_item' => 'produk',
            'nama_produk' => 'Kemeja PDH Korporat',
            'kategori' => 'Kemeja Korporat',
            'deskripsi_spesifikasi' => 'Kemeja dinas harian potongan slim-comfort.',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 12,
            'tampil_publik' => true,
            'status_aktif' => 'aktif',
        ]);

        $this->produkCelana = KatalogProduk::create([
            'kode_produk' => 'PRD-002',
            'jenis_item' => 'produk',
            'nama_produk' => 'Celana Kerja Industri',
            'kategori' => 'Celana Kerja',
            'deskripsi_spesifikasi' => 'Celana kerja ergonomis penguatan bar-tack.',
            'harga_mulai_dari' => 125000,
            'min_order_pcs' => 12,
            'tampil_publik' => true,
            'status_aktif' => 'aktif',
        ]);

        $this->produkNonAktif = KatalogProduk::create([
            'kode_produk' => 'PRD-003',
            'jenis_item' => 'produk',
            'nama_produk' => 'Jaket Edisi Lama',
            'kategori' => 'Jaket & Windbreaker',
            'deskripsi_spesifikasi' => 'Model jaket lama tidak diproduksi lagi.',
            'harga_mulai_dari' => 190000,
            'min_order_pcs' => 12,
            'tampil_publik' => false,
            'status_aktif' => 'non-aktif',
        ]);
    }

    private function createSampleOrderWithTwoItems(array $overrides = []): Pesanan
    {
        $pesanan = Pesanan::create(array_merge([
            'pelanggan_id' => $this->pelangganAktif->id,
            'tanggal_pesanan' => '2026-12-10',
            'deadline_produksi' => '2026-12-28',
            'metode_penyerahan' => 'kirim_instansi',
            'alamat_pengiriman' => $this->pelangganAktif->alamat,
            'status_pesanan' => 'dalam_proses',
            'tahap_produksi' => 'jahit_perakitan',
            'progres_persen' => 50,
            'catatan' => 'Bordir logo dada kiri.',
            'created_by' => $this->admin->id,
        ], $overrides));

        $pesanan->detailPesanans()->createMany([
            [
                'katalog_produk_id' => $this->produkKemeja->id,
                'nama_item' => 'Kemeja PDH Pria Lengan Panjang',
                'bahan_kain' => 'Taipan Tropical Navy',
                'kategori_jahit' => 'Tailoring Standar',
                'metode_ukur' => 'size_matrix',
                'qty_s' => 5,
                'qty_m' => 15,
                'qty_l' => 10,
                'qty_xl' => 5,
                'qty_xxl' => 0,
                'qty_custom' => 0,
                'jumlah_pesanan' => 35,
                'tarif_borongan_pokok' => 28000,
                'tarif_bonus_lembur' => 5000,
            ],
            [
                'katalog_produk_id' => $this->produkCelana->id,
                'nama_item' => 'Celana Kerja Dinas',
                'bahan_kain' => 'American Drill 1919',
                'kategori_jahit' => 'Konveksi Reguler',
                'metode_ukur' => 'size_matrix',
                'qty_s' => 4,
                'qty_m' => 10,
                'qty_l' => 6,
                'qty_xl' => 0,
                'qty_xxl' => 0,
                'qty_custom' => 0,
                'jumlah_pesanan' => 20,
                'tarif_borongan_pokok' => 22000,
                'tarif_bonus_lembur' => 4000,
            ],
        ]);

        return $pesanan->load(['pelanggan', 'detailPesanans.katalogProduk']);
    }

    public function test_guest_cannot_access_pesanan_routes(): void
    {
        $this->get('/pesanan')->assertRedirect('/login');
        $this->post('/pesanan', [])->assertRedirect('/login');
    }

    public function test_admin_can_create_multi_item_pesanan_with_auto_kode_spk_and_relations(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/pesanan', [
                'pelanggan_id' => $this->pelangganAktif->id,
                'tanggal_pesanan' => '2026-12-11',
                'deadline_produksi' => '2026-12-30',
                'metode_penyerahan' => 'kirim_instansi',
                'alamat_pengiriman' => '',
                'status_pesanan' => 'dalam_proses',
                'catatan' => 'Bordir monogram resmi instansi.',
                'items' => [
                    [
                        'katalog_produk_id' => $this->produkKemeja->id,
                        'nama_item' => 'Kemeja PDH Pria',
                        'bahan_kain' => 'Taipan Tropical Navy',
                        'kategori_jahit' => 'Tailoring Standar',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 4,
                        'qty_m' => 10,
                        'qty_l' => 6,
                        'qty_xl' => 4,
                        'qty_xxl' => 0,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 24,
                        'tarif_borongan_pokok' => 28000,
                        'tarif_bonus_lembur' => 5000,
                        'catatan_item' => 'Kerah tegak.',
                    ],
                    [
                        'katalog_produk_id' => $this->produkCelana->id,
                        'nama_item' => 'Celana Kerja Custom',
                        'bahan_kain' => 'American Drill',
                        'kategori_jahit' => 'Konveksi Reguler',
                        'metode_ukur' => 'ukur_individu',
                        'qty_s' => 0,
                        'qty_m' => 0,
                        'qty_l' => 0,
                        'qty_xl' => 0,
                        'qty_xxl' => 0,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 16,
                        'tarif_borongan_pokok' => 24000,
                        'tarif_bonus_lembur' => 4500,
                    ],
                ],
            ]);

        $response->assertRedirect('/pesanan');
        $response->assertSessionHas('success');

        $expectedPrefix = 'SPK-' . now()->format('Y') . '-0001';

        $pesanan = Pesanan::with(['pelanggan', 'detailPesanans.katalogProduk'])->first();
        $this->assertNotNull($pesanan);
        $this->assertSame($expectedPrefix, $pesanan->kode_pesanan);
        $this->assertSame($this->pelangganAktif->id, $pesanan->pelanggan_id);
        $this->assertSame($this->pelangganAktif->alamat, $pesanan->alamat_pengiriman);
        $this->assertSame($this->admin->id, $pesanan->created_by);
        $this->assertCount(2, $pesanan->detailPesanans);
        $this->assertSame(40, $pesanan->total_qty);

        // Relasi balik dari Pelanggan & KatalogProduk
        $this->assertTrue($this->pelangganAktif->pesanans()->whereKey($pesanan->id)->exists());
        $this->assertTrue($this->produkKemeja->detailPesanans()->where('pesanan_id', $pesanan->id)->exists());
        $this->assertTrue($this->produkCelana->detailPesanans()->where('pesanan_id', $pesanan->id)->exists());
    }

    public function test_create_pesanan_rejects_below_min_order_12_and_nonaktif_master_data(): void
    {
        // Uji kuantitas < 12 pcs dan tenggat lebih awal dari tanggal pesan
        $response = $this->actingAs($this->admin)
            ->post('/pesanan', [
                'pelanggan_id' => $this->pelangganAktif->id,
                'tanggal_pesanan' => '2026-12-20',
                'deadline_produksi' => '2026-12-10',
                'metode_penyerahan' => 'kirim_instansi',
                'items' => [
                    [
                        'katalog_produk_id' => $this->produkKemeja->id,
                        'nama_item' => 'Kemeja Kurang Kuota',
                        'metode_ukur' => 'size_matrix',
                        'qty_m' => 8,
                        'jumlah_pesanan' => 8,
                        'tarif_borongan_pokok' => 25000,
                        'tarif_bonus_lembur' => 5000,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors([
            'deadline_produksi',
            'items.0.jumlah_pesanan',
        ]);
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertDatabaseCount('detail_pesanans', 0);

        // Uji pelanggan non-aktif & produk non-aktif ditolak saat buat pesanan baru
        $inactiveResponse = $this->actingAs($this->admin)
            ->post('/pesanan', [
                'pelanggan_id' => $this->pelangganNonAktif->id,
                'tanggal_pesanan' => '2026-12-11',
                'deadline_produksi' => '2026-12-25',
                'metode_penyerahan' => 'ambil_workshop',
                'items' => [
                    [
                        'katalog_produk_id' => $this->produkNonAktif->id,
                        'nama_item' => 'Jaket Nonaktif',
                        'metode_ukur' => 'ukur_individu',
                        'jumlah_pesanan' => 15,
                        'tarif_borongan_pokok' => 30000,
                        'tarif_bonus_lembur' => 6000,
                    ],
                ],
            ]);

        $inactiveResponse->assertSessionHasErrors([
            'pelanggan_id',
            'items.0.katalog_produk_id',
        ]);
        $this->assertDatabaseCount('pesanans', 0);
    }

    public function test_admin_can_update_multi_item_pesanan_preserving_existing_detail_ids(): void
    {
        $pesanan = $this->createSampleOrderWithTwoItems();
        [$itemPertama, $itemKedua] = $pesanan->detailPesanans;

        // Pertahankan itemPertama (update in-place), hapus itemKedua, dan tambah 1 item baru
        $response = $this->actingAs($this->admin)
            ->put("/pesanan/{$pesanan->id}", [
                'pelanggan_id' => $this->pelangganAktif->id,
                'tanggal_pesanan' => '2026-12-10',
                'deadline_produksi' => '2026-12-31',
                'metode_penyerahan' => 'ambil_workshop',
                'alamat_pengiriman' => 'Workshop CV Prasty Mandiri',
                'status_pesanan' => 'selesai',
                'tahap_produksi' => 'jahit_perakitan',
                'progres_persen' => 80,
                'catatan' => 'Catatan diperbarui.',
                'catatan_revisi' => 'Penambahan jumlah ukuran M sebanyak 5 pcs.',
                'items' => [
                    [
                        'id' => $itemPertama->id,
                        'katalog_produk_id' => $this->produkKemeja->id,
                        'nama_item' => 'Kemeja PDH Pria Revisi',
                        'bahan_kain' => 'Taipan Tropical Navy',
                        'kategori_jahit' => 'Tailoring Standar',
                        'metode_ukur' => 'size_matrix',
                        'qty_s' => 5,
                        'qty_m' => 20,
                        'qty_l' => 10,
                        'qty_xl' => 5,
                        'qty_xxl' => 0,
                        'qty_custom' => 0,
                        'jumlah_pesanan' => 40,
                        'tarif_borongan_pokok' => 29000,
                        'tarif_bonus_lembur' => 5500,
                    ],
                    [
                        'katalog_produk_id' => $this->produkCelana->id,
                        'nama_item' => 'Celana Tambahan Gelombang 2',
                        'bahan_kain' => 'Japan Drill',
                        'kategori_jahit' => 'Konveksi Reguler',
                        'metode_ukur' => 'ukur_individu',
                        'jumlah_pesanan' => 14,
                        'tarif_borongan_pokok' => 23000,
                        'tarif_bonus_lembur' => 4500,
                    ],
                ],
            ]);

        $response->assertRedirect('/pesanan');
        $pesanan->refresh()->load('detailPesanans');

        // Status selesai otomatis sinkron ke siap_kirim & 100%
        $this->assertSame('selesai', $pesanan->status_pesanan);
        $this->assertSame('siap_kirim', $pesanan->tahap_produksi);
        $this->assertSame(100, $pesanan->progres_persen);
        $this->assertSame('Penambahan jumlah ukuran M sebanyak 5 pcs.', $pesanan->catatan_revisi);

        // ID itemPertama harus tetap utuh (tidak dihapus ulang) agar aman untuk relasi Sprint 6-8
        $this->assertDatabaseHas('detail_pesanans', [
            'id' => $itemPertama->id,
            'pesanan_id' => $pesanan->id,
            'nama_item' => 'Kemeja PDH Pria Revisi',
            'jumlah_pesanan' => 40,
            'tarif_borongan_pokok' => 29000,
        ]);

        // itemKedua terhapus, item baru terbuat -> total 2 item, total qty 54 pcs
        $this->assertDatabaseMissing('detail_pesanans', ['id' => $itemKedua->id]);
        $this->assertCount(2, $pesanan->detailPesanans);
        $this->assertSame(54, $pesanan->total_qty);
    }

    public function test_admin_can_delete_pesanan_and_cascade_delete_details(): void
    {
        $pesanan = $this->createSampleOrderWithTwoItems();

        $this->assertDatabaseCount('detail_pesanans', 2);

        $this->actingAs($this->admin)
            ->delete("/pesanan/{$pesanan->id}")
            ->assertRedirect('/pesanan');

        $this->assertDatabaseMissing('pesanans', ['id' => $pesanan->id]);
        $this->assertDatabaseCount('detail_pesanans', 0);
    }

    public function test_admin_can_run_bulk_actions_on_pesanan(): void
    {
        $p1 = $this->createSampleOrderWithTwoItems(['status_pesanan' => 'pending', 'progres_persen' => 0]);
        $p2 = $this->createSampleOrderWithTwoItems(['status_pesanan' => 'pending', 'progres_persen' => 0]);

        $this->actingAs($this->admin)
            ->post('/pesanan/bulk-action', [
                'action' => 'proses',
                'ids' => [$p1->id, $p2->id],
            ])
            ->assertRedirect('/pesanan');

        $this->assertDatabaseHas('pesanans', ['id' => $p1->id, 'status_pesanan' => 'dalam_proses']);
        $this->assertDatabaseHas('pesanans', ['id' => $p2->id, 'status_pesanan' => 'dalam_proses']);

        $this->actingAs($this->admin)
            ->post('/pesanan/bulk-action', [
                'action' => 'selesai',
                'ids' => [$p1->id],
            ])
            ->assertRedirect('/pesanan');

        $this->assertDatabaseHas('pesanans', [
            'id' => $p1->id,
            'status_pesanan' => 'selesai',
            'tahap_produksi' => 'siap_kirim',
            'progres_persen' => 100,
        ]);

        $this->actingAs($this->admin)
            ->post('/pesanan/bulk-action', [
                'action' => 'delete',
                'ids' => [$p1->id, $p2->id],
            ])
            ->assertRedirect('/pesanan');

        $this->assertDatabaseCount('pesanans', 0);
        $this->assertDatabaseCount('detail_pesanans', 0);
    }

    public function test_admin_can_export_pesanan_csv(): void
    {
        $pesanan = $this->createSampleOrderWithTwoItems();

        $response = $this->actingAs($this->admin)
            ->get('/pesanan/export');

        $response->assertStatus(200);
        $content = $response->streamedContent();
        $this->assertStringContainsString($pesanan->kode_pesanan, $content);
        $this->assertStringContainsString('Dinas Perhubungan Prov. DIY', $content);
        $this->assertStringContainsString('Kemeja PDH Pria Lengan Panjang (35 pcs)', $content);
    }

    public function test_pesanan_auto_generates_sequential_spk_codes(): void
    {
        $p1 = $this->createSampleOrderWithTwoItems();
        $p2 = $this->createSampleOrderWithTwoItems();

        $year = now()->format('Y');
        $this->assertSame("SPK-{$year}-0001", $p1->kode_pesanan);
        $this->assertSame("SPK-{$year}-0002", $p2->kode_pesanan);
        $this->assertSame("SPK-{$year}-0003", Pesanan::generateNextCode());
    }

    public function test_pelanggan_and_katalog_produk_with_existing_orders_are_protected_from_deletion(): void
    {
        $this->createSampleOrderWithTwoItems();

        // Hapus pelanggan yang masih punya pesanan harus ditolak ramah (bukan SQL 500)
        $this->actingAs($this->admin)
            ->delete("/pelanggan/{$this->pelangganAktif->id}")
            ->assertRedirect('/pelanggan')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pelanggans', ['id' => $this->pelangganAktif->id]);

        // Bulk delete pelanggan juga melindungi yang punya pesanan
        $this->actingAs($this->admin)
            ->post('/pelanggan/bulk-action', [
                'action' => 'delete',
                'ids' => [$this->pelangganAktif->id],
            ])
            ->assertRedirect('/pelanggan')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pelanggans', ['id' => $this->pelangganAktif->id]);

        // Hapus item katalog yang sedang dipakai pada detail pesanan harus ditolak ramah
        $this->actingAs($this->admin)
            ->delete("/katalog-produk/{$this->produkKemeja->id}")
            ->assertRedirect('/katalog-produk')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('katalog_produks', ['id' => $this->produkKemeja->id]);

        // Bulk delete katalog juga melindungi yang sedang dipakai
        $this->actingAs($this->admin)
            ->post('/katalog-produk/bulk-action', [
                'action' => 'delete',
                'ids' => [$this->produkKemeja->id],
            ])
            ->assertRedirect('/katalog-produk')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('katalog_produks', ['id' => $this->produkKemeja->id]);
    }

    public function test_dashboard_and_pelanggan_index_display_live_order_integration(): void
    {
        $pesanan = $this->createSampleOrderWithTwoItems();

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('Dinas Perhubungan Prov. DIY')
            ->assertSee('55 Pcs');

        $this->actingAs($this->admin)
            ->get('/pelanggan')
            ->assertStatus(200)
            ->assertSee('data-total-pesanan="1"', false)
            ->assertSee('data-total-produksi="55"', false)
            ->assertSee($pesanan->kode_pesanan);

        $this->actingAs($this->admin)
            ->get('/pengukuran?pesanan_id=' . $pesanan->id)
            ->assertStatus(200)
            ->assertSee('Semua SPK')
            ->assertSee($pesanan->kode_pesanan);
    }
}
