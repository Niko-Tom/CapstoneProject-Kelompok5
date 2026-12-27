<?php

namespace Tests\Feature;

use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriProdukTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'username' => 'admin_kategori',
            'name' => 'Admin Katalog',
            'email' => 'admin.katalog@prastymandiri.com',
            'role' => 'admin',
        ]);
    }

    public function test_guest_cannot_access_kategori_produk_routes(): void
    {
        $kategori = KategoriProduk::create([
            'nama_kategori' => 'Seragam Batik',
            'jenis_item' => 'produk',
            'status_aktif' => 'aktif',
        ]);

        $this->get(route('kategori-produk.index'))->assertRedirect(route('login'));
        $this->get(route('kategori-produk.check-duplicate'))->assertRedirect(route('login'));
        $this->post(route('kategori-produk.store'), [])->assertRedirect(route('login'));
        $this->post(route('kategori-produk.bulk-action'), [])->assertRedirect(route('login'));
        $this->put(route('kategori-produk.update', $kategori), [])->assertRedirect(route('login'));
        $this->delete(route('kategori-produk.destroy', $kategori))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_search_and_filter_kategori_produk(): void
    {
        KategoriProduk::create([
            'nama_kategori' => 'Seragam Batik Dinas',
            'jenis_item' => 'produk',
            'urutan_tampil' => 1,
            'status_aktif' => 'aktif',
        ]);

        KategoriProduk::create([
            'nama_kategori' => 'Kain Tenun Khusus',
            'jenis_item' => 'material_kain',
            'urutan_tampil' => 2,
            'status_aktif' => 'non-aktif',
        ]);

        $this->actingAs($this->admin)
            ->get(route('kategori-produk.index'))
            ->assertOk()
            ->assertSee('Seragam Batik Dinas')
            ->assertSee('Kain Tenun Khusus');

        $this->actingAs($this->admin)
            ->get(route('kategori-produk.index', ['jenis_item' => 'material_kain', 'status' => 'non-aktif']))
            ->assertOk()
            ->assertSee('Kain Tenun Khusus')
            ->assertDontSee('Seragam Batik Dinas');
    }

    public function test_admin_can_create_kategori_and_duplicate_names_are_rejected_case_insensitively(): void
    {
        $this->actingAs($this->admin)
            ->post(route('kategori-produk.store'), [
                'nama_kategori' => 'Rompi Safety Proyek',
                'jenis_item' => 'produk',
                'deskripsi' => 'Rompi lapangan hi-vis dengan reflektor.',
                'urutan_tampil' => 1,
                'status_aktif' => 'aktif',
            ])
            ->assertRedirect(route('kategori-produk.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kategori_produks', [
            'kode_kategori' => 'KAT-001',
            'nama_kategori' => 'Rompi Safety Proyek',
            'slug' => 'rompi-safety-proyek',
            'jenis_item' => 'produk',
            'status_aktif' => 'aktif',
        ]);

        // Cek endpoint real-time duplikasi
        $this->actingAs($this->admin)
            ->getJson(route('kategori-produk.check-duplicate', ['nama' => 'rompi safety proyek']))
            ->assertOk()
            ->assertJson(['duplicate' => true]);

        // Simpan duplikat case-insensitive ditolak
        $this->actingAs($this->admin)
            ->post(route('kategori-produk.store'), [
                'nama_kategori' => '  ROMPI SAFETY PROYEK ',
                'jenis_item' => 'produk',
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasErrors(['nama_kategori']);

        $this->assertDatabaseCount('kategori_produks', 1);
    }

    public function test_renaming_kategori_syncs_linked_products_and_blocks_jenis_change_when_used(): void
    {
        $kategori = KategoriProduk::create([
            'nama_kategori' => 'Polo Shirt',
            'jenis_item' => 'produk',
            'urutan_tampil' => 1,
            'status_aktif' => 'aktif',
        ]);

        $produk = KatalogProduk::create([
            'kode_produk' => 'PRD-901',
            'jenis_item' => 'produk',
            'kategori_produk_id' => $kategori->id,
            'kategori' => $kategori->nama_kategori,
            'nama_produk' => 'Polo Lacoste Event',
            'deskripsi_spesifikasi' => 'Polo shirt bahan CVC 24s.',
            'harga_mulai_dari' => 95000,
            'min_order_pcs' => 12,
            'status_aktif' => 'aktif',
        ]);

        // Rename kategori harus ikut memperbarui kolom kategori di katalog_produks
        $this->actingAs($this->admin)
            ->put(route('kategori-produk.update', $kategori), [
                'kode_kategori' => $kategori->kode_kategori,
                'nama_kategori' => 'Kaos Polo & Event',
                'jenis_item' => 'produk',
                'deskripsi' => 'Polo korporat dan event.',
                'urutan_tampil' => 1,
                'status_aktif' => 'aktif',
            ])
            ->assertRedirect(route('kategori-produk.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('katalog_produks', [
            'id' => $produk->id,
            'kategori_produk_id' => $kategori->id,
            'kategori' => 'Kaos Polo & Event',
        ]);

        // Ubah jenis_item saat masih punya produk terkait harus ditolak
        $this->actingAs($this->admin)
            ->put(route('kategori-produk.update', $kategori), [
                'kode_kategori' => $kategori->kode_kategori,
                'nama_kategori' => 'Kaos Polo & Event',
                'jenis_item' => 'material_kain',
                'urutan_tampil' => 1,
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasErrors(['jenis_item']);
    }

    public function test_katalog_produk_rejects_inactive_or_mismatched_jenis_kategori(): void
    {
        $katNonAktif = KategoriProduk::create([
            'nama_kategori' => 'Kategori Arsip',
            'jenis_item' => 'produk',
            'status_aktif' => 'non-aktif',
        ]);

        $katKain = KategoriProduk::create([
            'nama_kategori' => 'Kain Drill Khusus',
            'jenis_item' => 'material_kain',
            'status_aktif' => 'aktif',
        ]);

        // Kategori non-aktif ditolak saat tambah produk baru
        $this->actingAs($this->admin)
            ->post(route('katalog-produk.store'), [
                'jenis_item' => 'produk',
                'kategori_produk_id' => $katNonAktif->id,
                'nama_produk' => 'Produk Kategori Nonaktif',
                'deskripsi_spesifikasi' => 'Spesifikasi produk.',
                'harga_mulai_dari' => 120000,
                'min_order_pcs' => 12,
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasErrors(['kategori']);

        // Kategori material_kain ditolak saat jenis_item adalah produk
        $this->actingAs($this->admin)
            ->post(route('katalog-produk.store'), [
                'jenis_item' => 'produk',
                'kategori_produk_id' => $katKain->id,
                'nama_produk' => 'Produk Salah Jenis Kategori',
                'deskripsi_spesifikasi' => 'Spesifikasi produk.',
                'harga_mulai_dari' => 120000,
                'min_order_pcs' => 12,
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasErrors(['kategori']);

        $this->assertDatabaseCount('katalog_produks', 0);
    }

    public function test_kategori_with_linked_products_is_protected_from_single_and_bulk_deletion(): void
    {
        $katTerpakai = KategoriProduk::create([
            'nama_kategori' => 'Jas Almamater',
            'jenis_item' => 'produk',
            'status_aktif' => 'aktif',
        ]);

        $katKosong = KategoriProduk::create([
            'nama_kategori' => 'Aksesoris Topi',
            'jenis_item' => 'produk',
            'status_aktif' => 'aktif',
        ]);

        KatalogProduk::create([
            'kode_produk' => 'PRD-902',
            'jenis_item' => 'produk',
            'kategori_produk_id' => $katTerpakai->id,
            'kategori' => $katTerpakai->nama_kategori,
            'nama_produk' => 'Jas Almamater Universitas',
            'deskripsi_spesifikasi' => 'Jas almamater furing penuh.',
            'harga_mulai_dari' => 175000,
            'min_order_pcs' => 12,
            'status_aktif' => 'aktif',
        ]);

        // Hapus satuan kategori yang masih dipakai ditolak ramah
        $this->actingAs($this->admin)
            ->delete(route('kategori-produk.destroy', $katTerpakai))
            ->assertRedirect(route('kategori-produk.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategori_produks', ['id' => $katTerpakai->id]);

        // Bulk delete campuran: yang kosong terhapus, yang terpakai dilindungi
        $this->actingAs($this->admin)
            ->post(route('kategori-produk.bulk-action'), [
                'action' => 'delete',
                'ids' => [$katTerpakai->id, $katKosong->id],
            ])
            ->assertRedirect(route('kategori-produk.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kategori_produks', ['id' => $katTerpakai->id]);
        $this->assertDatabaseMissing('kategori_produks', ['id' => $katKosong->id]);

        // Bulk deactivate & activate
        $this->actingAs($this->admin)
            ->post(route('kategori-produk.bulk-action'), [
                'action' => 'deactivate',
                'ids' => [$katTerpakai->id],
            ])
            ->assertRedirect(route('kategori-produk.index'));

        $this->assertDatabaseHas('kategori_produks', ['id' => $katTerpakai->id, 'status_aktif' => 'non-aktif']);

        $this->actingAs($this->admin)
            ->post(route('kategori-produk.bulk-action'), [
                'action' => 'activate',
                'ids' => [$katTerpakai->id],
            ])
            ->assertRedirect(route('kategori-produk.index'));

        $this->assertDatabaseHas('kategori_produks', ['id' => $katTerpakai->id, 'status_aktif' => 'aktif']);
    }
}
