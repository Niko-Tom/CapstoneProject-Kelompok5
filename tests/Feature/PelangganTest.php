<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PelangganTest extends TestCase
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

    private function createSamplePelanggan(array $overrides = []): Pelanggan
    {
        return Pelanggan::create(array_merge([
            'kode_instansi' => Pelanggan::generateNextCode(),
            'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
            'kategori' => 'Dinas / Pemda',
            'npwp' => '01.345.678.9-541.000',
            'wilayah' => 'Kota Yogyakarta, DIY',
            'alamat' => 'Jl. Babarsari No. 34, Sleman, DIY',
            'nama_kontak_person' => 'Bambang Setyawan, S.IP',
            'jabatan_pic' => 'Kasubag Umum',
            'no_hp_wa' => '0812-4439-8812',
            'email' => 'dishub@jogjaprov.go.id',
            'estimasi_anggota' => 280,
            'status_aktif' => 'aktif',
        ], $overrides));
    }

    public function test_guest_cannot_access_pelanggan_page(): void
    {
        $this->get('/pelanggan')->assertRedirect('/login');
    }

    public function test_admin_can_view_pelanggan_directory(): void
    {
        $this->createSamplePelanggan();

        $response = $this->actingAs($this->admin)->get('/pelanggan');

        $response->assertStatus(200);
        $response->assertSee('Pelanggan &amp; Instansi', false);
        $response->assertSee('Dinas Perhubungan Prov. DIY');
        $response->assertSee('Bambang Setyawan, S.IP');
    }

    public function test_admin_can_create_pelanggan_with_auto_generated_code(): void
    {
        $response = $this->actingAs($this->admin)->post('/pelanggan', [
            'nama_instansi' => 'PT Wika Karya Mandiri',
            'kategori' => 'Swasta',
            'wilayah' => 'Kab. Sleman, DIY',
            'alamat' => 'Jl. Ring Road Utara No. 88, Sleman',
            'nama_kontak_person' => 'Rina Wijayanti',
            'jabatan_pic' => 'HRD Manager',
            'no_hp_wa' => '821-9870-1122',
            'email' => 'hrd@wikamandiri.co.id',
            'estimasi_anggota' => 412,
        ]);

        $response->assertRedirect('/pelanggan');
        $this->assertDatabaseHas('pelanggans', [
            'kode_instansi' => 'INST-' . now()->format('Y') . '-0001',
            'nama_instansi' => 'PT Wika Karya Mandiri',
            'no_hp_wa' => '0821-9870-1122',
            'status_aktif' => 'aktif',
        ]);
    }

    public function test_create_pelanggan_blocks_duplicate_instansi_case_and_whitespace_insensitive(): void
    {
        $this->createSamplePelanggan([
            'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
        ]);

        $response = $this->actingAs($this->admin)->post('/pelanggan', [
            'nama_instansi' => '  dinas   perhubungan prov. diy ',
            'kategori' => 'Dinas / Pemda',
            'alamat' => 'Jl. Malioboro No. 1',
            'nama_kontak_person' => 'Budi',
            'no_hp_wa' => '081234567890',
            'estimasi_anggota' => 24,
        ]);

        $response->assertSessionHasErrors('nama_instansi');
        $this->assertDatabaseCount('pelanggans', 1);
    }

    public function test_pelanggan_rejects_invalid_npwp_short_phone_and_estimasi_under_12(): void
    {
        $response = $this->actingAs($this->admin)->post('/pelanggan', [
            'nama_instansi' => 'CV Roger Jaya',
            'kategori' => 'Lainnya',
            'npwp' => 'wadawasadawa',
            'alamat' => 'Jl. Alamat Palsu',
            'nama_kontak_person' => 'Steve Roger',
            'no_hp_wa' => '08123',
            'estimasi_anggota' => 8,
        ]);

        $response->assertSessionHasErrors(['npwp', 'no_hp_wa', 'estimasi_anggota']);
        $this->assertDatabaseCount('pelanggans', 0);

        // Kategori Lainnya dengan data valid (NPWP 15 digit, HP 12 digit, estimasi >= 12) harus berhasil
        $valid = $this->actingAs($this->admin)->post('/pelanggan', [
            'nama_instansi' => 'Komunitas Sepeda Jogja',
            'kategori' => 'Lainnya',
            'npwp' => '01.345.678.9-541.000',
            'alamat' => 'Jl. Kaliurang KM 7, Sleman',
            'nama_kontak_person' => 'Steve Roger',
            'no_hp_wa' => '081234567890',
            'estimasi_anggota' => 12,
        ]);

        $valid->assertRedirect('/pelanggan');
        $this->assertDatabaseHas('pelanggans', [
            'nama_instansi' => 'Komunitas Sepeda Jogja',
            'kategori' => 'Lainnya',
            'estimasi_anggota' => 12,
        ]);
    }

    public function test_check_duplicate_endpoint_detects_duplicate_and_respects_ignore_id(): void
    {
        $existing = $this->createSamplePelanggan([
            'nama_instansi' => 'Politeknik ATK Yogyakarta',
            'kategori' => 'Pendidikan',
        ]);

        $this->actingAs($this->admin)
            ->getJson('/pelanggan/check-duplicate?nama=politeknik%20atk%20yogyakarta')
            ->assertStatus(200)
            ->assertJson(['duplicate' => true]);

        $this->actingAs($this->admin)
            ->getJson("/pelanggan/check-duplicate?nama=Politeknik%20ATK%20Yogyakarta&ignore_id={$existing->id}")
            ->assertStatus(200)
            ->assertJson(['duplicate' => false]);
    }

    public function test_update_pelanggan_allows_same_name_but_blocks_other_instansi_name(): void
    {
        $p1 = $this->createSamplePelanggan(['nama_instansi' => 'Dinas Perhubungan Prov. DIY']);
        $p2 = $this->createSamplePelanggan(['nama_instansi' => 'PT Wika Karya Mandiri', 'kategori' => 'Swasta']);

        // Update diri sendiri dengan nama sama harus berhasil
        $this->actingAs($this->admin)->put("/pelanggan/{$p1->id}", [
            'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
            'kategori' => 'Dinas / Pemda',
            'alamat' => 'Alamat Baru Sleman',
            'nama_kontak_person' => 'Bambang Update',
            'no_hp_wa' => '0812-4439-8812',
            'estimasi_anggota' => 150,
            'status_aktif' => 'aktif',
        ])->assertRedirect('/pelanggan');

        $this->assertDatabaseHas('pelanggans', [
            'id' => $p1->id,
            'nama_kontak_person' => 'Bambang Update',
        ]);

        // Update memakai nama instansi milik p2 harus ditolak
        $this->actingAs($this->admin)->put("/pelanggan/{$p1->id}", [
            'nama_instansi' => 'pt wika karya mandiri',
            'kategori' => 'Dinas / Pemda',
            'alamat' => 'Alamat Baru Sleman',
            'nama_kontak_person' => 'Bambang Update',
            'no_hp_wa' => '0812-4439-8812',
            'estimasi_anggota' => 150,
            'status_aktif' => 'aktif',
        ])->assertSessionHasErrors('nama_instansi');
    }

    public function test_admin_can_search_and_filter_pelanggan_by_kategori_and_status(): void
    {
        $this->createSamplePelanggan([
            'nama_instansi' => 'RSUD Panembahan Senopati',
            'kategori' => 'Dinas / Pemda',
            'status_aktif' => 'aktif',
        ]);

        $this->createSamplePelanggan([
            'nama_instansi' => 'Politeknik ATK Yogyakarta',
            'kategori' => 'Pendidikan',
            'status_aktif' => 'non-aktif',
        ]);

        $response = $this->actingAs($this->admin)->get('/pelanggan?q=ATK&kategori=Pendidikan&status=non-aktif');

        $response->assertStatus(200);
        $response->assertSee('Politeknik ATK Yogyakarta');
        $response->assertDontSee('RSUD Panembahan Senopati');
    }

    public function test_admin_can_delete_and_bulk_action_pelanggan(): void
    {
        $p1 = $this->createSamplePelanggan(['nama_instansi' => 'Instansi A']);
        $p2 = $this->createSamplePelanggan(['nama_instansi' => 'Instansi B']);

        $this->actingAs($this->admin)->post('/pelanggan/bulk-action', [
            'action' => 'deactivate',
            'ids' => [$p1->id, $p2->id],
        ])->assertRedirect('/pelanggan');

        $this->assertDatabaseHas('pelanggans', ['id' => $p1->id, 'status_aktif' => 'non-aktif']);
        $this->assertDatabaseHas('pelanggans', ['id' => $p2->id, 'status_aktif' => 'non-aktif']);

        $this->actingAs($this->admin)->delete("/pelanggan/{$p1->id}")
            ->assertRedirect('/pelanggan');

        $this->assertDatabaseMissing('pelanggans', ['id' => $p1->id]);
    }

    public function test_admin_can_export_pelanggan_csv(): void
    {
        $this->createSamplePelanggan();

        $response = $this->actingAs($this->admin)->get('/pelanggan/export');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
    }
}
