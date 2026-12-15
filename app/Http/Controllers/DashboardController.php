<?php

namespace App\Http\Controllers;

use App\Models\DataPengukuran;
use App\Models\Karyawan;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the main operational dashboard.
     */
    public function index(): View
    {
        $user = Auth::user();

        $pesananAktif = Pesanan::aktif()->count();
        $totalPesanan = Pesanan::count();
        $karyawanAktif = Karyawan::aktif()->count();
        $totalKaryawan = Karyawan::count();
        $pelangganAktif = Pelanggan::aktif()->count();
        $totalPelanggan = Pelanggan::count();
        $totalPengukuran = DataPengukuran::count();
        $pengukuranCustom = DataPengukuran::where('is_custom', true)->count();

        $recentPesanans = Pesanan::with([
            'pelanggan',
            'detailPesanans' => fn ($query) => $query->withCount('dataPengukurans'),
        ])
            ->latest('id')
            ->take(5)
            ->get();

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
            'recentPesanans' => $recentPesanans,
        ]);
    }
}
