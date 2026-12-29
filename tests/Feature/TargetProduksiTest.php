<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TargetProduksiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Karyawan $karyawanAktif;
    private Karyawan $karyawanNonAktif;
    private Pelanggan $pelanggan;
    private KatalogProduk $produk;
    private Pesanan $pesananAktif;
    private DetailPesanan $detailPertama;
    private DetailPesanan $detailKedua;
    private DetailPesanan $detailDibatalkan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'username' => 'admin_produksi',
            'name' => 'Admin Produksi',
            'email' => 'admin.produksi@prastymandiri.com',
            'role' => 'admin',
        ]);

        $this->karyawanAktif = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '081234567890',
            'bagian' => 'Penjahit',
            'status' => 'aktif',
            'tanggal_masuk' => '2025-01-10',
        ]);

        $this->karyawanNonAktif = Karyawan::create([
            'nomor_identitas' => 'KRY-002',
            'nama_lengkap' => 'Budi Nonaktif',
            'no_hp' => '081234567891',
            'bagian' => 'Penjahit',
            'status' => 'non-aktif',
            'tanggal_masuk' => '2025-02-01',
        ]);

        $this->pelanggan = Pelanggan::create([
            'kode_instansi' => 'INST-001',
            'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
            'kategori' => 'Dinas / Pemda',
            'wilayah' => 'Yogyakarta',
            'alamat' => 'Jl. Babarsari No. 30, Sleman',
            'nama_kontak_person' => 'Bpk. Hendra Gunawan',
            'no_hp_wa' => '081234567892',
            'email' => 'dishub@diy.go.id',
            'estimasi_anggota' => 80,
            'status_aktif' => 'aktif',
        ]);

        $this->produk = KatalogProduk::create([
            'kode_produk' => 'PRD-001',
            'nama_produk' => 'Kemeja PDH Pria',
            'jenis_item' => 'produk',
            'kategori' => 'Kemeja & Seragam Kerja',
            'deskripsi_spesifikasi' => 'Kemeja seragam dinas bahan tropical',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 12,
            'status_aktif' => 'aktif',
            'tampil_publik' => true,
            'urutan_tampil' => 1,
        ]);

        $this->pesananAktif = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0101',
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal_pesanan' => '2026-12-10',
            'deadline_produksi' => '2026-12-30',
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => 'dalam_proses',
            'tahap_produksi' => 'jahit_perakitan',
            'progres_persen' => 45,
        ]);

        $this->detailPertama = DetailPesanan::create([
            'pesanan_id' => $this->pesananAktif->id,
            'katalog_produk_id' => $this->produk->id,
            'nama_item' => 'Kemeja PDH Katun Balai Kota',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 40,
            'tarif_borongan_pokok' => 28000,
            'tarif_bonus_lembur' => 4000,
        ]);

        $this->detailKedua = DetailPesanan::create([
            'pesanan_id' => $this->pesananAktif->id,
            'katalog_produk_id' => $this->produk->id,
            'nama_item' => 'Celana Drill Kemendag',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 30,
            'tarif_borongan_pokok' => 22000,
            'tarif_bonus_lembur' => 3500,
        ]);

        $pesananBatal = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0102',
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal_pesanan' => '2026-12-10',
            'deadline_produksi' => '2026-12-30',
            'metode_penyerahan' => 'ambil_workshop',
            'status_pesanan' => 'dibatalkan',
            'tahap_produksi' => 'menunggu_ukur',
            'progres_persen' => 0,
        ]);

        $this->detailDibatalkan = DetailPesanan::create([
            'pesanan_id' => $pesananBatal->id,
            'katalog_produk_id' => $this->produk->id,
            'nama_item' => 'Item Dibatalkan',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 20,
            'tarif_borongan_pokok' => 25000,
            'tarif_bonus_lembur' => 4000,
        ]);
    }

    public function test_guest_cannot_access_target_produksi_routes(): void
    {
        $target = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 25,
            'realisasi_target_pcs' => 0,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->get(route('target-produksi.index'))->assertRedirect(route('login'));
        $this->get(route('target-produksi.export'))->assertRedirect(route('login'));
        $this->post(route('target-produksi.store'), [])->assertRedirect(route('login'));
        $this->post(route('target-produksi.bulk-action'), [])->assertRedirect(route('login'));
        $this->put(route('target-produksi.update', $target), [])->assertRedirect(route('login'));
        $this->delete(route('target-produksi.destroy', $target))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_and_filter_target_produksi_by_date_spk_and_status(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $todayTarget = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => $today,
            'target_pcs' => 25,
            'realisasi_target_pcs' => 25,
            'pcs_tambahan_lembur' => 5,
            'catatan' => 'Batch hari ini melebihi target',
        ]);

        $yesterdayTarget = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailKedua->id,
            'tanggal_produksi' => $yesterday,
            'target_pcs' => 20,
            'realisasi_target_pcs' => 15,
            'pcs_tambahan_lembur' => 0,
            'catatan' => 'Batch kemarin kurang target',
        ]);

        // Default index menampilkan tanggal hari ini
        $this->actingAs($this->admin)
            ->get(route('target-produksi.index'))
            ->assertOk()
            ->assertSee($todayTarget->kode_produksi)
            ->assertDontSee($yesterdayTarget->kode_produksi);

        // Filter tanggal=all menampilkan kedua tanggal
        $this->actingAs($this->admin)
            ->get(route('target-produksi.index', ['tanggal' => 'all']))
            ->assertOk()
            ->assertSee($todayTarget->kode_produksi)
            ->assertSee($yesterdayTarget->kode_produksi);

        // Filter status & SPK
        $this->actingAs($this->admin)
            ->get(route('target-produksi.index', [
                'tanggal' => 'all',
                'pesanan_id' => $this->pesananAktif->id,
                'status' => 'melebihi_target',
                'q' => 'Ahmad',
            ]))
            ->assertOk()
            ->assertSee($todayTarget->kode_produksi)
            ->assertDontSee($yesterdayTarget->kode_produksi);
    }

    public function test_admin_can_create_daily_target_with_auto_code_status_and_bonus_formula(): void
    {
        // 1) Penetapan target pagi (belum ada hasil realisasi -> berjalan)
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 25,
                'realisasi_target_pcs' => 0,
                'pcs_tambahan_lembur' => 0,
                'catatan' => 'Target shift pagi',
            ])
            ->assertRedirect(route('target-produksi.index', ['tanggal' => '2026-12-16']))
            ->assertSessionHas('success');

        $record1 = TargetProduksi::where('detail_pesanan_id', $this->detailPertama->id)->firstOrFail();
        $this->assertSame('PRD-20261216-001', $record1->kode_produksi);
        $this->assertSame('berjalan', $record1->status_target);
        $this->assertSame(0, $record1->total_hasil_pcs);

        // 2) Karyawan sama bisa ditetapkan target pada SPK item kedua di hari yang sama (dengan lembur -> melebihi_target)
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailKedua->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 20,
                'realisasi_target_pcs' => 20,
                'pcs_tambahan_lembur' => 5,
                'catatan' => 'Lembur selesai rapi',
            ])
            ->assertRedirect(route('target-produksi.index', ['tanggal' => '2026-12-16']))
            ->assertSessionHas('success');

        $record2 = TargetProduksi::with('detailPesanan')
            ->where('detail_pesanan_id', $this->detailKedua->id)
            ->firstOrFail();

        $this->assertSame('PRD-20261216-002', $record2->kode_produksi);
        $this->assertSame('melebihi_target', $record2->status_target);
        $this->assertSame(25, $record2->total_hasil_pcs);
        // Rumus SRS Subbab 3.4.2 dengan bobot divisi Penjahit (40%):
        // tarif_pokok_divisi = 22.000 * 40% = 8.800 -> 20 * 8.800 = 176.000
        // tarif_bonus_divisi = 3.500 * 40% = 1.400 -> 5 * 1.400 = 7.000
        $this->assertSame(176000.0, $record2->estimasi_gaji_pokok);
        $this->assertSame(7000.0, $record2->estimasi_bonus_lembur);
        $this->assertSame(183000.0, $record2->estimasi_total_upah);
    }

    public function test_non_aktif_karyawan_is_automatically_rejected_on_target_assignment(): void
    {
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanNonAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 25,
                'realisasi_target_pcs' => 0,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['karyawan_id']);

        $this->assertDatabaseCount('target_produksis', 0);
    }

    public function test_cancelled_order_duplicate_and_quota_overflow_are_rejected(): void
    {
        // 1) Pesanan dibatalkan ditolak
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailDibatalkan->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 15,
                'realisasi_target_pcs' => 0,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['detail_pesanan_id']);

        // 2) Total hasil melebihi sisa kuota item pesanan (kuota 40 pcs, input 35 + 10 = 45 pcs) ditolak
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 35,
                'realisasi_target_pcs' => 35,
                'pcs_tambahan_lembur' => 10,
            ])
            ->assertSessionHasErrors(['realisasi_target_pcs']);

        // 3) Input valid pertama (30 pcs dari kuota 40 pcs -> sisa 10 pcs)
        TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 30,
            'realisasi_target_pcs' => 30,
            'pcs_tambahan_lembur' => 0,
        ]);

        // 4) Duplikasi (karyawan + detail_pesanan + tanggal sama) ditolak
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 5,
                'realisasi_target_pcs' => 5,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['karyawan_id']);

        // 5) Hari berikutnya input 12 pcs saat sisa kuota tinggal 10 pcs -> ditolak
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-17',
                'target_pcs' => 12,
                'realisasi_target_pcs' => 12,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['realisasi_target_pcs']);

        $this->assertDatabaseCount('target_produksis', 1);
    }

    public function test_admin_can_update_cancel_and_delete_target_produksi(): void
    {
        $record = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 25,
            'realisasi_target_pcs' => 0,
            'pcs_tambahan_lembur' => 0,
        ]);

        // Update realisasi normal = 25 -> otomatis jadi 'tercapai'
        $this->actingAs($this->admin)
            ->put(route('target-produksi.update', $record), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 25,
                'realisasi_target_pcs' => 25,
                'pcs_tambahan_lembur' => 0,
                'status_target' => 'auto',
                'catatan' => 'Selesai tepat target',
            ])
            ->assertRedirect(route('target-produksi.index', ['tanggal' => '2026-12-16']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('target_produksis', [
            'id' => $record->id,
            'realisasi_target_pcs' => 25,
            'status_target' => 'tercapai',
        ]);

        // Ubah status menjadi dibatalkan
        $this->actingAs($this->admin)
            ->put(route('target-produksi.update', $record), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 25,
                'realisasi_target_pcs' => 0,
                'pcs_tambahan_lembur' => 0,
                'status_target' => 'dibatalkan',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('target_produksis', [
            'id' => $record->id,
            'status_target' => 'dibatalkan',
        ]);

        // Hapus catatan
        $this->actingAs($this->admin)
            ->delete(route('target-produksi.destroy', $record))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('target_produksis', ['id' => $record->id]);
    }

    public function test_admin_can_run_bulk_actions_and_export_csv(): void
    {
        $r1 = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 25,
            'realisasi_target_pcs' => 25,
            'pcs_tambahan_lembur' => 5,
        ]);

        $r2 = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailKedua->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 18,
            'pcs_tambahan_lembur' => 0,
        ]);

        // Export CSV
        $exportRes = $this->actingAs($this->admin)
            ->get(route('target-produksi.export', ['tanggal' => '2026-12-16']));

        $exportRes->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $exportRes->streamedContent();
        $this->assertStringContainsString($r1->kode_produksi, $csv);
        $this->assertStringContainsString('Ahmad Fauzi', $csv);
        $this->assertStringContainsString('SPK-2026-0101', $csv);

        // Bulk cancel
        $this->actingAs($this->admin)
            ->post(route('target-produksi.bulk-action'), [
                'action' => 'cancel',
                'ids' => [$r1->id],
            ])
            ->assertRedirect(route('target-produksi.index'));

        $this->assertDatabaseHas('target_produksis', ['id' => $r1->id, 'status_target' => 'dibatalkan']);

        // Bulk delete
        $this->actingAs($this->admin)
            ->post(route('target-produksi.bulk-action'), [
                'action' => 'delete',
                'ids' => [$r1->id, $r2->id],
            ])
            ->assertRedirect(route('target-produksi.index'));

        $this->assertDatabaseCount('target_produksis', 0);
    }

    public function test_karyawan_and_pesanan_with_production_records_are_protected_from_deletion(): void
    {
        TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 25,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        // Hapus karyawan dengan catatan produksi ditolak ramah (bukan SQL 500)
        $this->actingAs($this->admin)
            ->delete(route('karyawan.destroy', $this->karyawanAktif))
            ->assertRedirect(route('karyawan.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('karyawans', ['id' => $this->karyawanAktif->id]);

        // Hapus pesanan yang sudah punya catatan produksi ditolak ramah
        $this->actingAs($this->admin)
            ->delete(route('pesanan.destroy', $this->pesananAktif))
            ->assertRedirect(route('pesanan.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pesanans', ['id' => $this->pesananAktif->id]);
    }

    public function test_quota_is_tracked_independently_per_division_and_filterable_by_bagian(): void
    {
        $karyawanCutting = Karyawan::create([
            'nomor_identitas' => 'KRY-003',
            'nama_lengkap' => 'Joko Cutting',
            'no_hp' => '081234567895',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => '2025-01-15',
        ]);

        // Divisi Cutting menyelesaikan penuh 40/40 Pcs pada detailPertama
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $karyawanCutting->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 40,
                'realisasi_target_pcs' => 40,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertRedirect();

        // Divisi Penjahit tetap memiliki kuota penuh 40 Pcs (tidak terblokir oleh Cutting!)
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 30,
                'realisasi_target_pcs' => 30,
                'pcs_tambahan_lembur' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Namun jika Cutting mencoba input lagi hari berikutnya pada item yang kuota Cutting-nya sudah 0 -> ditolak!
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $karyawanCutting->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-17',
                'target_pcs' => 5,
                'realisasi_target_pcs' => 5,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['realisasi_target_pcs']);

        // Filter ?bagian=Cutting hanya menampilkan catatan Cutting
        $cuttingRecord = TargetProduksi::where('karyawan_id', $karyawanCutting->id)->firstOrFail();
        $penjahitRecord = TargetProduksi::where('karyawan_id', $this->karyawanAktif->id)->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('target-produksi.index', ['tanggal' => '2026-12-16', 'bagian' => 'Cutting']))
            ->assertOk()
            ->assertSee($cuttingRecord->kode_produksi)
            ->assertDontSee($penjahitRecord->kode_produksi);
    }

    public function test_target_pcs_cannot_exceed_remaining_quota_and_normal_cannot_exceed_target(): void
    {
        // 1) Target harian (45 Pcs) melebihi kuota item (40 Pcs) meski realisasi 0 -> ditolak
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 45,
                'realisasi_target_pcs' => 0,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['target_pcs']);

        // 2) Hasil normal (30 Pcs) melebihi target harian (25 Pcs) -> ditolak (harus masuk hasil ekstra)
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 25,
                'realisasi_target_pcs' => 30,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['realisasi_target_pcs']);

        // 3) Simpan valid: target 25, normal 25, ekstra 5 (total 30 <= 40)
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 25,
                'realisasi_target_pcs' => 25,
                'pcs_tambahan_lembur' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $record = TargetProduksi::firstOrFail();

        // 4) Update juga menolak hasil normal > target harian
        $this->actingAs($this->admin)
            ->put(route('target-produksi.update', $record), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-16',
                'target_pcs' => 20,
                'realisasi_target_pcs' => 25,
                'pcs_tambahan_lembur' => 0,
                'status_target' => 'auto',
            ])
            ->assertSessionHasErrors(['realisasi_target_pcs']);
    }

    public function test_dashboard_displays_dynamic_daily_production_with_date_and_bagian_filters(): void
    {
        $karyawanCutting = Karyawan::create([
            'nomor_identitas' => 'KRY-004',
            'nama_lengkap' => 'Sari Pemotong',
            'no_hp' => '081234567896',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => '2025-01-15',
        ]);

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => $today,
            'target_pcs' => 25,
            'realisasi_target_pcs' => 25,
            'pcs_tambahan_lembur' => 5,
        ]);

        TargetProduksi::create([
            'karyawan_id' => $karyawanCutting->id,
            'detail_pesanan_id' => $this->detailKedua->id,
            'tanggal_produksi' => $yesterday,
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        // Default Dashboard menampilkan produksi hari ini
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas Produksi Harian Karyawan')
            ->assertSee('Ahmad Fauzi')
            ->assertDontSee('Sari Pemotong');

        // Pilih tanggal kemarin menampilkan produksi kemarin
        $this->actingAs($this->admin)
            ->get(route('dashboard', ['tanggal' => $yesterday]))
            ->assertOk()
            ->assertSee('Sari Pemotong')
            ->assertDontSee('Ahmad Fauzi');

        // Filter bagian pada hari ini
        $this->actingAs($this->admin)
            ->get(route('dashboard', ['tanggal' => $today, 'bagian' => 'Cutting']))
            ->assertOk()
            ->assertDontSee('Ahmad Fauzi');

        $this->actingAs($this->admin)
            ->get(route('dashboard', ['tanggal' => $today, 'bagian' => 'Penjahit']))
            ->assertOk()
            ->assertSee('Ahmad Fauzi');
    }

    public function test_completed_order_production_history_and_calendar_active_dates_are_displayed(): void
    {
        $pesananSelesai = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0999',
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal_pesanan' => now()->subDays(20)->toDateString(),
            'deadline_produksi' => now()->subDays(3)->toDateString(),
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => 'dikirim',
            'tahap_produksi' => 'terkirim',
            'progres_persen' => 100,
        ]);

        $detailSelesai = DetailPesanan::create([
            'pesanan_id' => $pesananSelesai->id,
            'katalog_produk_id' => $this->produk->id,
            'nama_item' => 'Polo Shirt Historis',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 50,
            'tarif_borongan_pokok' => 20000,
            'tarif_bonus_lembur' => 4000,
        ]);

        $pastDate1 = now()->subDays(15)->toDateString();
        $pastDate2 = now()->subDays(14)->toDateString();

        $r1 = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $detailSelesai->id,
            'tanggal_produksi' => $pastDate1,
            'target_pcs' => 25,
            'realisasi_target_pcs' => 25,
            'pcs_tambahan_lembur' => 5,
        ]);

        $r2 = TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $detailSelesai->id,
            'tanggal_produksi' => $pastDate2,
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        // Buka riwayat pesanan selesai/dikirim di halaman Produksi
        $this->actingAs($this->admin)
            ->get(route('target-produksi.index', ['tanggal' => 'all', 'pesanan_id' => $pesananSelesai->id]))
            ->assertOk()
            ->assertSee('KUOTA PESANAN (SPK)')
            ->assertSee('PROGRES PENYELESAIAN PESANAN')
            ->assertSee('RIWAYAT PENGERJAAN PESANAN')
            ->assertSee('SPK-2026-0999')
            ->assertSee('Dikirim')
            ->assertSee($r1->kode_produksi)
            ->assertSee($r2->kode_produksi)
            ->assertSee('Ahmad Fauzi')
            ->assertSee($pastDate1)
            ->assertSee($pastDate2);

        // Mode filter 1 SPK + 1 Divisi menampilkan KPI khusus divisi
        $this->actingAs($this->admin)
            ->get(route('target-produksi.index', ['tanggal' => 'all', 'pesanan_id' => $pesananSelesai->id, 'bagian' => 'Penjahit']))
            ->assertOk()
            ->assertSee('TARGET DIVISI PENJAHIT')
            ->assertSee('HASIL DIVISI PENJAHIT');

        // Kalender Dashboard menyertakan tanggal produksi historis dalam data-active-dates
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('dashboardCalendarPicker')
            ->assertSee($pastDate1)
            ->assertSee($pastDate2);
    }

    public function test_division_workflow_order_and_automatic_pesanan_progress_sync(): void
    {
        $this->assertSame(
            ['Cutting', 'Bordir', 'Penjahit', 'Finishing', 'Tukang Press'],
            array_keys(Karyawan::BAGIAN_OPTIONS)
        );

        $cutting = Karyawan::create([
            'nomor_identitas' => 'KRY-010',
            'nama_lengkap' => 'Tukang Potong Sync',
            'no_hp' => '081234567800',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => '2025-01-10',
        ]);

        // Detail 1 (40) + Detail 2 (30) = 70 pcs total pesananAktif.
        // Cutting 70/70 (100%) -> rata-rata 5 divisi = 20%, tahap = potong_kain
        TargetProduksi::create([
            'karyawan_id' => $cutting->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 40,
            'realisasi_target_pcs' => 40,
            'pcs_tambahan_lembur' => 0,
        ]);
        TargetProduksi::create([
            'karyawan_id' => $cutting->id,
            'detail_pesanan_id' => $this->detailKedua->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 30,
            'realisasi_target_pcs' => 30,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->pesananAktif->refresh();
        $this->assertSame(20, $this->pesananAktif->progres_persen);
        $this->assertSame('potong_kain', $this->pesananAktif->tahap_produksi);

        // Tambah realisasi Penjahit 35/70 (50%) -> rata-rata = (100+0+50+0+0)/5 = 30%, tahap = jahit_perakitan
        TargetProduksi::create([
            'karyawan_id' => $this->karyawanAktif->id,
            'detail_pesanan_id' => $this->detailPertama->id,
            'tanggal_produksi' => '2026-12-17',
            'target_pcs' => 35,
            'realisasi_target_pcs' => 35,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->pesananAktif->refresh();
        $this->assertSame(30, $this->pesananAktif->progres_persen);
        $this->assertSame('jahit_perakitan', $this->pesananAktif->tahap_produksi);
    }

    public function test_seeded_production_history_strictly_respects_daily_stage_order(): void
    {
        TargetProduksi::query()->delete();
        DetailPesanan::query()->delete();
        Pesanan::query()->delete();
        Pelanggan::query()->delete();
        KatalogProduk::query()->delete();
        Karyawan::query()->delete();

        $this->seed([
            \Database\Seeders\KaryawanSeeder::class,
            \Database\Seeders\PelangganSeeder::class,
            \Database\Seeders\KategoriProdukSeeder::class,
            \Database\Seeders\KatalogProdukSeeder::class,
            \Database\Seeders\PesananSeeder::class,
            \Database\Seeders\TargetProduksiSeeder::class,
        ]);

        $seededOrders = Pesanan::with('detailPesanans.targetProduksis.karyawan')
            ->where('kode_pesanan', 'like', 'SPK-2026-000%')
            ->get();

        $this->assertGreaterThanOrEqual(5, $seededOrders->count());

        foreach ($seededOrders as $order) {
            foreach ($order->detailPesanans as $detail) {
                $records = $detail->targetProduksis
                    ->where('status_target', '!=', 'dibatalkan')
                    ->sortBy('tanggal_produksi');

                $cum = [
                    'Cutting' => 0,
                    'Bordir' => 0,
                    'Penjahit' => 0,
                    'Finishing' => 0,
                    'Tukang Press' => 0,
                ];

                foreach ($records->groupBy(fn ($r) => $r->tanggal_produksi->toDateString()) as $date => $dayRecords) {
                    foreach ($dayRecords as $r) {
                        $bag = $r->karyawan?->bagian;
                        if ($bag && array_key_exists($bag, $cum)) {
                            $cum[$bag] += $r->total_hasil_pcs;
                        }
                    }

                    $this->assertLessThanOrEqual($detail->jumlah_pesanan, $cum['Cutting'], "{$order->kode_pesanan} {$date} Cutting");
                    $this->assertLessThanOrEqual($cum['Cutting'], $cum['Bordir'], "{$order->kode_pesanan} {$date} Bordir > Cutting");
                    $this->assertLessThanOrEqual($cum['Bordir'], $cum['Penjahit'], "{$order->kode_pesanan} {$date} Penjahit > Bordir");
                    $this->assertLessThanOrEqual($cum['Penjahit'], $cum['Finishing'], "{$order->kode_pesanan} {$date} Finishing > Penjahit");
                    $this->assertLessThanOrEqual($cum['Finishing'], $cum['Tukang Press'], "{$order->kode_pesanan} {$date} Press > Finishing");
                }
            }
        }
    }

    public function test_create_modal_and_store_exclude_completed_and_shipped_orders(): void
    {
        $pesananSelesai = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0881',
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal_pesanan' => '2026-12-01',
            'deadline_produksi' => '2026-12-15',
            'metode_penyerahan' => 'ambil_workshop',
            'status_pesanan' => 'selesai',
            'tahap_produksi' => 'siap_kirim',
            'progres_persen' => 100,
        ]);

        $detailSelesai = DetailPesanan::create([
            'pesanan_id' => $pesananSelesai->id,
            'katalog_produk_id' => $this->produk->id,
            'nama_item' => 'Item Sudah Selesai',
            'metode_ukur' => 'size_matrix',
            'jumlah_pesanan' => 50,
            'tarif_borongan_pokok' => 25000,
            'tarif_bonus_lembur' => 5000,
        ]);

        $pesananDikirim = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0882',
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal_pesanan' => '2026-12-01',
            'deadline_produksi' => '2026-12-10',
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => 'dikirim',
            'tahap_produksi' => 'terkirim',
            'progres_persen' => 100,
        ]);

        $detailDikirim = DetailPesanan::create([
            'pesanan_id' => $pesananDikirim->id,
            'katalog_produk_id' => $this->produk->id,
            'nama_item' => 'Item Sudah Dikirim',
            'metode_ukur' => 'size_matrix',
            'jumlah_pesanan' => 50,
            'tarif_borongan_pokok' => 25000,
            'tarif_bonus_lembur' => 5000,
        ]);

        // 1) Server menolak store target baru untuk pesanan selesai & dikirim
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $detailSelesai->id,
                'tanggal_produksi' => '2026-12-20',
                'target_pcs' => 10,
                'realisasi_target_pcs' => 10,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['detail_pesanan_id']);

        $this->actingAs($this->admin)
            ->post(route('target-produksi.store'), [
                'karyawan_id' => $this->karyawanAktif->id,
                'detail_pesanan_id' => $detailDikirim->id,
                'tanggal_produksi' => '2026-12-20',
                'target_pcs' => 10,
                'realisasi_target_pcs' => 10,
                'pcs_tambahan_lembur' => 0,
            ])
            ->assertSessionHasErrors(['detail_pesanan_id']);

        // 2) Dropdown modal Create hanya menampilkan SPK aktif (bukan selesai / dikirim)
        $res = $this->actingAs($this->admin)->get(route('target-produksi.index'));
        $res->assertOk();

        $html = $res->getContent();
        preg_match('/<select[^>]*id="create_detail_pesanan_id"[^>]*>(.*?)<\/select>/s', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? '');
        $createSelectHtml = $matches[1];

        $this->assertStringContainsString('SPK-2026-0101', $createSelectHtml);
        $this->assertStringNotContainsString('SPK-2026-0881', $createSelectHtml);
        $this->assertStringNotContainsString('SPK-2026-0882', $createSelectHtml);
    }

    public function test_store_batch_saves_multiple_employees_and_enforces_combined_division_quota(): void
    {
        $penjahitKedua = Karyawan::create([
            'nomor_identitas' => 'KRY-905',
            'nama_lengkap' => 'Siti Batch',
            'no_hp' => '081234560905',
            'bagian' => 'Penjahit',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-03-01',
        ]);

        $cuttingAktif = Karyawan::create([
            'nomor_identitas' => 'KRY-906',
            'nama_lengkap' => 'Joko Batch',
            'no_hp' => '081234560906',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-03-01',
        ]);

        // 1) Simpan batch 3 karyawan (Cutting 30 pcs + 2 Penjahit masing-masing 15 pcs = 30 pcs <= kuota 40 pcs)
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store-batch'), [
                '_form_type' => 'create',
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-22',
                'entries' => [
                    [
                        'karyawan_id' => $cuttingAktif->id,
                        'target_pcs' => 30,
                        'realisasi_target_pcs' => 30,
                        'pcs_tambahan_lembur' => 0,
                        'catatan' => 'Cutting batch 1',
                    ],
                    [
                        'karyawan_id' => $this->karyawanAktif->id,
                        'target_pcs' => 15,
                        'realisasi_target_pcs' => 15,
                        'pcs_tambahan_lembur' => 0,
                        'catatan' => 'Jahit A',
                    ],
                    [
                        'karyawan_id' => $penjahitKedua->id,
                        'target_pcs' => 15,
                        'realisasi_target_pcs' => 15,
                        'pcs_tambahan_lembur' => 0,
                        'catatan' => 'Jahit B',
                    ],
                ],
            ])
            ->assertRedirect(route('target-produksi.index', ['tanggal' => '2026-12-22']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('target_produksis', 3);

        // 2) Sisa kuota Penjahit sekarang tinggal 10 pcs (40 - 30).
        //    Jika 2 Penjahit masing-masing input 8 pcs (individu <= 10, tapi gabungan 16 > 10) -> WAJIB DITOLAK & 0 baris baru masuk!
        $this->actingAs($this->admin)
            ->post(route('target-produksi.store-batch'), [
                '_form_type' => 'create',
                'detail_pesanan_id' => $this->detailPertama->id,
                'tanggal_produksi' => '2026-12-23',
                'entries' => [
                    [
                        'karyawan_id' => $this->karyawanAktif->id,
                        'target_pcs' => 8,
                        'realisasi_target_pcs' => 8,
                        'pcs_tambahan_lembur' => 0,
                    ],
                    [
                        'karyawan_id' => $penjahitKedua->id,
                        'target_pcs' => 8,
                        'realisasi_target_pcs' => 8,
                        'pcs_tambahan_lembur' => 0,
                    ],
                ],
            ])
            ->assertSessionHasErrors(['entries']);

        $this->assertDatabaseCount('target_produksis', 3);
    }
}
