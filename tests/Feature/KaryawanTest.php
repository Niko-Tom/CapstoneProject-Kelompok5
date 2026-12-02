<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KaryawanTest extends TestCase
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

    public function test_guest_cannot_access_karyawan_page(): void
    {
        $response = $this->get('/karyawan');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_karyawan_index_and_metrics(): void
    {
        Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Utama',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        $response = $this->actingAs($this->admin)->get('/karyawan');

        $response->assertStatus(200);
        $response->assertSee('Karyawan');
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('KRY-001');
    }

    public function test_admin_can_create_karyawan_with_auto_generated_code(): void
    {
        $response = $this->actingAs($this->admin)->post('/karyawan', [
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '812-3456-7890',
            'bagian' => 'Penjahit Standar',
            'tanggal_masuk' => '2025-05-15',
            'status' => 'aktif',
            'catatan_khusus' => 'Spesialis jahit kerah kemeja drill.',
        ]);

        $response->assertRedirect('/karyawan');
        $this->assertDatabaseHas('karyawans', [
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '0812-3456-7890',
            'bagian' => 'Penjahit Standar',
            'status' => 'aktif',
        ]);
    }

    public function test_create_karyawan_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post('/karyawan', [
            'nama_lengkap' => '',
            'no_hp' => '',
            'bagian' => 'Divisi Tidak Ada',
            'tanggal_masuk' => '',
            'status' => 'invalid',
        ]);

        $response->assertSessionHasErrors(['nama_lengkap', 'no_hp', 'bagian', 'tanggal_masuk', 'status']);
    }

    public function test_admin_can_update_karyawan(): void
    {
        $karyawan = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Standar',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        $response = $this->actingAs($this->admin)->put("/karyawan/{$karyawan->id}", [
            'nama_lengkap' => 'Ahmad Fauzi Senior',
            'no_hp' => '0813-8822-9011',
            'bagian' => 'Penjahit Utama',
            'tanggal_masuk' => '2023-01-12',
            'status' => 'aktif',
            'catatan_khusus' => 'Mesin jarum 2.',
        ]);

        $response->assertRedirect('/karyawan');
        $this->assertDatabaseHas('karyawans', [
            'id' => $karyawan->id,
            'nama_lengkap' => 'Ahmad Fauzi Senior',
            'bagian' => 'Penjahit Utama',
        ]);
    }

    public function test_admin_can_toggle_karyawan_status(): void
    {
        $karyawan = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Utama',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        $response = $this->actingAs($this->admin)->patch("/karyawan/{$karyawan->id}/toggle-status");

        $response->assertRedirect('/karyawan');
        $this->assertDatabaseHas('karyawans', [
            'id' => $karyawan->id,
            'status' => 'non-aktif',
        ]);
    }

    public function test_admin_can_delete_karyawan(): void
    {
        $karyawan = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Utama',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        $response = $this->actingAs($this->admin)->delete("/karyawan/{$karyawan->id}");

        $response->assertRedirect('/karyawan');
        $this->assertDatabaseMissing('karyawans', ['id' => $karyawan->id]);
    }

    public function test_admin_can_search_and_filter_karyawan(): void
    {
        Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Utama',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        Karyawan::create([
            'nomor_identitas' => 'KRY-002',
            'nama_lengkap' => 'Joko Santoso',
            'no_hp' => '0857-1234-9876',
            'bagian' => 'Pemotong Pola',
            'status' => 'non-aktif',
            'tanggal_masuk' => '2022-02-18',
        ]);

        $response = $this->actingAs($this->admin)->get('/karyawan?q=Joko&status=non-aktif');

        $response->assertStatus(200);
        $response->assertSee('Joko Santoso');
        $response->assertDontSee('Ahmad Fauzi');
    }

    public function test_admin_can_export_karyawan_csv(): void
    {
        Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Utama',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        $response = $this->actingAs($this->admin)->get('/karyawan/export');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
    }

    public function test_admin_can_perform_bulk_actions_on_karyawan(): void
    {
        $k1 = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Utama',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        $k2 = Karyawan::create([
            'nomor_identitas' => 'KRY-002',
            'nama_lengkap' => 'Siti Nurhaliza',
            'no_hp' => '0813-9876-5432',
            'bagian' => 'Penjahit Standar',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-03-05',
        ]);

        $this->actingAs($this->admin)->post('/karyawan/bulk-action', [
            'action' => 'deactivate',
            'ids' => [$k1->id, $k2->id],
        ])->assertRedirect('/karyawan');

        $this->assertDatabaseHas('karyawans', ['id' => $k1->id, 'status' => 'non-aktif']);
        $this->assertDatabaseHas('karyawans', ['id' => $k2->id, 'status' => 'non-aktif']);

        $this->actingAs($this->admin)->post('/karyawan/bulk-action', [
            'action' => 'delete',
            'ids' => [$k1->id],
        ])->assertRedirect('/karyawan');

        $this->assertDatabaseMissing('karyawans', ['id' => $k1->id]);
        $this->assertDatabaseHas('karyawans', ['id' => $k2->id]);
    }

    public function test_admin_can_view_printable_kartu_spk(): void
    {
        $karyawan = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '0812-3456-7891',
            'bagian' => 'Penjahit Utama',
            'status' => 'aktif',
            'tanggal_masuk' => '2023-01-12',
        ]);

        $response = $this->actingAs($this->admin)->get("/karyawan/{$karyawan->id}/kartu-spk");

        $response->assertStatus(200);
        $response->assertSee('Kartu Kerja / SPK Operator');
        $response->assertSee('CV PRASTY MANDIRI');
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('KRY-001');
    }
}
