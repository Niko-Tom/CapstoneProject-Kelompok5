<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Penggajian;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenggajianTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Karyawan $penjahit;
    private Karyawan $cutting;
    private DetailPesanan $detailKemeja;
    private DetailPesanan $detailCelana;

    protected function setUp(): void
    {
        parent::setUp();
        Penggajian::clearBobotCache();

        $this->admin = User::factory()->create([
            'username' => 'admin_payroll',
            'name' => 'Admin Payroll',
            'email' => 'payroll@prastymandiri.com',
            'role' => 'admin',
        ]);

        $this->penjahit = Karyawan::create([
            'nomor_identitas' => 'KRY-001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '081234567890',
            'bagian' => 'Penjahit',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-01-10',
        ]);

        $this->cutting = Karyawan::create([
            'nomor_identitas' => 'KRY-003',
            'nama_lengkap' => 'Joko Santoso',
            'no_hp' => '081234567891',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-01-10',
        ]);

        $pelanggan = Pelanggan::create([
            'kode_instansi' => 'INST-001',
            'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
            'kategori' => 'Dinas / Pemda',
            'wilayah' => 'Yogyakarta',
            'alamat' => 'Jl. Babarsari No. 30',
            'nama_kontak_person' => 'Bpk. Hendra',
            'no_hp_wa' => '081234567892',
            'email' => 'dishub@diy.go.id',
            'estimasi_anggota' => 100,
            'status_aktif' => 'aktif',
        ]);

        $produk = KatalogProduk::create([
            'kode_produk' => 'PRD-001',
            'nama_produk' => 'Kemeja PDH',
            'jenis_item' => 'produk',
            'kategori' => 'Kemeja & Seragam Kerja',
            'deskripsi_spesifikasi' => 'Kemeja seragam dinas',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 12,
            'status_aktif' => 'aktif',
            'tampil_publik' => true,
            'urutan_tampil' => 1,
        ]);

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0501',
            'pelanggan_id' => $pelanggan->id,
            'tanggal_pesanan' => '2026-12-01',
            'deadline_produksi' => '2026-12-30',
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => 'dalam_proses',
            'tahap_produksi' => 'jahit_perakitan',
            'progres_persen' => 50,
        ]);

        $this->detailKemeja = DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'katalog_produk_id' => $produk->id,
            'nama_item' => 'Kemeja PDH Pria',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 100,
            'tarif_borongan_pokok' => 25000,
            'tarif_bonus_lembur' => 5000,
        ]);

        $this->detailCelana = DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'katalog_produk_id' => $produk->id,
            'nama_item' => 'Celana PDH',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 100,
            'tarif_borongan_pokok' => 20000,
            'tarif_bonus_lembur' => 4000,
        ]);
    }

    public function test_guest_cannot_access_penggajian_routes(): void
    {
        $slip = Penggajian::create([
            'karyawan_id' => $this->penjahit->id,
            'periode_mulai' => '2026-12-10',
            'periode_selesai' => '2026-12-15',
            'tanggal_penggajian' => '2026-12-16',
            'jumlah_pcs_target_selesai' => 10,
            'tarif_borongan' => 25000,
            'gaji_pokok' => 250000,
            'jumlah_pcs_lembur' => 0,
            'tarif_bonus_lembur' => 0,
            'bonus_lembur' => 0,
            'total_penghasilan' => 250000,
            'status_pembayaran' => 'pending',
        ]);

        $this->get(route('penggajian.index'))->assertRedirect(route('login'));
        $this->get(route('penggajian.export'))->assertRedirect(route('login'));
        $this->put(route('penggajian.bobot.update'), [])->assertRedirect(route('login'));
        $this->post(route('penggajian.generate'), [])->assertRedirect(route('login'));
        $this->get(route('penggajian.show', $slip))->assertRedirect(route('login'));
        $this->get(route('penggajian.slip', $slip))->assertRedirect(route('login'));
        $this->put(route('penggajian.update', $slip), [])->assertRedirect(route('login'));
        $this->post(route('penggajian.recalculate', $slip))->assertRedirect(route('login'));
        $this->patch(route('penggajian.mark-paid', $slip))->assertRedirect(route('login'));
        $this->delete(route('penggajian.destroy', $slip))->assertRedirect(route('login'));
    }

    public function test_generate_payroll_calculates_exact_srs_formula_and_prevents_double_payroll(): void
    {
        // Penjahit mengerjakan 2 item berbeda dengan tarif berbeda:
        // 1) Kemeja: 20 normal * 25.000 = 500.000; 5 lembur * 5.000 = 25.000 -> 525.000
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-15',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 5,
        ]);

        // 2) Celana: 15 normal * 20.000 = 300.000; 2 lembur * 4.000 = 8.000 -> 308.000
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailCelana->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 15,
            'pcs_tambahan_lembur' => 2,
        ]);

        // 3) Catatan target pagi dengan realisasi 0 -> TIDAK boleh ikut digaji!
        TargetProduksi::create([
            'karyawan_id' => $this->cutting->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 30,
            'realisasi_target_pcs' => 0,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-12-14',
                'periode_selesai' => '2026-12-18',
                'tanggal_penggajian' => '2026-12-19',
                'metode_pembayaran' => 'Transfer Bank',
                'catatan' => 'Penggajian pekan 3 Desember',
            ])
            ->assertRedirect(route('penggajian.index', ['periode' => '2026-12-14|2026-12-18']))
            ->assertSessionHas('success');

        // Hanya 1 slip tercipta (untuk Penjahit; Cutting yang realisasi 0 tidak dibuatkan slip)
        $this->assertDatabaseCount('penggajians', 1);
        $this->assertDatabaseCount('penggajian_details', 2);

        // Bobot Penjahit = 40%:
        // Kemeja: 20 * (25.000 * 40% = 10.000) = 200.000; 5 * (5.000 * 40% = 2.000) = 10.000
        // Celana: 15 * (20.000 * 40% = 8.000) = 120.000; 2 * (4.000 * 40% = 1.600) = 3.200
        // Total gaji pokok = 320.000; total bonus = 13.200; total = 333.200
        $slip = Penggajian::with('details')->firstOrFail();
        $this->assertSame($this->penjahit->id, $slip->karyawan_id);
        $this->assertSame(35, $slip->jumlah_pcs_target_selesai);
        $this->assertSame(7, $slip->jumlah_pcs_lembur);
        $this->assertSame(320000.0, (float) $slip->gaji_pokok);
        $this->assertSame(13200.0, (float) $slip->bonus_lembur);
        $this->assertSame(333200.0, (float) $slip->total_penghasilan);
        $this->assertSame('pending', $slip->status_pembayaran);
        $this->assertMatchesRegularExpression('/^SLIP-202612-\d{4}$/', $slip->kode_slip);

        // Anti double-payroll: generate ulang pada periode sama ditolak (tidak ada catatan belum digaji)
        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-12-14',
                'periode_selesai' => '2026-12-18',
                'tanggal_penggajian' => '2026-12-19',
            ])
            ->assertRedirect(route('penggajian.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('penggajians', 1);
    }

    public function test_show_print_recalculate_update_mark_paid_and_locking_rules(): void
    {
        $tp1 = TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-15',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-12-14',
                'periode_selesai' => '2026-12-18',
                'tanggal_penggajian' => '2026-12-19',
            ])
            ->assertRedirect(route('penggajian.index', ['periode' => '2026-12-14|2026-12-18']));

        $slip = Penggajian::firstOrFail();

        // 1) Tampilkan halaman rincian & cetak slip
        $this->actingAs($this->admin)
            ->get(route('penggajian.show', $slip))
            ->assertOk()
            ->assertSee('Rincian Penggajian Karyawan')
            ->assertSee($slip->kode_slip)
            ->assertSee('Ahmad Fauzi')
            ->assertSee('SPK-2026-0501');

        $this->actingAs($this->admin)
            ->get(route('penggajian.slip', $slip))
            ->assertOk()
            ->assertSee('SLIP GAJI KARYAWAN BORONGAN')
            ->assertSee($slip->kode_slip);

        // 2) Catatan produksi yang sudah masuk slip terkunci dari edit & hapus
        $this->actingAs($this->admin)
            ->put(route('target-produksi.update', $tp1), [
                'karyawan_id' => $this->penjahit->id,
                'detail_pesanan_id' => $this->detailKemeja->id,
                'tanggal_produksi' => '2026-12-15',
                'target_pcs' => 20,
                'realisasi_target_pcs' => 18,
                'pcs_tambahan_lembur' => 0,
                'status_target' => 'auto',
            ])
            ->assertSessionHasErrors(['target_pcs']);

        $this->actingAs($this->admin)
            ->delete(route('target-produksi.destroy', $tp1))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('target_produksis', ['id' => $tp1->id]);

        // 3) Tambah produksi susulan pada periode sama, lalu jalankan Hitung Ulang (recalculate)
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 10,
            'realisasi_target_pcs' => 10,
            'pcs_tambahan_lembur' => 2,
        ]);

        $this->actingAs($this->admin)
            ->post(route('penggajian.recalculate', $slip))
            ->assertRedirect(route('penggajian.show', $slip))
            ->assertSessionHas('success');

        $slip->refresh();
        // Bobot Penjahit 40%: (20+10)*10.000 = 300.000 + 2*2.000 = 4.000 -> 304.000
        $this->assertSame(30, $slip->jumlah_pcs_target_selesai);
        $this->assertSame(2, $slip->jumlah_pcs_lembur);
        $this->assertSame(304000.0, (float) $slip->total_penghasilan);

        // 4) Update potongan 50.000 -> total jadi 254.000
        $this->actingAs($this->admin)
            ->put(route('penggajian.update', $slip), [
                'tanggal_penggajian' => '2026-12-19',
                'potongan' => 50000,
                'metode_pembayaran' => 'Tunai',
                'catatan' => 'Potongan kasbon',
            ])
            ->assertRedirect(route('penggajian.show', $slip))
            ->assertSessionHas('success');

        $slip->refresh();
        $this->assertSame(254000.0, (float) $slip->total_penghasilan);

        // 5) Tandai Sudah Dibayar -> terkunci dari update & delete
        $this->actingAs($this->admin)
            ->patch(route('penggajian.mark-paid', $slip), ['metode_pembayaran' => 'Transfer Bank'])
            ->assertRedirect(route('penggajian.show', $slip))
            ->assertSessionHas('success');

        $slip->refresh();
        $this->assertSame('dibayar', $slip->status_pembayaran);
        $this->assertNotNull($slip->tanggal_dibayar);

        $this->actingAs($this->admin)
            ->delete(route('penggajian.destroy', $slip))
            ->assertRedirect(route('penggajian.show', $slip))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('penggajians', ['id' => $slip->id]);
    }

    public function test_deleting_pending_slip_releases_production_records_and_filters_export_work(): void
    {
        $tp = TargetProduksi::create([
            'karyawan_id' => $this->cutting->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-15',
            'target_pcs' => 30,
            'realisasi_target_pcs' => 30,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-12-14',
                'periode_selesai' => '2026-12-18',
                'tanggal_penggajian' => '2026-12-19',
            ]);

        $slip = Penggajian::firstOrFail();

        // Filter & Export CSV
        $this->actingAs($this->admin)
            ->get(route('penggajian.index', ['bagian' => 'Cutting', 'status' => 'pending', 'q' => 'Joko']))
            ->assertOk()
            ->assertSee($slip->kode_slip)
            ->assertSee('Joko Santoso');

        $exportRes = $this->actingAs($this->admin)
            ->get(route('penggajian.export', ['bagian' => 'Cutting']));
        $exportRes->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($slip->kode_slip, $exportRes->streamedContent());

        // Hapus slip pending -> catatan produksi terbuka kembali (siapDigaji)
        $this->actingAs($this->admin)
            ->delete(route('penggajian.destroy', $slip))
            ->assertRedirect(route('penggajian.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('penggajians', ['id' => $slip->id]);
        $this->assertTrue(TargetProduksi::siapDigaji()->whereKey($tp->id)->exists());
    }

    public function test_dynamic_division_weights_validation_audit_immutability_and_recalculate(): void
    {
        // 1) Buat 2 slip dengan bobot default (Penjahit 40%, Cutting 18%):
        //    - Penjahit (paid/dibayar): 20 pcs * (25.000 * 40% = 10.000) = 200.000
        //    - Cutting (pending):       20 pcs * (25.000 * 18% = 4.500)  = 90.000
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-10',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        TargetProduksi::create([
            'karyawan_id' => $this->cutting->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-10',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)->post(route('penggajian.generate'), [
            'periode_mulai' => '2026-12-08',
            'periode_selesai' => '2026-12-12',
            'tanggal_penggajian' => '2026-12-13',
        ]);

        $paidSlip = Penggajian::where('karyawan_id', $this->penjahit->id)->firstOrFail();
        $pendingSlip = Penggajian::where('karyawan_id', $this->cutting->id)->firstOrFail();

        $this->assertSame(200000.0, (float) $paidSlip->total_penghasilan);
        $this->assertSame(90000.0, (float) $pendingSlip->total_penghasilan);

        // Tandai slip Penjahit sebagai Sudah Dibayar
        $this->actingAs($this->admin)->patch(route('penggajian.mark-paid', $paidSlip));
        $paidSlip->refresh();
        $this->assertSame('dibayar', $paidSlip->status_pembayaran);

        // 2) Tolak bobot jika total != 100% (misal 95%)
        $this->actingAs($this->admin)
            ->put(route('penggajian.bobot.update'), [
                '_form_type' => 'bobot',
                'bobot' => [
                    'Cutting' => 15,
                    'Bordir' => 15,
                    'Penjahit' => 50,
                    'Finishing' => 10,
                    'Tukang Press' => 5,
                ],
            ])
            ->assertSessionHasErrors(['bobot_total']);

        // 3) Simpan bobot baru yang tepat 100% (Cutting 15%, Bordir 15%, Penjahit 50%, Finishing 10%, Tukang Press 10%)
        $this->actingAs($this->admin)
            ->put(route('penggajian.bobot.update'), [
                '_form_type' => 'bobot',
                'bobot' => [
                    'Cutting' => 15,
                    'Bordir' => 15,
                    'Penjahit' => 50,
                    'Finishing' => 10,
                    'Tukang Press' => 10,
                ],
            ])
            ->assertRedirect(route('penggajian.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bobot_divisis', ['bagian' => 'Cutting', 'persentase' => 15.00]);
        $this->assertDatabaseHas('bobot_divisis', ['bagian' => 'Penjahit', 'persentase' => 50.00]);
        $this->assertSame(15.0, Penggajian::persenBobotDivisi('Cutting'));
        $this->assertSame(50.0, Penggajian::persenBobotDivisi('Penjahit'));

        // 4) Slip lama yang sudah Dibayar tetap terkunci di 200.000 (tidak berubah!)
        $paidSlip->refresh();
        $this->assertSame(200000.0, (float) $paidSlip->total_penghasilan);

        // 5) Slip Menunggu diperbarui ke bobot baru saat Hitung Ulang (20 * 25.000 * 15% = 75.000)
        $this->actingAs($this->admin)
            ->post(route('penggajian.recalculate', $pendingSlip))
            ->assertRedirect(route('penggajian.show', $pendingSlip))
            ->assertSessionHas('success');

        $pendingSlip->refresh();
        $this->assertSame(75000.0, (float) $pendingSlip->total_penghasilan);

        // 6) Slip baru & estimasi TargetProduksi otomatis pakai bobot baru (Penjahit 50%: 10 * 12.500 = 125.000)
        $tpBaru = TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-16',
            'target_pcs' => 10,
            'realisasi_target_pcs' => 10,
            'pcs_tambahan_lembur' => 0,
        ]);

        $tpBaru->load(['karyawan', 'detailPesanan']);
        $this->assertSame(125000.0, $tpBaru->estimasi_gaji_pokok);

        $this->actingAs($this->admin)->post(route('penggajian.generate'), [
            'periode_mulai' => '2026-12-15',
            'periode_selesai' => '2026-12-20',
            'tanggal_penggajian' => '2026-12-21',
        ]);

        $newSlip = Penggajian::where('karyawan_id', $this->penjahit->id)
            ->where('id', '!=', $paidSlip->id)
            ->firstOrFail();

        $this->assertSame(125000.0, (float) $newSlip->total_penghasilan);
    }

    public function test_generate_rejects_overlapping_period_and_allows_late_employee_on_exact_period(): void
    {
        // Batch 1 (07 Des – 13 Des) sudah ada
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-10',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)->post(route('penggajian.generate'), [
            'periode_mulai' => '2026-12-07',
            'periode_selesai' => '2026-12-13',
            'tanggal_penggajian' => '2026-12-14',
        ])->assertRedirect(route('penggajian.index', ['periode' => '2026-12-07|2026-12-13']));

        // Batch 2 (14 Des – 20 Des) sudah ada
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-18',
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)->post(route('penggajian.generate'), [
            'periode_mulai' => '2026-12-14',
            'periode_selesai' => '2026-12-20',
            'tanggal_penggajian' => '2026-12-21',
        ])->assertRedirect(route('penggajian.index', ['periode' => '2026-12-14|2026-12-20']));

        // Catatan baru belum digaji pada 21 Des & 28 Des
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-21',
            'target_pcs' => 15,
            'realisasi_target_pcs' => 15,
            'pcs_tambahan_lembur' => 0,
        ]);

        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-28',
            'target_pcs' => 15,
            'realisasi_target_pcs' => 15,
            'pcs_tambahan_lembur' => 0,
        ]);

        // 1) Admin mengirim rentang lebar yang overlap (29 Nov – 28 Des) -> WAJIB DITOLAK!
        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-11-29',
                'periode_selesai' => '2026-12-28',
                'tanggal_penggajian' => '2026-12-29',
            ])
            ->assertRedirect(route('penggajian.index'))
            ->assertSessionHasErrors(['periode_mulai']);

        $this->assertDatabaseCount('penggajians', 2);

        // 2) Admin mengirim rentang aman tanpa overlap (21 Des – 28 Des) -> BERHASIL!
        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-12-21',
                'periode_selesai' => '2026-12-28',
                'tanggal_penggajian' => '2026-12-29',
            ])
            ->assertRedirect(route('penggajian.index', ['periode' => '2026-12-21|2026-12-28']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('penggajians', 3);

        // 3) Catatan susulan untuk karyawan yg SUDAH punya slip di 21–28 Des -> ditolak (arahkan ke Hitung Ulang)
        TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-25',
            'target_pcs' => 10,
            'realisasi_target_pcs' => 10,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-12-21',
                'periode_selesai' => '2026-12-28',
                'tanggal_penggajian' => '2026-12-29',
                'karyawan_id' => $this->penjahit->id,
            ])
            ->assertRedirect(route('penggajian.index'))
            ->assertSessionHasErrors(['periode_mulai']);

        // 4) Karyawan lain (Cutting) yg BELUM punya slip di periode persis sama (21–28 Des) -> DIIZINKAN!
        TargetProduksi::create([
            'karyawan_id' => $this->cutting->id,
            'detail_pesanan_id' => $this->detailKemeja->id,
            'tanggal_produksi' => '2026-12-24',
            'target_pcs' => 25,
            'realisasi_target_pcs' => 25,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('penggajian.generate'), [
                'periode_mulai' => '2026-12-21',
                'periode_selesai' => '2026-12-28',
                'tanggal_penggajian' => '2026-12-29',
                'karyawan_id' => $this->cutting->id,
            ])
            ->assertRedirect(route('penggajian.index', ['periode' => '2026-12-21|2026-12-28']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('penggajians', 4);

        // 5) Verifikasi UI: setelah Cutting juga terdaftar di 21–28 Des, tombol Tambah Karyawan pada periode tsb disabled,
        //    serta default Periode Mulai baru otomatis = 2026-12-29 (1 hari setelah 2026-12-28)
        $indexRes = $this->actingAs($this->admin)
            ->get(route('penggajian.index', ['periode' => '2026-12-21|2026-12-28']));

        $indexRes->assertOk()
            ->assertSee('data-default-start="2026-12-29"', false)
            ->assertSee('id="btnOpenAddToPeriodModal"', false);
    }
}
