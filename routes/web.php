<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataPengukuranController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KatalogProdukController;
use App\Http\Controllers\KategoriProdukController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PengaturanAkunController;
use App\Http\Controllers\PenggajianController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PublicContactController;
use App\Http\Controllers\PublicOrderTrackingController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\TargetProduksiController;
use App\Http\Controllers\AiAssistantController;
use Illuminate\Support\Facades\Route;

// Portal Web Publik CV Prasty Mandiri (F12 & F13)
Route::get('/', [PublicPortalController::class, 'home'])->name('public.home');
Route::get('/katalog', [PublicPortalController::class, 'katalog'])->name('public.katalog');
Route::get('/portofolio', [PublicPortalController::class, 'portofolio'])->name('public.portofolio');
Route::get('/lacak-pesanan', [PublicOrderTrackingController::class, 'index'])->name('public.lacak');
Route::get('/hubungi-kami', [PublicContactController::class, 'index'])->name('public.kontak');
Route::post('/hubungi-kami', [PublicContactController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('public.kontak.store');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Data Pengukuran Antropometri (5 parameter fisik)
    Route::get('/pengukuran', [DataPengukuranController::class, 'index'])->name('pengukuran.index');
    Route::get('/pengukuran/export', [DataPengukuranController::class, 'export'])->name('pengukuran.export');
    Route::get('/pengukuran/template', [DataPengukuranController::class, 'downloadTemplate'])->name('pengukuran.template');
    Route::post('/pengukuran/import', [DataPengukuranController::class, 'import'])->name('pengukuran.import');
    Route::post('/pengukuran/bulk-action', [DataPengukuranController::class, 'bulkAction'])->name('pengukuran.bulk-action');
    Route::post('/pengukuran', [DataPengukuranController::class, 'store'])->name('pengukuran.store');
    Route::put('/pengukuran/{pengukuran}', [DataPengukuranController::class, 'update'])->name('pengukuran.update');
    Route::delete('/pengukuran/{pengukuran}', [DataPengukuranController::class, 'destroy'])->name('pengukuran.destroy');

    // Manajemen Data Karyawan
    Route::get('/karyawan', [KaryawanController::class, 'index'])->name('karyawan.index');
    Route::get('/karyawan/export', [KaryawanController::class, 'export'])->name('karyawan.export');
    Route::post('/karyawan/bulk-action', [KaryawanController::class, 'bulkAction'])->name('karyawan.bulk-action');
    Route::post('/karyawan', [KaryawanController::class, 'store'])->name('karyawan.store');
    Route::put('/karyawan/{karyawan}', [KaryawanController::class, 'update'])->name('karyawan.update');
    Route::patch('/karyawan/{karyawan}/toggle-status', [KaryawanController::class, 'toggleStatus'])->name('karyawan.toggle-status');
    Route::delete('/karyawan/{karyawan}', [KaryawanController::class, 'destroy'])->name('karyawan.destroy');

    // Manajemen Data Pelanggan & Instansi
    Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
    Route::get('/pelanggan/export', [PelangganController::class, 'export'])->name('pelanggan.export');
    Route::get('/pelanggan/check-duplicate', [PelangganController::class, 'checkDuplicate'])->name('pelanggan.check-duplicate');
    Route::post('/pelanggan/bulk-action', [PelangganController::class, 'bulkAction'])->name('pelanggan.bulk-action');
    Route::post('/pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
    Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
    Route::delete('/pelanggan/{pelanggan}', [PelangganController::class, 'destroy'])->name('pelanggan.destroy');

    // Manajemen Kategori Produk & Material
    Route::get('/kategori-produk', [KategoriProdukController::class, 'index'])->name('kategori-produk.index');
    Route::get('/kategori-produk/check-duplicate', [KategoriProdukController::class, 'checkDuplicate'])->name('kategori-produk.check-duplicate');
    Route::post('/kategori-produk/bulk-action', [KategoriProdukController::class, 'bulkAction'])->name('kategori-produk.bulk-action');
    Route::post('/kategori-produk', [KategoriProdukController::class, 'store'])->name('kategori-produk.store');
    Route::put('/kategori-produk/{kategori_produk}', [KategoriProdukController::class, 'update'])->name('kategori-produk.update');
    Route::delete('/kategori-produk/{kategori_produk}', [KategoriProdukController::class, 'destroy'])->name('kategori-produk.destroy');

    // Manajemen Katalog Produk & Material
    Route::get('/katalog-produk', [KatalogProdukController::class, 'index'])->name('katalog-produk.index');
    Route::post('/katalog-produk/bulk-action', [KatalogProdukController::class, 'bulkAction'])->name('katalog-produk.bulk-action');
    Route::post('/katalog-produk', [KatalogProdukController::class, 'store'])->name('katalog-produk.store');
    Route::put('/katalog-produk/{katalog_produk}', [KatalogProdukController::class, 'update'])->name('katalog-produk.update');
    Route::delete('/katalog-produk/{katalog_produk}', [KatalogProdukController::class, 'destroy'])->name('katalog-produk.destroy');

    // Manajemen Data Pemesanan B2B Multi-Item
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/export', [PesananController::class, 'export'])->name('pesanan.export');
    Route::post('/pesanan/bulk-action', [PesananController::class, 'bulkAction'])->name('pesanan.bulk-action');
    Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
    Route::put('/pesanan/{pesanan}', [PesananController::class, 'update'])->name('pesanan.update');
    Route::delete('/pesanan/{pesanan}', [PesananController::class, 'destroy'])->name('pesanan.destroy');

    // Manajemen Target & Hasil Produksi Harian
    Route::get('/produksi', [TargetProduksiController::class, 'index'])->name('target-produksi.index');
    Route::get('/produksi/export', [TargetProduksiController::class, 'export'])->name('target-produksi.export');
    Route::post('/produksi/bulk-action', [TargetProduksiController::class, 'bulkAction'])->name('target-produksi.bulk-action');
    Route::post('/produksi/batch', [TargetProduksiController::class, 'storeBatch'])->name('target-produksi.store-batch');
    Route::post('/produksi', [TargetProduksiController::class, 'store'])->name('target-produksi.store');
    Route::put('/produksi/{targetProduksi}', [TargetProduksiController::class, 'update'])->name('target-produksi.update');
    Route::delete('/produksi/{targetProduksi}', [TargetProduksiController::class, 'destroy'])->name('target-produksi.destroy');

    // Manajemen Penggajian Karyawan Borongan & Slip Gaji
    Route::get('/penggajian', [PenggajianController::class, 'index'])->name('penggajian.index');
    Route::get('/penggajian/export', [PenggajianController::class, 'export'])->name('penggajian.export');
    Route::put('/penggajian/bobot-divisi', [PenggajianController::class, 'updateBobotDivisi'])->name('penggajian.bobot.update');
    Route::post('/penggajian/generate', [PenggajianController::class, 'generate'])->name('penggajian.generate');
    Route::post('/penggajian/bulk-action', [PenggajianController::class, 'bulkAction'])->name('penggajian.bulk-action');
    Route::get('/penggajian/{penggajian}', [PenggajianController::class, 'show'])->name('penggajian.show');
    Route::get('/penggajian/{penggajian}/slip', [PenggajianController::class, 'printSlip'])->name('penggajian.slip');
    Route::put('/penggajian/{penggajian}', [PenggajianController::class, 'update'])->name('penggajian.update');
    Route::post('/penggajian/{penggajian}/recalculate', [PenggajianController::class, 'recalculate'])->name('penggajian.recalculate');
    Route::patch('/penggajian/{penggajian}/mark-paid', [PenggajianController::class, 'markPaid'])->name('penggajian.mark-paid');
    Route::delete('/penggajian/{penggajian}', [PenggajianController::class, 'destroy'])->name('penggajian.destroy');

    // Laporan Operasional, Rekapitulasi & Ekspor Excel (.xlsx) / Cetak PDF
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export-excel');
    Route::get('/laporan/print', [LaporanController::class, 'print'])->name('laporan.print');

    // AI Assistant Lokal (Ollama + Live RAG MySQL)
    Route::get('/ai-assistant', [AiAssistantController::class, 'index'])->name('ai-assistant.index');
    Route::get('/ai-assistant/status', [AiAssistantController::class, 'status'])->name('ai-assistant.status');
    Route::post('/ai-assistant/chat', [AiAssistantController::class, 'chat'])->name('ai-assistant.chat');
    Route::delete('/ai-assistant/sessions/{session}', [AiAssistantController::class, 'destroySession'])->name('ai-assistant.sessions.destroy');

    // Pengaturan Akun Admin & Data Kontak Website Publik
    Route::get('/pengaturan-akun', [PengaturanAkunController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan-akun/profil', [PengaturanAkunController::class, 'updateProfil'])->name('pengaturan.profil.update');
    Route::put('/pengaturan-akun/password', [PengaturanAkunController::class, 'updatePassword'])->name('pengaturan.password.update');
    Route::put('/pengaturan-akun/kontak-publik', [PengaturanAkunController::class, 'updateKontakPublik'])->name('pengaturan.kontak.update');
    Route::patch('/pengaturan-akun/konsultasi/{konsultasi}/status', [PengaturanAkunController::class, 'updateStatusKonsultasi'])->name('pengaturan.konsultasi.status');
    Route::delete('/pengaturan-akun/konsultasi/{konsultasi}', [PengaturanAkunController::class, 'destroyKonsultasi'])->name('pengaturan.konsultasi.destroy');
});