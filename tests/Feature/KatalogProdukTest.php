<?php

namespace Tests\Feature;

use App\Models\KatalogProduk;
use App\Models\User;
use Database\Seeders\KategoriProdukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KatalogProdukTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KategoriProdukSeeder::class);

        $this->admin = User::create([
            'username' => 'admin',
            'name' => 'Administrator CV Prasty Mandiri',
            'email' => 'admin@prastymandiri.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);
    }

    private function createSampleProduk(array $overrides = []): KatalogProduk
    {
        return KatalogProduk::create(array_merge([
            'kode_produk' => 'PRD-001',
            'jenis_item' => 'produk',
            'nama_produk' => 'Seragam Pabrik Operasional',
            'kategori' => 'Seragam Pabrik',
            'label_seri' => 'Kategori Manufaktur',
            'badge_unggulan' => 'Reinforced Seams',
            'deskripsi_spesifikasi' => 'Seragam kerja industri ergonomis standar K3.',
            'rekomendasi_bahan' => 'American Drill 1919, Japan Drill',
            'karakteristik_fisik' => 'Tahan abrasi dan breathable',
            'cocok_untuk' => 'Pabrik manufaktur dan pergudangan',
            'opsi_kustomisasi' => 'Bordir logo dan reflektor 3M',
            'harga_mulai_dari' => 135000,
            'min_order_pcs' => 12,
            'foto_produk' => null,
            'urutan_tampil' => 1,
            'tampil_publik' => true,
            'status_aktif' => 'aktif',
        ], $overrides));
    }

    private function fakePngImage(string $name = 'sample.png'): UploadedFile
    {
        // Valid 1x1 PNG binary agar lulus validasi image/mimes tanpa ketergantungan ekstensi PHP GD
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $pngBinary);
    }

    public function test_guest_cannot_access_katalog_produk_page(): void
    {
        $this->get('/katalog-produk')
            ->assertRedirect('/login');
    }

    public function test_admin_can_view_and_filter_katalog_produk_directory(): void
    {
        $this->createSampleProduk([
            'kode_produk' => 'PRD-001',
            'nama_produk' => 'Seragam Pabrik Operasional',
            'jenis_item' => 'produk',
            'kategori' => 'Seragam Pabrik',
            'status_aktif' => 'aktif',
        ]);

        $this->createSampleProduk([
            'kode_produk' => 'KAI-001',
            'nama_produk' => 'Taipan Tropical Premium',
            'jenis_item' => 'material_kain',
            'kategori' => 'Material Kain',
            'harga_mulai_dari' => 0,
            'status_aktif' => 'non-aktif',
        ]);

        $this->actingAs($this->admin)
            ->get('/katalog-produk')
            ->assertStatus(200)
            ->assertSee('Seragam Pabrik Operasional')
            ->assertSee('Taipan Tropical Premium');

        $this->actingAs($this->admin)
            ->get('/katalog-produk?jenis_item=material_kain')
            ->assertStatus(200)
            ->assertSee('Taipan Tropical Premium')
            ->assertDontSee('Seragam Pabrik Operasional');

        $this->actingAs($this->admin)
            ->get('/katalog-produk?q=Taipan&status=non-aktif')
            ->assertStatus(200)
            ->assertSee('Taipan Tropical Premium')
            ->assertDontSee('Seragam Pabrik Operasional');
    }

    public function test_admin_can_create_produk_with_photo_upload_and_auto_code(): void
    {
        Storage::fake('public');

        $foto = $this->fakePngImage('kemeja-pdl.png');

        $response = $this->actingAs($this->admin)
            ->post('/katalog-produk', [
                'jenis_item' => 'produk',
                'kategori' => 'Kemeja Korporat',
                'nama_produk' => 'Kemeja PDH Dinas Instansi',
                'kode_produk' => '',
                'label_seri' => 'Corporate & Staff',
                'badge_unggulan' => 'Wrinkle-Resistant',
                'deskripsi_spesifikasi' => 'Kemeja dinas harian potongan slim-comfort.',
                'rekomendasi_bahan' => 'Taipan Tropical, Oxford',
                'harga_mulai_dari' => 145000,
                'min_order_pcs' => 24,
                'urutan_tampil' => 2,
                'tampil_publik' => '1',
                'status_aktif' => 'aktif',
                'foto_produk' => $foto,
            ]);

        $response->assertRedirect('/katalog-produk');

        $this->assertDatabaseHas('katalog_produks', [
            'kode_produk' => 'PRD-001',
            'nama_produk' => 'Kemeja PDH Dinas Instansi',
            'kategori' => 'Kemeja Korporat',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 24,
            'tampil_publik' => 1,
            'status_aktif' => 'aktif',
        ]);

        $produk = KatalogProduk::where('kode_produk', 'PRD-001')->first();

        $this->assertNotNull($produk);
        $this->assertNotNull($produk->foto_produk);
        Storage::disk('public')->assertExists($produk->foto_produk);
    }

    public function test_create_produk_rejects_invalid_input_and_min_order_below_12(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/katalog-produk', [
                'jenis_item' => 'bukan_jenis',
                'kategori' => 'Kategori Asal',
                'nama_produk' => '',
                'deskripsi_spesifikasi' => '',
                'harga_mulai_dari' => -10000,
                'min_order_pcs' => 5,
                'status_aktif' => 'salah',
            ]);

        $response->assertSessionHasErrors([
            'jenis_item',
            'kategori',
            'nama_produk',
            'deskripsi_spesifikasi',
            'harga_mulai_dari',
            'min_order_pcs',
            'status_aktif',
        ]);

        $this->assertDatabaseCount('katalog_produks', 0);
    }

    public function test_create_produk_rejects_duplicate_kode_produk(): void
    {
        $this->createSampleProduk(['kode_produk' => 'PRD-001']);

        $response = $this->actingAs($this->admin)
            ->post('/katalog-produk', [
                'kode_produk' => 'PRD-001',
                'jenis_item' => 'produk',
                'kategori' => 'Seragam Pabrik',
                'nama_produk' => 'Produk Duplikat',
                'deskripsi_spesifikasi' => 'Deskripsi produk duplikat.',
                'harga_mulai_dari' => 120000,
                'min_order_pcs' => 12,
                'tampil_publik' => '1',
                'status_aktif' => 'aktif',
            ]);

        $response->assertSessionHasErrors('kode_produk');
        $this->assertDatabaseCount('katalog_produks', 1);
    }

    public function test_admin_can_update_produk_and_replace_photo(): void
    {
        Storage::fake('public');

        $pathFotoLama = $this->fakePngImage('foto-lama.png')->store('katalog-produk', 'public');

        $produk = $this->createSampleProduk([
            'kode_produk' => 'PRD-003',
            'foto_produk' => $pathFotoLama,
        ]);

        Storage::disk('public')->assertExists($pathFotoLama);

        $fotoBaru = $this->fakePngImage('foto-baru.png');

        $response = $this->actingAs($this->admin)
            ->put("/katalog-produk/{$produk->id}", [
                'kode_produk' => 'PRD-003',
                'jenis_item' => 'produk',
                'kategori' => 'Jaket & Windbreaker',
                'nama_produk' => 'Jaket Lapangan Waterproof',
                'deskripsi_spesifikasi' => 'Jaket lapangan tahan angin dan gerimis.',
                'harga_mulai_dari' => 195000,
                'min_order_pcs' => 18,
                'urutan_tampil' => 3,
                'tampil_publik' => '0',
                'status_aktif' => 'aktif',
                'foto_produk' => $fotoBaru,
            ]);

        $response->assertRedirect('/katalog-produk');

        $produk->refresh();

        $this->assertDatabaseHas('katalog_produks', [
            'id' => $produk->id,
            'kode_produk' => 'PRD-003',
            'nama_produk' => 'Jaket Lapangan Waterproof',
            'kategori' => 'Jaket & Windbreaker',
            'harga_mulai_dari' => 195000,
            'min_order_pcs' => 18,
            'tampil_publik' => 0,
        ]);

        $this->assertNotNull($produk->foto_produk);
        $this->assertNotEquals($pathFotoLama, $produk->foto_produk);

        Storage::disk('public')->assertExists($produk->foto_produk);
        Storage::disk('public')->assertMissing($pathFotoLama);
    }

    public function test_update_produk_allows_own_kode_but_rejects_duplicate(): void
    {
        $p1 = $this->createSampleProduk([
            'kode_produk' => 'PRD-004',
            'nama_produk' => 'Celana Kerja Industri',
            'kategori' => 'Celana Kerja',
        ]);

        $p2 = $this->createSampleProduk([
            'kode_produk' => 'PRD-005',
            'nama_produk' => 'Wearpack Safety K3',
            'kategori' => 'Wearpack Safety',
        ]);

        // Update dengan kode sendiri berhasil
        $this->actingAs($this->admin)
            ->put("/katalog-produk/{$p1->id}", [
                'kode_produk' => 'PRD-004',
                'jenis_item' => 'produk',
                'kategori' => 'Celana Kerja',
                'nama_produk' => 'Celana Kerja Chino Update',
                'deskripsi_spesifikasi' => 'Celana kerja dengan gusset ergonomis.',
                'harga_mulai_dari' => 130000,
                'min_order_pcs' => 12,
                'tampil_publik' => '1',
                'status_aktif' => 'aktif',
            ])
            ->assertRedirect('/katalog-produk');

        $this->assertDatabaseHas('katalog_produks', [
            'id' => $p1->id,
            'nama_produk' => 'Celana Kerja Chino Update',
        ]);

        // Update memakai kode milik item lain ditolak
        $this->actingAs($this->admin)
            ->put("/katalog-produk/{$p1->id}", [
                'kode_produk' => 'PRD-005',
                'jenis_item' => 'produk',
                'kategori' => 'Celana Kerja',
                'nama_produk' => 'Celana Kerja Duplikat',
                'deskripsi_spesifikasi' => 'Deskripsi uji duplikat.',
                'harga_mulai_dari' => 130000,
                'min_order_pcs' => 12,
                'tampil_publik' => '1',
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasErrors('kode_produk');

        $this->assertDatabaseHas('katalog_produks', [
            'id' => $p2->id,
            'kode_produk' => 'PRD-005',
        ]);
    }

    public function test_admin_can_delete_produk_with_and_without_photo(): void
    {
        Storage::fake('public');

        $pathFoto = $this->fakePngImage('polo-hapus.png')->store('katalog-produk', 'public');

        $denganFoto = $this->createSampleProduk([
            'kode_produk' => 'PRD-006',
            'nama_produk' => 'Polo Shirt Korporat',
            'kategori' => 'Polo Shirt',
            'foto_produk' => $pathFoto,
        ]);

        $tanpaFoto = $this->createSampleProduk([
            'kode_produk' => 'KAI-002',
            'jenis_item' => 'material_kain',
            'nama_produk' => 'Oxford Yarn-Dyed',
            'kategori' => 'Material Kain',
            'foto_produk' => null,
        ]);

        $this->actingAs($this->admin)
            ->delete("/katalog-produk/{$denganFoto->id}")
            ->assertRedirect('/katalog-produk');

        $this->assertDatabaseMissing('katalog_produks', ['id' => $denganFoto->id]);
        Storage::disk('public')->assertMissing($pathFoto);

        $this->actingAs($this->admin)
            ->delete("/katalog-produk/{$tanpaFoto->id}")
            ->assertRedirect('/katalog-produk');

        $this->assertDatabaseMissing('katalog_produks', ['id' => $tanpaFoto->id]);
    }

    public function test_admin_can_run_bulk_actions_on_katalog_produk(): void
    {
        Storage::fake('public');

        $pathFoto = $this->fakePngImage('bulk-item.png')->store('katalog-produk', 'public');

        $p1 = $this->createSampleProduk([
            'kode_produk' => 'PRD-010',
            'nama_produk' => 'Item Bulk 1',
            'status_aktif' => 'aktif',
            'foto_produk' => $pathFoto,
        ]);

        $p2 = $this->createSampleProduk([
            'kode_produk' => 'PRD-011',
            'nama_produk' => 'Item Bulk 2',
            'status_aktif' => 'aktif',
        ]);

        $this->actingAs($this->admin)
            ->post('/katalog-produk/bulk-action', [
                'action' => 'deactivate',
                'ids' => [$p1->id, $p2->id],
            ])
            ->assertRedirect('/katalog-produk');

        $this->assertDatabaseHas('katalog_produks', ['id' => $p1->id, 'status_aktif' => 'non-aktif']);
        $this->assertDatabaseHas('katalog_produks', ['id' => $p2->id, 'status_aktif' => 'non-aktif']);

        $this->actingAs($this->admin)
            ->post('/katalog-produk/bulk-action', [
                'action' => 'activate',
                'ids' => [$p1->id],
            ])
            ->assertRedirect('/katalog-produk');

        $this->assertDatabaseHas('katalog_produks', ['id' => $p1->id, 'status_aktif' => 'aktif']);

        $this->actingAs($this->admin)
            ->post('/katalog-produk/bulk-action', [
                'action' => 'delete',
                'ids' => [$p1->id, $p2->id],
            ])
            ->assertRedirect('/katalog-produk');

        $this->assertDatabaseCount('katalog_produks', 0);
        Storage::disk('public')->assertMissing($pathFoto);
    }
}
