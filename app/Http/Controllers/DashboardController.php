<?php

namespace App\Http\Controllers;

use App\Models\DataPengukuran;
use App\Models\Karyawan;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the main operational dashboard connected to live production & B2B orders.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $rawTanggal = trim((string) $request->query('tanggal', ''));
        try {
            $selectedDate = $rawTanggal !== ''
                ? Carbon::parse($rawTanggal)->startOfDay()
                : now()->startOfDay();
        } catch (\Throwable) {
            $selectedDate = now()->startOfDay();
        }
        $selectedTanggal = $selectedDate->toDateString();

        $bagianFilter = trim((string) $request->query('bagian', ''));
        if ($bagianFilter !== '' && ! array_key_exists($bagianFilter, Karyawan::BAGIAN_OPTIONS)) {
            $bagianFilter = '';
        }

        $pesananAktif = Pesanan::aktif()->count();
        $totalPesanan = Pesanan::count();
        $karyawanAktif = Karyawan::aktif()->count();
        $totalKaryawan = Karyawan::count();
        $pelangganAktif = Pelanggan::aktif()->count();
        $totalPelanggan = Pelanggan::count();
        $totalPengukuran = DataPengukuran::count();
        $pengukuranCustom = DataPengukuran::where('is_custom', true)->count();

        // Aktivitas produksi harian karyawan berdasarkan tanggal & divisi yang dipilih
        $produksiRecords = TargetProduksi::query()
            ->with([
                'karyawan',
                'detailPesanan.pesanan.pelanggan',
            ])
            ->tanggal($selectedTanggal)
            ->bagian($bagianFilter)
            ->orderByDesc('id')
            ->get();

        $activeProduksi = $produksiRecords->where('status_target', '!=', 'dibatalkan');
        $totalTargetHarian = (int) $activeProduksi->sum('target_pcs');
        $totalNormalHarian = (int) $activeProduksi->sum('realisasi_target_pcs');
        $totalEkstraHarian = (int) $activeProduksi->sum('pcs_tambahan_lembur');
        $totalHasilHarian = $totalNormalHarian + $totalEkstraHarian;
        $persenCapaianHarian = $totalTargetHarian > 0
            ? round(($totalHasilHarian / $totalTargetHarian) * 100, 1)
            : 0;

        $produksiStats = [
            'total_target' => $totalTargetHarian,
            'total_normal' => $totalNormalHarian,
            'total_ekstra' => $totalEkstraHarian,
            'total_hasil' => $totalHasilHarian,
            'persen_capaian' => $persenCapaianHarian,
            'karyawan_bertugas' => $activeProduksi->pluck('karyawan_id')->unique()->count(),
            'jumlah_tercapai' => $activeProduksi->whereIn('status_target', ['tercapai', 'melebihi_target'])->count(),
            'jumlah_menunggu' => $activeProduksi->where('status_target', 'berjalan')->count(),
            'total_catatan' => $produksiRecords->count(),
        ];

        $recentPesanans = Pesanan::with([
            'pelanggan',
            'detailPesanans' => fn ($query) => $query
                ->withCount('dataPengukurans')
                ->withCount(['targetProduksis as produksi_aktif_count' => fn ($tq) => $tq->where('status_target', '!=', 'dibatalkan')]),
        ])
            ->latest('id')
            ->take(5)
            ->get();

        $activeProductionDates = TargetProduksi::query()
            ->aktif()
            ->select('tanggal_produksi')
            ->distinct()
            ->orderByDesc('tanggal_produksi')
            ->pluck('tanggal_produksi')
            ->map(fn ($dt) => $dt instanceof Carbon ? $dt->toDateString() : Carbon::parse($dt)->toDateString())
            ->unique()
            ->values()
            ->all();

        return view('dashboard', [
            'user' => $user,
            'pesananAktif' => $pesananAktif,
            'totalPesanan' => $totalPesanan,
            'karyawanAktif' => $karyawanAktif,
            'totalKaryawan' => $totalKaryawan,
            'pelangganAktif' => $pelangganAktif,
            'totalPelanggan' => $totalPelanggan,
            'totalPengukuran' => $totalPengukuran,
            'pengukuranCustom' => $pengukuranCustom,
            'selectedDate' => $selectedDate,
            'selectedTanggal' => $selectedTanggal,
            'bagianFilter' => $bagianFilter,
            'bagianOptions' => Karyawan::BAGIAN_OPTIONS,
            'produksiRecords' => $produksiRecords,
            'produksiStats' => $produksiStats,
            'recentPesanans' => $recentPesanans,
            'activeProductionDates' => $activeProductionDates,
        ]);
    }
}
