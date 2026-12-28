<?php

namespace App\Http\Controllers;

use App\Models\DataPengukuran;
use App\Models\Karyawan;
use App\Models\Pelanggan;
use App\Models\Penggajian;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the main operational dashboard connected to live production, B2B orders, & payroll analytics.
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

        // Agregasi Tren Produksi 7 Hari Terakhir (berakhir pada tanggal terpilih)
        $trendStart = $selectedDate->copy()->subDays(6);
        $trendRaw = TargetProduksi::query()
            ->aktif()
            ->whereDate('tanggal_produksi', '>=', $trendStart->toDateString())
            ->whereDate('tanggal_produksi', '<=', $selectedTanggal)
            ->selectRaw('tanggal_produksi, SUM(target_pcs) as sum_target, SUM(realisasi_target_pcs) as sum_normal, SUM(pcs_tambahan_lembur) as sum_ekstra')
            ->groupBy('tanggal_produksi')
            ->get()
            ->keyBy(fn ($r) => $r->tanggal_produksi instanceof Carbon ? $r->tanggal_produksi->toDateString() : Carbon::parse($r->tanggal_produksi)->toDateString());

        $productionTrend = [];
        $maxTrendPcs = 0;
        for ($i = 0; $i < 7; $i++) {
            $d = $trendStart->copy()->addDays($i);
            $key = $d->toDateString();
            $row = $trendRaw->get($key);
            $normal = (int) ($row->sum_normal ?? 0);
            $ekstra = (int) ($row->sum_ekstra ?? 0);
            $total = $normal + $ekstra;
            $target = (int) ($row->sum_target ?? 0);
            if ($total > $maxTrendPcs) {
                $maxTrendPcs = $total;
            }
            $productionTrend[] = [
                'date' => $key,
                'day_short' => $d->translatedFormat('D'),
                'date_short' => $d->translatedFormat('d M'),
                'target_pcs' => $target,
                'normal_pcs' => $normal,
                'ekstra_pcs' => $ekstra,
                'total_pcs' => $total,
                'is_selected' => $key === $selectedTanggal,
            ];
        }

        // Agregasi Output per 5 Divisi (30 hari terakhir s/d tanggal terpilih)
        $divStart = $selectedDate->copy()->subDays(29)->toDateString();
        $divRecords = TargetProduksi::query()
            ->aktif()
            ->with('karyawan:id,bagian')
            ->whereDate('tanggal_produksi', '>=', $divStart)
            ->whereDate('tanggal_produksi', '<=', $selectedTanggal)
            ->get();

        $karyawanByBagian = Karyawan::aktif()
            ->selectRaw('bagian, COUNT(*) as total')
            ->groupBy('bagian')
            ->pluck('total', 'bagian');

        $divisionStats = [];
        $maxDivisionOutput = 0;
        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagianName) {
            $subset = $divRecords->filter(fn (TargetProduksi $tp) => ($tp->karyawan?->bagian ?? '') === $bagianName);
            $targetSum = (int) $subset->sum('target_pcs');
            $normalSum = (int) $subset->sum('realisasi_target_pcs');
            $ekstraSum = (int) $subset->sum('pcs_tambahan_lembur');
            $totalOut = $normalSum + $ekstraSum;
            $capaianPct = $targetSum > 0 ? round(($totalOut / $targetSum) * 100, 1) : 0.0;
            if ($totalOut > $maxDivisionOutput) {
                $maxDivisionOutput = $totalOut;
            }
            $divisionStats[] = [
                'bagian' => $bagianName,
                'karyawan_aktif' => (int) ($karyawanByBagian[$bagianName] ?? 0),
                'target_pcs' => $targetSum,
                'normal_pcs' => $normalSum,
                'ekstra_pcs' => $ekstraSum,
                'total_output' => $totalOut,
                'persen_capaian' => $capaianPct,
            ];
        }

        // Ringkasan Status Penggajian Terkini
        $allSlips = Penggajian::query()->get();
        $penggajianSummary = [
            'total_slip' => $allSlips->count(),
            'paid_count' => $allSlips->where('status_pembayaran', 'dibayar')->count(),
            'pending_count' => $allSlips->where('status_pembayaran', 'pending')->count(),
            'total_dibayar' => round((float) $allSlips->where('status_pembayaran', 'dibayar')->sum('total_penghasilan'), 2),
            'total_pending' => round((float) $allSlips->where('status_pembayaran', 'pending')->sum('total_penghasilan'), 2),
            'total_bonus' => round((float) $allSlips->sum('bonus_lembur'), 2),
            'siap_digaji_count' => TargetProduksi::query()->siapDigaji()->count(),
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
            'productionTrend' => $productionTrend,
            'maxTrendPcs' => $maxTrendPcs,
            'divisionStats' => $divisionStats,
            'maxDivisionOutput' => $maxDivisionOutput,
            'penggajianSummary' => $penggajianSummary,
            'recentPesanans' => $recentPesanans,
            'activeProductionDates' => $activeProductionDates,
        ]);
    }
}
