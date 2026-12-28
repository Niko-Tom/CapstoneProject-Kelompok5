<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Penggajian;
use App\Models\PenggajianDetail;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Karyawan $penjahit;
    private Karyawan $cutting;
    private Pesanan $pesanan;
    private DetailPesanan $detail;
    private TargetProduksi $produksiPenjahit;
    private TargetProduksi $produksiCutting;
    private Penggajian $slip;

    protected function setUp(): void
    {
        parent::setUp();
        Penggajian::clearBobotCache();

        $this->admin = User::factory()->create([
            'username' => 'admin_laporan',
            'name' => 'Admin Laporan',
            'email' => 'laporan@prastymandiri.com',
            'role' => 'admin',
        ]);

        $this->penjahit = Karyawan::create([
            'nomor_identitas' => 'KRY-101',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '081234567801',
            'bagian' => 'Penjahit',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-01-10',
        ]);

        $this->cutting = Karyawan::create([
            'nomor_identitas' => 'KRY-102',
            'nama_lengkap' => 'Joko Santoso',
            'no_hp' => '081234567802',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-02-10',
        ]);

        $pelanggan = Pelanggan::create([
            'kode_instansi' => 'INST-901',
            'nama_instansi' => 'Dinas Pendidikan Kab. Kulon Progo',
            'kategori' => 'Dinas / Pemda',
            'wilayah' => 'Kulon Progo',
            'alamat' => 'Jl. Sugiman No. 10',
            'nama_kontak_person' => 'Ibu Ratna',
            'no_hp_wa' => '081234567803',
            'email' => 'disdik@kulonprogokab.go.id',
            'estimasi_anggota' => 80,
            'status_aktif' => 'aktif',
        ]);

        $produk = KatalogProduk::create([
            'kode_produk' => 'PRD-901',
            'nama_produk' => 'Kemeja PDH Dinas',
            'jenis_item' => 'produk',
            'kategori' => 'Kemeja & Seragam Kerja',
            'deskripsi_spesifikasi' => 'American Drill premium',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 12,
            'status_aktif' => 'aktif',
            'tampil_publik' => true,
            'urutan_tampil' => 1,
        ]);

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $this->pesanan = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0901',
            'pelanggan_id' => $pelanggan->id,
            'tanggal_pesanan' => now()->subDays(5)->toDateString(),
            'deadline_produksi' => now()->addDays(10)->toDateString(),
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => 'dalam_proses',
            'tahap_produksi' => 'jahit_perakitan',
            'progres_persen' => 65,
        ]);

        $this->detail = DetailPesanan::create([
            'pesanan_id' => $this->pesanan->id,
            'katalog_produk_id' => $produk->id,
            'nama_item' => 'Kemeja PDH Lengan Panjang',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 80,
            'tarif_borongan_pokok' => 25000,
            'tarif_bonus_lembur' => 5000,
        ]);

        $this->produksiPenjahit = TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detail->id,
            'tanggal_produksi' => $today,
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 4,
        ]);

        $this->produksiCutting = TargetProduksi::create([
            'karyawan_id' => $this->cutting->id,
            'detail_pesanan_id' => $this->detail->id,
            'tanggal_produksi' => $yesterday,
            'target_pcs' => 30,
            'realisasi_target_pcs' => 30,
            'pcs_tambahan_lembur' => 0,
        ]);

        $this->slip = Penggajian::create([
            'karyawan_id' => $this->penjahit->id,
            'periode_mulai' => now()->subDays(6)->toDateString(),
            'periode_selesai' => $today,
            'tanggal_penggajian' => $today,
            'jumlah_pcs_target_selesai' => 20,
            'tarif_borongan' => 10000,
            'gaji_pokok' => 200000,
            'jumlah_pcs_lembur' => 4,
            'tarif_bonus_lembur' => 2000,
            'bonus_lembur' => 8000,
            'potongan' => 0,
            'total_penghasilan' => 208000,
            'status_pembayaran' => 'dibayar',
            'metode_pembayaran' => 'Transfer Bank',
        ]);

        PenggajianDetail::create([
            'penggajian_id' => $this->slip->id,
            'target_produksi_id' => $this->produksiPenjahit->id,
            'tanggal_produksi' => $today,
            'kode_pesanan' => $this->pesanan->kode_pesanan,
            'nama_item' => $this->detail->nama_item,
            'target_pcs' => 20,
            'jumlah_pcs_target_selesai' => 20,
            'tarif_borongan' => 10000,
            'jumlah_pcs_lembur' => 4,
            'tarif_bonus_lembur' => 2000,
        ]);
    }

    public function test_guest_cannot_access_laporan_routes(): void
    {
        $this->get(route('laporan.index'))->assertRedirect(route('login'));
        $this->get(route('laporan.export-excel'))->assertRedirect(route('login'));
        $this->get(route('laporan.print'))->assertRedirect(route('login'));
    }

    public function test_dashboard_displays_live_analytics_charts_and_payroll_summary(): void
    {
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tren Output Produksi 7 Hari')
            ->assertSee('Beban &amp; Output 5 Divisi (30 Hari)', false)
            ->assertSee('Buka Laporan &amp; Ekspor', false)
            ->assertSee('Rp 208.000');
    }

    public function test_laporan_index_renders_all_three_tabs_and_filters_accurately(): void
    {
        // Tab 1: Rekap Produksi Karyawan
        $this->actingAs($this->admin)
            ->get(route('laporan.index', ['tab' => 'produksi']))
            ->assertOk()
            ->assertSee('Rekapitulasi Produksi Harian Karyawan')
            ->assertSee('Lintas 5 divisi')
            ->assertSee('/karyawan')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Joko Santoso')
            ->assertSee('SPK-2026-0901')
            ->assertSee('54 Pcs'); // 24 (Penjahit) + 30 (Cutting)

        // Filter divisi khusus Cutting -> hanya Joko Santoso yang muncul
        $this->actingAs($this->admin)
            ->get(route('laporan.index', ['tab' => 'produksi', 'bagian' => 'Cutting']))
            ->assertOk()
            ->assertSee('Joko Santoso')
            ->assertDontSee('KRY-101');

        // Tab 2: Ringkasan Pesanan & SPK (termasuk Est. Omzet Katalog vs Borongan)
        $this->actingAs($this->admin)
            ->get(route('laporan.index', ['tab' => 'pesanan']))
            ->assertOk()
            ->assertSee('Ringkasan Pesanan B2B &amp; Surat Perintah Kerja', false)
            ->assertSee('SPK-2026-0901')
            ->assertSee('Dinas Pendidikan Kab. Kulon Progo')
            ->assertSee('Rp 2.000.000') // 80 * 25.000 borongan
            ->assertSee('Rp 11.600.000'); // 80 * 145.000 omzet katalog

        // Tab 3: Rekapitulasi Penggajian (termasuk rata-rata per karyawan)
        $this->actingAs($this->admin)
            ->get(route('laporan.index', ['tab' => 'penggajian']))
            ->assertOk()
            ->assertSee('Rekapitulasi Penggajian Karyawan Borongan')
            ->assertSee($this->slip->kode_slip)
            ->assertSee('Rp 208.000')
            ->assertSee('/karyawan');

        // Periode kosong menampilkan pesan kosong yang rapi
        $this->actingAs($this->admin)
            ->get(route('laporan.index', ['tab' => 'produksi', 'dari' => '2020-01-01', 'sampai' => '2020-01-31']))
            ->assertOk()
            ->assertSee('Tidak ada catatan produksi pada periode dan filter yang dipilih.');
    }

    public function test_export_excel_generates_valid_xlsx_files_for_all_three_tabs(): void
    {
        $cases = [
            'produksi' => 'Ahmad Fauzi',
            'pesanan' => 'SPK-2026-0901',
            'penggajian' => $this->slip->kode_slip,
        ];

        foreach ($cases as $tab => $expectedNeedle) {
            $response = $this->actingAs($this->admin)
                ->get(route('laporan.export-excel', ['tab' => $tab, 'periode' => 'all']));

            $response->assertOk();
            $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

            $binary = $response->getContent();
            $this->assertNotFalse($binary);
            // Validasi header PKZIP (OOXML .xlsx asli)
            $this->assertSame("PK\x03\x04", substr($binary, 0, 4));
            $this->assertStringContainsString('xl/worksheets/sheet1.xml', $binary);

            $sheetXml = $this->extractZipEntry($binary, 'xl/worksheets/sheet1.xml');
            $this->assertNotNull($sheetXml);
            $this->assertStringContainsString('CV PRASTY MANDIRI', $sheetXml);
            $this->assertStringContainsString($expectedNeedle, $sheetXml);
        }
    }

    public function test_print_report_renders_a4_landscape_and_portrait_with_official_address_and_toggles(): void
    {
        // A4 Lanskap lengkap (dengan detail, total, tanda tangan)
        $this->actingAs($this->admin)
            ->get(route('laporan.print', [
                'tab' => 'produksi',
                'orientasi' => 'landscape',
                'show_detail' => '1',
                'show_total' => '1',
                'show_ttd' => '1',
            ]))
            ->assertOk()
            ->assertSee('print-sheet--landscape')
            ->assertSee('Kulon Progo, D.I. Yogyakarta')
            ->assertDontSee('Kudus')
            ->assertSee('TOTAL AKUMULASI')
            ->assertSee('Dimas Tri Nugroho');

        // A4 Potret tanpa total & tanpa tanda tangan + verifikasi label status resmi Bahasa Indonesia
        $this->actingAs($this->admin)
            ->get(route('laporan.print', [
                'tab' => 'penggajian',
                'status' => 'dibayar',
                'orientasi' => 'portrait',
                'show_detail' => '0',
                'show_total' => '0',
                'show_ttd' => '0',
            ]))
            ->assertOk()
            ->assertSee('print-sheet--portrait')
            ->assertSee('Status Sudah Dibayar')
            ->assertSee($this->slip->kode_slip)
            ->assertDontSee('TOTAL AKUMULASI')
            ->assertDontSee('Disetujui oleh,');
    }

    /**
     * Ekstrak satu entri dari arsip ZIP biner tanpa bergantung pada ekstensi php_zip.
     */
    private function extractZipEntry(string $zipBinary, string $targetName): ?string
    {
        $offset = 0;
        $len = strlen($zipBinary);

        while ($offset + 30 <= $len && substr($zipBinary, $offset, 4) === "PK\x03\x04") {
            $header = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen', substr($zipBinary, $offset, 30));
            $nameStart = $offset + 30;
            $name = substr($zipBinary, $nameStart, $header['namelen']);
            $dataStart = $nameStart + $header['namelen'] + $header['extralen'];
            $data = substr($zipBinary, $dataStart, $header['csize']);

            if ($name === $targetName) {
                if ($header['method'] === 8) {
                    $inflated = gzinflate($data);

                    return $inflated === false ? null : $inflated;
                }

                return $data;
            }

            $offset = $dataStart + $header['csize'];
        }

        return null;
    }
}
