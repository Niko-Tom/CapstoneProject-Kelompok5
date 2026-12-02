<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Show the main operational dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        $karyawanAktif = Karyawan::aktif()->count();
        $totalKaryawan = Karyawan::count();

        return view('dashboard', [
            'user' => $user,
            'karyawanAktif' => $karyawanAktif,
            'totalKaryawan' => $totalKaryawan,
        ]);
    }
}
