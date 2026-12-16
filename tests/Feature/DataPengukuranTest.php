<?php

namespace Tests\Feature;

use App\Models\DataPengukuran;
use App\Models\DetailPesanan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DataPengukuranTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'username' => 'admin_ukur',
            'email' => 'admin.ukur@prastymandiri.co.id',
        ]);
    }

    /**
     * @return array{pelanggan: Pelanggan, produk: KatalogProduk, pesanan: Pesanan, detail: DetailPesanan}
     */
    private function createOrderFixture(string $statusPesanan = 'dalam_proses', string $suffix = '01'): array
    {
        $pelanggan = Pelanggan::create([
            'kode_instansi' => "INST-UKR-{$suffix}",
            'nama_instansi' => "Dinas Pendidikan {$suffix}",
            'kategori' => 'instansi_pemerintah',
            'nama_kontak_person' => 'Budi Santoso',
            'no_hp_wa' => '081234567890',
            'email' => "diknas{$suffix}@example.go.id",
            'alamat' => 'Jl. Wates Km. 12, Kulon Progo',
            'estimasi_kebutuhan_pcs' => 50,
            'status_aktif' => 'aktif',
        ]);

        $produk = KatalogProduk::create([
            'kode_produk' => "PRD-UKR-{$suffix}",
            'nama_produk' => "Kemeja PDH Dinas {$suffix}",
            'jenis_item' => 'produk',
            'kategori' => 'Kemeja & Seragam Kerja',
            'deskripsi_spesifikasi' => 'Kemeja lengan panjang bordir logo instansi',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 12,
            'status_aktif' => 'aktif',
            'tampil_publik' => true,
            'urutan_tampil' => 1,
        ]);

        $pesanan = Pesanan::create([
            'kode_pesanan' => "SPK-2026-90{$suffix}",
            'pelanggan_id' => $pelanggan->id,
            'tanggal_pesanan' => now()->toDateString(),
            'deadline_produksi' => now()->addDays(21)->toDateString(),
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => $statusPesanan,
            'tahap_produksi' => 'menunggu_ukur',
            'progres_persen' => 10,
        ]);

        $detail = DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'katalog_produk_id' => $produk->id,
            'nama_item' => "Kemeja PDH Pria {$suffix}",
            'bahan_kain' => 'Taipan Tropical',
            'kategori_jahit' => 'Tailoring Standar',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 24,
            'tarif_borongan_pokok' => 28000,
            'tarif_bonus_lembur' => 5000,
        ]);

        return compact('pelanggan', 'produk', 'pesanan', 'detail');
    }

    public function test_guest_cannot_access_pengukuran_routes(): void
    {
        $fixture = $this->createOrderFixture();
        $pengukuran = DataPengukuran::create([
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Andi Wijaya',
            'jenis_kelamin' => 'laki_laki',
            'lingkar_bahu' => 45,
            'lebar_dada' => 102,
            'lingkar_pinggang' => 86,
            'panjang_badan' => 73,
            'panjang_lengan' => 60,
            'status_fitting' => 'lengkap',
        ]);

        $this->get(route('pengukuran.index'))->assertRedirect(route('login'));
        $this->get(route('pengukuran.template'))->assertRedirect(route('login'));
        $this->get(route('pengukuran.export'))->assertRedirect(route('login'));
        $this->post(route('pengukuran.store'), [])->assertRedirect(route('login'));
        $this->post(route('pengukuran.import'), [])->assertRedirect(route('login'));
        $this->post(route('pengukuran.bulk-action'), [])->assertRedirect(route('login'));
        $this->put(route('pengukuran.update', $pengukuran), [])->assertRedirect(route('login'));
        $this->delete(route('pengukuran.destroy', $pengukuran))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_and_filter_pengukuran_directory(): void
    {
        $admin = $this->createAdmin();
        $fixtureA = $this->createOrderFixture('dalam_proses', '01');
        $fixtureB = $this->createOrderFixture('dalam_proses', '02');

        DataPengukuran::create([
            'detail_pesanan_id' => $fixtureA['detail']->id,
            'nama_pemakai' => 'Ahmad Fauzi Pratama',
            'nip_id' => '19850312001',
            'jenis_kelamin' => 'laki_laki',
            'lingkar_bahu' => 46,
            'lebar_dada' => 104,
            'lingkar_pinggang' => 88,
            'panjang_badan' => 74,
            'panjang_lengan' => 61,
            'is_custom' => false,
            'status_fitting' => 'lengkap',
        ]);

        DataPengukuran::create([
            'detail_pesanan_id' => $fixtureB['detail']->id,
            'nama_pemakai' => 'Siti Aisyah',
            'nip_id' => '19970411002',
            'jenis_kelamin' => 'perempuan',
            'lingkar_bahu' => 38,
            'lebar_dada' => 88,
            'lingkar_pinggang' => 70,
            'panjang_badan' => 71,
            'panjang_lengan' => 58,
            'is_custom' => true,
            'status_fitting' => 'draf',
        ]);

        $this->actingAs($admin)
            ->get(route('pengukuran.index'))
            ->assertOk()
            ->assertSee('Ahmad Fauzi Pratama')
            ->assertSee('Siti Aisyah');

        // Filter by SPK (pesanan_id) & gender
        $this->actingAs($admin)
            ->get(route('pengukuran.index', [
                'pesanan_id' => $fixtureA['pesanan']->id,
                'jenis_kelamin' => 'laki_laki',
                'q' => 'Ahmad',
            ]))
            ->assertOk()
            ->assertSee('Ahmad Fauzi Pratama')
            ->assertDontSee('Siti Aisyah');

        // Filter by custom status_fitting shortcut
        $this->actingAs($admin)
            ->get(route('pengukuran.index', ['status_fitting' => 'custom']))
            ->assertOk()
            ->assertSee('Siti Aisyah')
            ->assertDontSee('Ahmad Fauzi Pratama');
    }

    public function test_admin_can_create_lengkap_and_draf_pengukuran_with_auto_size(): void
    {
        $admin = $this->createAdmin();
        $fixture = $this->createOrderFixture();

        // Create lengkap record (chest 110 -> auto XL)
        $response = $this->actingAs($admin)->post(route('pengukuran.store'), [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Rahmat Hidayat',
            'nip_id' => '19900101001',
            'jenis_kelamin' => 'laki_laki',
            'lingkar_bahu' => 48.5,
            'lebar_dada' => 110.0,
            'lingkar_pinggang' => 94.0,
            'panjang_badan' => 76.0,
            'panjang_lengan' => 62.5,
            'is_custom' => '0',
            'status_fitting' => 'lengkap',
            'catatan_khusus' => 'Kerah shanghai',
        ]);

        $response->assertRedirect(route('pengukuran.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('data_pengukurans', [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Rahmat Hidayat',
            'kategori_size' => 'XL',
            'status_fitting' => 'lengkap',
            'is_custom' => 0,
        ]);

        // Create draf record with partial nullable dimensions
        $this->actingAs($admin)->post(route('pengukuran.store'), [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Dewi Lestari',
            'jenis_kelamin' => 'perempuan',
            'lingkar_bahu' => null,
            'lebar_dada' => null,
            'lingkar_pinggang' => null,
            'panjang_badan' => null,
            'panjang_lengan' => null,
            'is_custom' => '1',
            'status_fitting' => 'draf',
        ])->assertRedirect(route('pengukuran.index'));

        $this->assertDatabaseHas('data_pengukurans', [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Dewi Lestari',
            'kategori_size' => 'Custom',
            'status_fitting' => 'draf',
            'is_custom' => 1,
        ]);
    }

    public function test_create_pengukuran_validates_required_dimensions_and_cancelled_orders(): void
    {
        $admin = $this->createAdmin();
        $activeFixture = $this->createOrderFixture('dalam_proses', '01');
        $cancelledFixture = $this->createOrderFixture('dibatalkan', '02');

        // Missing 5 dimensions when status_fitting is lengkap
        $this->actingAs($admin)
            ->post(route('pengukuran.store'), [
                'detail_pesanan_id' => $activeFixture['detail']->id,
                'nama_pemakai' => 'Eko Prasetyo',
                'jenis_kelamin' => 'laki_laki',
                'status_fitting' => 'lengkap',
            ])
            ->assertSessionHasErrors([
                'lingkar_bahu',
                'lebar_dada',
                'lingkar_pinggang',
                'panjang_badan',
                'panjang_lengan',
            ]);

        // Rejects detail_pesanan belonging to a cancelled order
        $this->actingAs($admin)
            ->post(route('pengukuran.store'), [
                'detail_pesanan_id' => $cancelledFixture['detail']->id,
                'nama_pemakai' => 'Eko Prasetyo',
                'jenis_kelamin' => 'laki_laki',
                'lingkar_bahu' => 45,
                'lebar_dada' => 100,
                'lingkar_pinggang' => 85,
                'panjang_badan' => 72,
                'panjang_lengan' => 60,
                'status_fitting' => 'lengkap',
            ])
            ->assertSessionHasErrors(['detail_pesanan_id']);
    }

    public function test_store_updates_existing_wearer_on_same_detail_pesanan(): void
    {
        $admin = $this->createAdmin();
        $fixture = $this->createOrderFixture();

        $payload = [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Bambang Pamungkas',
            'nip_id' => '19800610001',
            'jenis_kelamin' => 'laki_laki',
            'lingkar_bahu' => 44,
            'lebar_dada' => 96,
            'lingkar_pinggang' => 80,
            'panjang_badan' => 71,
            'panjang_lengan' => 59,
            'is_custom' => '0',
            'status_fitting' => 'lengkap',
        ];

        $this->actingAs($admin)->post(route('pengukuran.store'), $payload)->assertRedirect();

        // Re-submitting same wearer + detail_pesanan updates size from M to XXL+
        $payload['lebar_dada'] = 118;
        $payload['lingkar_pinggang'] = 106;
        $this->actingAs($admin)->post(route('pengukuran.store'), $payload)->assertRedirect();

        $this->assertDatabaseCount('data_pengukurans', 1);
        $this->assertDatabaseHas('data_pengukurans', [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Bambang Pamungkas',
            'kategori_size' => 'XXL+',
        ]);
    }

    public function test_admin_can_update_and_delete_pengukuran(): void
    {
        $admin = $this->createAdmin();
        $fixture = $this->createOrderFixture();

        $record = DataPengukuran::create([
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Rina Marlina',
            'jenis_kelamin' => 'perempuan',
            'lingkar_bahu' => 38,
            'lebar_dada' => 88,
            'lingkar_pinggang' => 70,
            'panjang_badan' => 70,
            'panjang_lengan' => 57,
            'is_custom' => false,
            'status_fitting' => 'lengkap',
        ]);

        $this->actingAs($admin)
            ->put(route('pengukuran.update', $record), [
                'detail_pesanan_id' => $fixture['detail']->id,
                'nama_pemakai' => 'Rina Marlina S.Pd',
                'nip_id' => '19920505003',
                'jenis_kelamin' => 'perempuan',
                'lingkar_bahu' => 40,
                'lebar_dada' => 102,
                'lingkar_pinggang' => 88,
                'panjang_badan' => 72,
                'panjang_lengan' => 59,
                'is_custom' => '1',
                'status_fitting' => 'lengkap',
                'catatan_khusus' => 'Lingkar pinggang disesuaikan',
            ])
            ->assertRedirect(route('pengukuran.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('data_pengukurans', [
            'id' => $record->id,
            'nama_pemakai' => 'Rina Marlina S.Pd',
            'kategori_size' => 'L',
            'is_custom' => 1,
        ]);

        $this->actingAs($admin)
            ->delete(route('pengukuran.destroy', $record))
            ->assertRedirect(route('pengukuran.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('data_pengukurans', ['id' => $record->id]);
    }

    public function test_admin_can_run_bulk_actions_on_pengukuran(): void
    {
        $admin = $this->createAdmin();
        $fixture = $this->createOrderFixture();

        $first = DataPengukuran::create([
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Pegawai Satu',
            'jenis_kelamin' => 'laki_laki',
            'lingkar_bahu' => 45,
            'lebar_dada' => 98,
            'lingkar_pinggang' => 82,
            'panjang_badan' => 72,
            'panjang_lengan' => 60,
            'is_custom' => false,
            'status_fitting' => 'draf',
        ]);

        $second = DataPengukuran::create([
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Pegawai Dua',
            'jenis_kelamin' => 'perempuan',
            'lingkar_bahu' => 39,
            'lebar_dada' => 90,
            'lingkar_pinggang' => 72,
            'panjang_badan' => 70,
            'panjang_lengan' => 58,
            'is_custom' => false,
            'status_fitting' => 'draf',
        ]);

        // Bulk set lengkap
        $this->actingAs($admin)
            ->post(route('pengukuran.bulk-action'), [
                'action' => 'set_lengkap',
                'ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('pengukuran.index'));

        $this->assertDatabaseHas('data_pengukurans', ['id' => $first->id, 'status_fitting' => 'lengkap']);
        $this->assertDatabaseHas('data_pengukurans', ['id' => $second->id, 'status_fitting' => 'lengkap']);

        // Bulk set custom
        $this->actingAs($admin)
            ->post(route('pengukuran.bulk-action'), [
                'action' => 'set_custom',
                'ids' => [$first->id],
            ])
            ->assertRedirect(route('pengukuran.index'));

        $this->assertDatabaseHas('data_pengukurans', ['id' => $first->id, 'is_custom' => 1]);

        // Bulk delete
        $this->actingAs($admin)
            ->post(route('pengukuran.bulk-action'), [
                'action' => 'delete',
                'ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('pengukuran.index'));

        $this->assertDatabaseCount('data_pengukurans', 0);
    }

    public function test_admin_can_download_template_and_import_csv_pengukuran(): void
    {
        $admin = $this->createAdmin();
        $fixture = $this->createOrderFixture();

        // Template download
        $templateRes = $this->actingAs($admin)->get(route('pengukuran.template'));
        $templateRes->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('nama_pemakai,nip_id,jenis_kelamin,lingkar_bahu,lebar_dada,lingkar_pinggang,panjang_badan,panjang_lengan', $templateRes->streamedContent());

        // CSV Import (2 valid rows + 1 incomplete row that should be skipped)
        $csvContent = implode("\n", [
            "\xEF\xBB\xBFnama_pemakai,nip_id,jenis_kelamin,lingkar_bahu,lebar_dada,lingkar_pinggang,panjang_badan,panjang_lengan,is_custom,catatan_khusus",
            'Hendra Setiawan,198503122008011002,laki_laki,46.0,104.0,88.0,74.0,61.0,0,',
            'Siti Aisyah,199704112022032011,perempuan,37.5,86.0,68.0,72.0,59.0,1,Lengan +4cm',
            'Baris Tidak Lengkap,199900000000000000,laki_laki,45.0,,,,',
        ]);

        $file = UploadedFile::fake()->createWithContent('pengukuran_dinas.csv', $csvContent);

        $importRes = $this->actingAs($admin)->post(route('pengukuran.import'), [
            'detail_pesanan_id' => $fixture['detail']->id,
            'file_import' => $file,
            'update_existing' => '1',
        ]);

        $importRes->assertRedirect(route('pengukuran.index', ['detail_pesanan_id' => $fixture['detail']->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('data_pengukurans', 2);
        $this->assertDatabaseHas('data_pengukurans', [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Hendra Setiawan',
            'kategori_size' => 'L',
            'is_custom' => 0,
        ]);
        $this->assertDatabaseHas('data_pengukurans', [
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Siti Aisyah',
            'jenis_kelamin' => 'perempuan',
            'is_custom' => 1,
        ]);
    }

    public function test_admin_can_export_pengukuran_csv(): void
    {
        $admin = $this->createAdmin();
        $fixture = $this->createOrderFixture();

        DataPengukuran::create([
            'detail_pesanan_id' => $fixture['detail']->id,
            'nama_pemakai' => 'Nugroho Adi',
            'nip_id' => '19881111009',
            'jenis_kelamin' => 'laki_laki',
            'lingkar_bahu' => 45.5,
            'lebar_dada' => 100.0,
            'lingkar_pinggang' => 84.0,
            'panjang_badan' => 73.0,
            'panjang_lengan' => 60.0,
            'status_fitting' => 'lengkap',
        ]);

        $response = $this->actingAs($admin)->get(route('pengukuran.export'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Kode Pesanan', $csv);
        $this->assertStringContainsString('Nugroho Adi', $csv);
        $this->assertStringContainsString($fixture['pesanan']->kode_pesanan, $csv);
    }
}