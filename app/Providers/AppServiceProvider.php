<?php

namespace App\Providers;

use App\Models\KategoriProduk;
use App\Models\Penggajian;
use App\Models\PesanKonsultasi;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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

                    $pendingPayrollRows = Penggajian::query()
                        ->select('periode_mulai', 'periode_selesai')
                        ->where('status_pembayaran', 'pending')
                        ->orderByDesc('periode_selesai')
                        ->get();
                    $pendingPayrollCount = $pendingPayrollRows->count();

                    if ($pendingPayrollCount > 0) {
                        $pendingLabels = $pendingPayrollRows
                            ->filter(fn ($row) => $row->periode_mulai && $row->periode_selesai)
                            ->map(function ($row): string {
                                $s = $row->periode_mulai instanceof Carbon ? $row->periode_mulai : Carbon::parse($row->periode_mulai);
                                $e = $row->periode_selesai instanceof Carbon ? $row->periode_selesai : Carbon::parse($row->periode_selesai);

                                return $s->isSameDay($e)
                                    ? $s->translatedFormat('d M Y')
                                    : $s->translatedFormat('d M') . ' – ' . $e->translatedFormat('d M Y');
                            })
                            ->unique()
                            ->take(2)
                            ->values()
                            ->all();

                        $periodPrefix = ! empty($pendingLabels)
                            ? 'Periode ' . implode(', ', $pendingLabels) . ' — '
                            : '';

                        $notifications[] = [
                            'tone' => 'warning',
                            'title' => $pendingPayrollCount . ' Slip Gaji Menunggu Pembayaran',
                            'subtitle' => $periodPrefix . 'segera tinjau rincian dan selesaikan pencairan upah borongan.',
                            'badge' => 'Penggajian',
                            'url' => route('penggajian.index', ['status' => 'pending', 'periode' => 'all']),
                        ];
                    }

                    $readyPayrollBase = TargetProduksi::query()->siapDigaji();
                    $readyPayrollCount = (clone $readyPayrollBase)->count();
                    if ($readyPayrollCount > 0) {
                        $readyKaryawan = (clone $readyPayrollBase)->distinct('karyawan_id')->count('karyawan_id');
                        $minReady = (clone $readyPayrollBase)->min('tanggal_produksi');
                        $maxReady = (clone $readyPayrollBase)->max('tanggal_produksi');
                        $readyRange = '';
                        if ($minReady && $maxReady) {
                            $s = Carbon::parse($minReady);
                            $e = Carbon::parse($maxReady);
                            $readyRange = ' (' . ($s->isSameDay($e)
                                ? $s->translatedFormat('d M Y')
                                : $s->translatedFormat('d M') . ' – ' . $e->translatedFormat('d M Y')) . ')';
                        }

                        $notifications[] = [
                            'tone' => 'info',
                            'title' => $readyPayrollCount . ' Catatan Produksi Siap Digaji',
                            'subtitle' => $readyKaryawan . ' karyawan belum dihitung ke slip gaji' . $readyRange . '.',
                            'badge' => 'Siap Gaji',
                            'url' => route('penggajian.index'),
                        ];
                    }

                    if (Schema::hasTable('pesan_konsultasis')) {
                        $newConsultCount = PesanKonsultasi::query()
                            ->where('status', 'baru')
                            ->count();

                        if ($newConsultCount > 0) {
                            $notifications[] = [
                                'tone' => 'info',
                                'title' => $newConsultCount . ' Pesan Konsultasi Publik Baru',
                                'subtitle' => 'Permintaan penawaran dari formulir Hubungi Kami menunggu tindak lanjut.',
                                'badge' => 'Konsultasi',
                                'url' => route('pengaturan.index', ['tab' => 'konsultasi']),
                            ];
                        }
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

        View::composer('public.partials.footer', function ($view): void {
            $footerCategories = collect();

            try {
                if (Schema::hasTable('kategori_produks')) {
                    $footerCategories = KategoriProduk::query()
                        ->aktif()
                        ->jenis('produk')
                        ->urut()
                        ->take(6)
                        ->get(['nama_kategori']);
                }
            } catch (\Throwable) {
                $footerCategories = collect();
            }

            $view->with('footerKategoriList', $footerCategories);
        });
    }
}
