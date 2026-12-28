<?php

namespace App\Providers;

use App\Models\Penggajian;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        View::composer('partials.navbar', function ($view): void {
            $notifications = [];

            if (Auth::check()) {
                try {
                    $deadlineOrders = Pesanan::query()
                        ->with('pelanggan:id,nama_instansi')
                        ->aktif()
                        ->whereDate('deadline_produksi', '<=', now()->addDays(7)->toDateString())
                        ->orderBy('deadline_produksi')
                        ->take(5)
                        ->get();

                    foreach ($deadlineOrders as $order) {
                        $sisaHari = $order->sisa_hari_deadline;
                        $isLate = $sisaHari < 0;
                        $badge = $isLate
                            ? 'Terlambat ' . abs($sisaHari) . ' hr'
                            : ($sisaHari === 0 ? 'Hari ini' : ($sisaHari === 1 ? 'Besok' : $sisaHari . ' hari lagi'));

                        $notifications[] = [
                            'tone' => $isLate ? 'danger' : 'warning',
                            'title' => $order->kode_pesanan . ' — ' . ($order->pelanggan?->nama_instansi ?? 'Instansi'),
                            'subtitle' => 'Tenggat: ' . ($order->deadline_produksi?->translatedFormat('d M Y') ?? '-'),
                            'badge' => $badge,
                            'url' => route('pesanan.index', ['q' => $order->kode_pesanan]),
                        ];
                    }

                    $pendingToday = TargetProduksi::query()
                        ->whereDate('tanggal_produksi', now()->toDateString())
                        ->where('status_target', 'berjalan')
                        ->count();

                    if ($pendingToday > 0) {
                        $notifications[] = [
                            'tone' => 'info',
                            'title' => $pendingToday . ' Target Produksi Menunggu Realisasi',
                            'subtitle' => 'Catatan produksi hari ini belum diisi hasil kerjanya.',
                            'badge' => 'Hari ini',
                            'url' => route('target-produksi.index', ['tanggal' => now()->toDateString(), 'status' => 'berjalan']),
                        ];
                    }

                    $pendingPayrollCount = Penggajian::query()
                        ->where('status_pembayaran', 'pending')
                        ->count();

                    if ($pendingPayrollCount > 0) {
                        $notifications[] = [
                            'tone' => 'warning',
                            'title' => $pendingPayrollCount . ' Slip Gaji Menunggu Pembayaran',
                            'subtitle' => 'Segera tinjau rincian dan selesaikan pencairan upah borongan.',
                            'badge' => 'Penggajian',
                            'url' => route('penggajian.index', ['status' => 'pending', 'periode' => 'all']),
                        ];
                    }
                } catch (\Throwable) {
                    $notifications = [];
                }
            }

            $view->with([
                'navbarNotifications' => $notifications,
                'navbarNotifCount' => count($notifications),
            ]);
        });
    }
}
