<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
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

        $this->admin = User::create([
            'username' => 'admin',
            'name' => 'Administrator CV Prasty Mandiri',
            'email' => 'admin@prastymandiri.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);
    }

    private function createSampleProduk(array $overrides = []): Produk
    {
        return Produk::create(array_merge([
            'kode_produk' => 'PRD-001',
            'nama_produk' => 'Kemeja Batik Pria',
            'kategori' => 'Pakaian Pria',
            'deskripsi' => 'Kemeja batik pria lengan panjang',
            'harga' => 150000,
            'stok' => 25,
            'foto' => null,
        ], $overrides));
    }

    public function test_guest_cannot_access_katalog_produk_page(): void
    {
        $this->get('/katalog-produk')
            ->assertRedirect('/login');
    }

    public function test_admin_can_view_katalog_produk_directory(): void
    {
        $this->createSampleProduk();

        $response = $this->actingAs($this->admin)
            ->get('/katalog-produk');

        $response->assertStatus(200);
        $response->assertSee('Kemeja Batik Pria');
        $response->assertSee('PRD-001');
        $response->assertSee('Pakaian Pria');
    }

    public function test_admin_can_create_produk_with_photo_upload(): void
    {
        Storage::fake('public');

        $foto = UploadedFile::fake()->image('produk-baru.jpg');

        $response = $this->actingAs($this->admin)
            ->post('/katalog-produk', [
                'kode_produk' => 'PRD-002',
                'nama_produk' => 'Celana Jeans Pria',
                'kategori' => 'Pakaian Pria',
                'deskripsi' => 'Celana jeans pria bahan denim',
                'harga' => 200000,
                'stok' => 30,
                'foto' => $foto,
            ]);

        $response->assertRedirect('/katalog-produk');

        $this->assertDatabaseHas('produks', [
            'kode_produk' => 'PRD-002',
            'nama_produk' => 'Celana Jeans Pria',
            'kategori' => 'Pakaian Pria',
            'harga' => 200000,
            'stok' => 30,
        ]);

        $produk = Produk::where('kode_produk', 'PRD-002')->first();

        $this->assertNotNull($produk->foto);
        Storage::disk('public')->assertExists($produk->foto);
    }

    public function test_create_produk_rejects_invalid_input(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/katalog-produk', [
                'kode_produk' => '',
                'nama_produk' => '',
                'kategori' => '',
                'deskripsi' => 'Produk tidak valid',
                'harga' => -10000,
                'stok' => -5,
            ]);

        $response->assertSessionHasErrors([
            'kode_produk',
            'nama_produk',
            'kategori',
            'harga',
            'stok',
        ]);

        $this->assertDatabaseCount('produks', 0);
    }

    public function test_create_produk_rejects_duplicate_kode_produk(): void
    {
        $this->createSampleProduk([
            'kode_produk' => 'PRD-001',
        ]);

        $response = $this->actingAs($this->admin)
            ->post('/katalog-produk', [
                'kode_produk' => 'PRD-001',
                'nama_produk' => 'Produk Duplikat',
                'kategori' => 'Pakaian Pria',
                'deskripsi' => 'Produk dengan kode yang sama',
                'harga' => 100000,
                'stok' => 10,
            ]);

        $response->assertSessionHasErrors('kode_produk');

        $this->assertDatabaseCount('produks', 1);
    }

    public function test_admin_can_update_produk_with_new_photo(): void
    {
        Storage::fake('public');

        $fotoLama = UploadedFile::fake()->image('foto-lama.jpg');

        $pathFotoLama = $fotoLama->store('produk', 'public');

        $produk = $this->createSampleProduk([
            'kode_produk' => 'PRD-003',
            'foto' => $pathFotoLama,
        ]);

        Storage::disk('public')->assertExists($pathFotoLama);

        $fotoBaru = UploadedFile::fake()->image('foto-baru.jpg');

        $response = $this->actingAs($this->admin)
            ->put("/katalog-produk/{$produk->id}", [
                'kode_produk' => 'PRD-003',
                'nama_produk' => 'Kemeja Batik Modern',
                'kategori' => 'Pakaian Pria',
                'deskripsi' => 'Kemeja batik modern dengan desain terbaru',
                'harga' => 175000,
                'stok' => 40,
                'foto' => $fotoBaru,
            ]);

        $response->assertRedirect('/katalog-produk');

        $produk->refresh();

        $this->assertDatabaseHas('produks', [
            'id' => $produk->id,
            'kode_produk' => 'PRD-003',
            'nama_produk' => 'Kemeja Batik Modern',
            'harga' => 175000,
            'stok' => 40,
        ]);

        $this->assertNotNull($produk->foto);
        $this->assertNotEquals($pathFotoLama, $produk->foto);

        Storage::disk('public')->assertExists($produk->foto);
        Storage::disk('public')->assertMissing($pathFotoLama);
    }

    public function test_update_produk_allows_same_kode_produk_but_rejects_duplicate(): void
    {
        $p1 = $this->createSampleProduk([
            'kode_produk' => 'PRD-004',
            'nama_produk' => 'Produk Pertama',
        ]);

        $p2 = $this->createSampleProduk([
            'kode_produk' => 'PRD-005',
            'nama_produk' => 'Produk Kedua',
        ]);

        // Update produk sendiri dengan kode yang sama harus berhasil
        $this->actingAs($this->admin)
            ->put("/katalog-produk/{$p1->id}", [
                'kode_produk' => 'PRD-004',
                'nama_produk' => 'Produk Pertama Update',
                'kategori' => 'Pakaian Pria',
                'deskripsi' => 'Deskripsi produk diperbarui',
                'harga' => 180000,
                'stok' => 35,
            ])
            ->assertRedirect('/katalog-produk');

        $this->assertDatabaseHas('produks', [
            'id' => $p1->id,
            'kode_produk' => 'PRD-004',
            'nama_produk' => 'Produk Pertama Update',
        ]);

        // Update menggunakan kode produk milik p2 harus ditolak
        $this->actingAs($this->admin)
            ->put("/katalog-produk/{$p1->id}", [
                'kode_produk' => 'PRD-005',
                'nama_produk' => 'Produk Pertama Update',
                'kategori' => 'Pakaian Pria',
                'deskripsi' => 'Deskripsi produk diperbarui',
                'harga' => 180000,
                'stok' => 35,
            ])
            ->assertSessionHasErrors('kode_produk');

        $this->assertDatabaseHas('produks', [
            'id' => $p2->id,
            'kode_produk' => 'PRD-005',
        ]);
    }

    public function test_admin_can_delete_produk_and_its_photo(): void
    {
        Storage::fake('public');

        $foto = UploadedFile::fake()->image('produk-hapus.jpg');

        $pathFoto = $foto->store('produk', 'public');

        $produk = $this->createSampleProduk([
            'kode_produk' => 'PRD-006',
            'nama_produk' => 'Produk Yang Akan Dihapus',
            'foto' => $pathFoto,
        ]);

        Storage::disk('public')->assertExists($pathFoto);

        $response = $this->actingAs($this->admin)
            ->delete("/katalog-produk/{$produk->id}");

        $response->assertRedirect('/katalog-produk');

        $this->assertDatabaseMissing('produks', [
            'id' => $produk->id,
        ]);

        Storage::disk('public')->assertMissing($pathFoto);
    }

    public function test_admin_can_delete_produk_without_photo(): void
    {
        $produk = $this->createSampleProduk([
            'kode_produk' => 'PRD-007',
            'nama_produk' => 'Produk Tanpa Foto',
            'foto' => null,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete("/katalog-produk/{$produk->id}");

        $response->assertRedirect('/katalog-produk');

        $this->assertDatabaseMissing('produks', [
            'id' => $produk->id,
        ]);
    }
}
