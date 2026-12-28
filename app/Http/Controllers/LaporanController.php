<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Penggajian;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Support\SimpleXlsxExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LaporanController extends Controller
{
    private const ALLOWED_TABS = ['produksi', 'pesanan', 'penggajian'];

    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);

        $produksiData = $this->buildProduksiReport($filters);
        $pesananData = $this->buildPesananReport($filters);
        $penggajianData = $this->buildPenggajianReport($filters);

        $activeReport = match ($filters['tab']) {
            'pesanan' => $pesananData,
            'penggajian' => $penggajianData,
            default => $produksiData,
        };

        return view('laporan.index', [
            'filters' => $filters,
            'tabCounts' => [
                'produksi' => count($produksiData['rows']),
                'pesanan' => count($pesananData['rows']),
                'penggajian' => count($penggajianData['rows']),
            ],
            'activeReport' => $activeReport,
            'bagianOptions' => Karyawan::BAGIAN_OPTIONS,
            'pesananStatusOptions' => Pesanan::STATUS_OPTIONS,
            'penggajianStatusOptions' => Penggajian::STATUS_OPTIONS,
            'generatedAt' => now()->translatedFormat('d M Y, H:i') . ' WIB',
            'userName' => Auth::user()?->name ?? 'Administrator',
        ]);
    }

    public function print(Request $request): View
    {
        $filters = $this->resolveFilters($request);

        $orientasi = $request->query('orientasi') === 'portrait' ? 'portrait' : 'landscape';
        $showDetail = $request->query('show_detail', '1') !== '0';
        $showTotal = $request->query('show_total', '1') !== '0';
        $showTtd = $request->query('show_ttd', '1') !== '0';

        $report = match ($filters['tab']) {
            'pesanan' => $this->buildPesananReport($filters),
            'penggajian' => $this->buildPenggajianReport($filters),
            default => $this->buildProduksiReport($filters),
        };

        $docCodePrefix = match ($filters['tab']) {
            'pesanan' => 'LPR/PSN',
            'penggajian' => 'LPR/GAJ',
            default => 'LPR/PRD',
        };

        return view('laporan.print', [
            'filters' => $filters,
            'report' => $report,
            'orientasi' => $orientasi,
            'showDetail' => $showDetail,
            'showTotal' => $showTotal,
            'showTtd' => $showTtd,
            'docNumber' => $docCodePrefix . '/' . now()->format('Y/m/d'),
            'printedAt' => now()->translatedFormat('d F Y, H:i') . ' WIB',
            'userName' => Auth::user()?->name ?? 'Administrator',
            'userRole' => ucfirst(Auth::user()?->role ?? 'Admin'),
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        $filters = $this->resolveFilters($request);
        $exporter = new SimpleXlsxExporter();

        $subtitle = 'Periode: ' . $filters['periode_label']
            . ($filters['bagian'] !== '' ? ' | Divisi: ' . $filters['bagian'] : '')
            . ($filters['status_label'] !== '' ? ' | Status: ' . $filters['status_label'] : '')
            . ' | Diunduh: ' . now()->translatedFormat('d M Y H:i') . ' WIB';

        if ($filters['tab'] === 'pesanan') {
            $report = $this->buildPesananReport($filters);
            $rows = [];
            foreach ($report['rows'] as $idx => $item) {
                $rows[] = [
                    $idx + 1,
                    $item['kode_pesanan'],
                    $item['nama_instansi'],
                    $item['tanggal_pesanan_label'],
                    $item['deadline_label'],
                    $item['ringkasan_item'],
                    $item['total_qty'],
                    $item['jumlah_pengukuran'],
                    $item['progres_persen'],
                    $item['estimasi_borongan'],
                    $item['status_label'],
                ];
            }

            $exporter
                ->setSheetTitle('Ringkasan Pesanan')
                ->setHeading('CV PRASTY MANDIRI — RINGKASAN PESANAN & SPK B2B', $subtitle)
                ->setColumns([
                    ['label' => 'No', 'type' => 'int', 'width' => 6],
                    ['label' => 'Kode SPK', 'type' => 'string', 'width' => 18],
                    ['label' => 'Pelanggan / Instansi', 'type' => 'string', 'width' => 30],
                    ['label' => 'Tgl Pesan', 'type' => 'string', 'width' => 15],
                    ['label' => 'Tenggat', 'type' => 'string', 'width' => 15],
                    ['label' => 'Rincian Item', 'type' => 'string', 'width' => 34],
                    ['label' => 'Total Qty (Pcs)', 'type' => 'int', 'width' => 16],
                    ['label' => 'Data Ukuran', 'type' => 'int', 'width' => 14],
                    ['label' => 'Progres (%)', 'type' => 'percent', 'width' => 14],
                    ['label' => 'Estimasi Borongan (Rp)', 'type' => 'currency', 'width' => 22],
                    ['label' => 'Status', 'type' => 'string', 'width' => 20],
                ])
                ->setRows($rows)
                ->setTotalRow([
                    '',
                    'TOTAL AKUMULASI',
                    $report['totals']['total_pesanan'] . ' Pesanan (SPK)',
                    '',
                    '',
                    '',
                    $report['totals']['total_qty'],
                    $report['totals']['total_pengukuran'],
                    $report['totals']['avg_progres'],
                    $report['totals']['total_estimasi_borongan'],
                    '',
                ]);

            return $exporter->download('laporan-pesanan-spk-cv-prasty-mandiri-' . now()->format('Ymd-His') . '.xlsx');
        }

        if ($filters['tab'] === 'penggajian') {
            $report = $this->buildPenggajianReport($filters);
            $rows = [];
            foreach ($report['rows'] as $idx => $item) {
                $rows[] = [
                    $idx + 1,
                    $item['kode_slip'],
                    $item['periode_label'],
                    $item['nama_karyawan'],
                    $item['nomor_identitas'],
                    $item['bagian'] . ' (' . $item['bobot_label'] . '%)',
                    $item['pcs_normal'],
                    $item['pcs_lembur'],
                    $item['total_pcs'],
                    $item['gaji_pokok'],
                    $item['bonus_lembur'],
                    $item['potongan'],
                    $item['total_penghasilan'],
                    $item['status_label'],
                    $item['metode_pembayaran'],
                ];
            }

            $exporter
                ->setSheetTitle('Rekap Penggajian')
                ->setHeading('CV PRASTY MANDIRI — REKAPITULASI PENGGAJIAN KARYAWAN BORONGAN', $subtitle)
                ->setColumns([
                    ['label' => 'No', 'type' => 'int', 'width' => 6],
                    ['label' => 'Kode Slip', 'type' => 'string', 'width' => 19],
                    ['label' => 'Periode Kerja', 'type' => 'string', 'width' => 24],
                    ['label' => 'Nama Karyawan', 'type' => 'string', 'width' => 24],
                    ['label' => 'ID Karyawan', 'type' => 'string', 'width' => 14],
                    ['label' => 'Divisi & Bobot', 'type' => 'string', 'width' => 20],
                    ['label' => 'Pcs Normal', 'type' => 'int', 'width' => 13],
                    ['label' => 'Pcs Ekstra', 'type' => 'int', 'width' => 13],
                    ['label' => 'Total Pcs', 'type' => 'int', 'width' => 13],
                    ['label' => 'Gaji Pokok (Rp)', 'type' => 'currency', 'width' => 18],
                    ['label' => 'Bonus Lembur (Rp)', 'type' => 'currency', 'width' => 18],
                    ['label' => 'Potongan (Rp)', 'type' => 'currency', 'width' => 16],
                    ['label' => 'Total Diterima (Rp)', 'type' => 'currency', 'width' => 20],
                    ['label' => 'Status Pembayaran', 'type' => 'string', 'width' => 20],
                    ['label' => 'Metode', 'type' => 'string', 'width' => 16],
                ])
                ->setRows($rows)
                ->setTotalRow([
                    '',
                    'TOTAL AKUMULASI',
                    $report['totals']['total_slip'] . ' Slip (' . $report['totals']['total_karyawan'] . ' Karyawan)',
                    '',
                    '',
                    '',
                    $report['totals']['total_normal'],
                    $report['totals']['total_lembur'],
                    $report['totals']['total_pcs'],
                    $report['totals']['total_gaji_pokok'],
                    $report['totals']['total_bonus'],
                    $report['totals']['total_potongan'],
                    $report['totals']['total_penghasilan'],
                    '',
                    '',
                ]);

            return $exporter->download('laporan-penggajian-cv-prasty-mandiri-' . now()->format('Ymd-His') . '.xlsx');
        }

        // Default: Tab Produksi Karyawan
        $report = $this->buildProduksiReport($filters);
        $rows = [];
        foreach ($report['rows'] as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item['nama_karyawan'],
                $item['nomor_identitas'],
                $item['bagian'],
                $item['spk_summary'],
                $item['hari_kerja'],
                $item['target_pcs'],
                $item['normal_pcs'],
                $item['ekstra_pcs'],
                $item['total_output'],
                $item['persentase'],
                $item['estimasi_upah'],
            ];
        }

        $exporter
            ->setSheetTitle('Rekap Produksi')
            ->setHeading('CV PRASTY MANDIRI — REKAPITULASI PRODUKSI HARIAN KARYAWAN', $subtitle)
            ->setColumns([
                ['label' => 'No', 'type' => 'int', 'width' => 6],
                ['label' => 'Nama Karyawan', 'type' => 'string', 'width' => 24],
                ['label' => 'ID Karyawan', 'type' => 'string', 'width' => 14],
                ['label' => 'Divisi', 'type' => 'string', 'width' => 16],
                ['label' => 'SPK Terkait', 'type' => 'string', 'width' => 30],
                ['label' => 'Hari Kerja', 'type' => 'int', 'width' => 12],
                ['label' => 'Target (Pcs)', 'type' => 'int', 'width' => 14],
                ['label' => 'Capaian Normal (Pcs)', 'type' => 'int', 'width' => 18],
                ['label' => 'Lembur / Ekstra (Pcs)', 'type' => 'int', 'width' => 18],
                ['label' => 'Total Output (Pcs)', 'type' => 'int', 'width' => 17],
                ['label' => 'Persentase (%)', 'type' => 'percent', 'width' => 15],
                ['label' => 'Estimasi Upah (Rp)', 'type' => 'currency', 'width' => 20],
            ])
            ->setRows($rows)
            ->setTotalRow([
                '',
                'TOTAL AKUMULASI',
                $report['totals']['total_karyawan'] . ' Karyawan',
                '',
                '',
                $report['totals']['active_days'],
                $report['totals']['total_target'],
                $report['totals']['total_normal'],
                $report['totals']['total_ekstra'],
                $report['totals']['total_output'],
                $report['totals']['persentase'],
                $report['totals']['total_estimasi_upah'],
            ]);

        return $exporter->download('laporan-produksi-karyawan-cv-prasty-mandiri-' . now()->format('Ymd-His') . '.xlsx');
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request): array
    {
        $tab = trim((string) $request->query('tab', 'produksi'));
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'produksi';
        }

        $periodeMode = trim((string) $request->query('periode', ''));
        $rawDari = trim((string) $request->query('dari', ''));
        $rawSampai = trim((string) $request->query('sampai', ''));

        $dari = null;
        $sampai = null;

        if ($periodeMode === 'all') {
            $dari = null;
            $sampai = null;
        } elseif ($rawDari !== '' || $rawSampai !== '') {
            try {
                $dariDate = $rawDari !== '' ? Carbon::parse($rawDari)->startOfDay() : Carbon::parse($rawSampai)->startOfDay()->subDays(29);
                $sampaiDate = $rawSampai !== '' ? Carbon::parse($rawSampai)->startOfDay() : now()->startOfDay();
                if ($dariDate->gt($sampaiDate)) {
                    [$dariDate, $sampaiDate] = [$sampaiDate, $dariDate];
                }
                $dari = $dariDate->toDateString();
                $sampai = $sampaiDate->toDateString();
            } catch (\Throwable) {
                $dari = now()->subDays(29)->toDateString();
                $sampai = now()->toDateString();
            }
        } else {
            // Default 30 hari terakhir agar ketiga tab langsung memuat data operasional aktif
            $dari = now()->subDays(29)->toDateString();
            $sampai = now()->toDateString();
        }

        $periodeLabel = 'Semua Periode';
        if ($dari !== null && $sampai !== null) {
            $dStart = Carbon::parse($dari);
            $dEnd = Carbon::parse($sampai);
            $periodeLabel = $dStart->isSameDay($dEnd)
                ? $dStart->translatedFormat('d M Y')
                : ($dStart->year === $dEnd->year
                    ? $dStart->translatedFormat('d M') . ' – ' . $dEnd->translatedFormat('d M Y')
                    : $dStart->translatedFormat('d M Y') . ' – ' . $dEnd->translatedFormat('d M Y'));
        }

        $bagian = trim((string) $request->query('bagian', ''));
        if ($bagian !== '' && ! array_key_exists($bagian, Karyawan::BAGIAN_OPTIONS)) {
            $bagian = '';
        }

        $status = trim((string) $request->query('status', ''));
        $statusLabel = '';
        if ($tab === 'pesanan' && $status !== '' && array_key_exists($status, Pesanan::STATUS_OPTIONS)) {
            $statusLabel = Pesanan::STATUS_OPTIONS[$status];
        } elseif ($tab === 'penggajian' && $status !== '' && array_key_exists($status, Penggajian::STATUS_OPTIONS)) {
            $statusLabel = Penggajian::STATUS_OPTIONS[$status];
        } else {
            $status = '';
        }

        return [
            'tab' => $tab,
            'periode' => $periodeMode === 'all' ? 'all' : 'range',
            'dari' => $dari,
            'sampai' => $sampai,
            'periode_label' => $periodeLabel,
            'q' => trim((string) $request->query('q', '')),
            'bagian' => $bagian,
            'status' => $status,
            'status_label' => $statusLabel,
        ];
    }

    /**
     * Agregasi Tab 1: Rekap Produksi Karyawan.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildProduksiReport(array $filters): array
    {
        $query = TargetProduksi::query()
            ->aktif()
            ->with(['karyawan', 'detailPesanan.pesanan.pelanggan']);

        if ($filters['dari'] !== null && $filters['sampai'] !== null) {
            $query->whereDate('tanggal_produksi', '>=', $filters['dari'])
                ->whereDate('tanggal_produksi', '<=', $filters['sampai']);
        }

        if ($filters['tab'] === 'produksi' && $filters['bagian'] !== '') {
            $query->bagian($filters['bagian']);
        }

        if ($filters['tab'] === 'produksi' && $filters['q'] !== '') {
            $query->search($filters['q']);
        }

        $records = $query->orderBy('tanggal_produksi')->get();
        $bagianOrder = array_keys(Karyawan::BAGIAN_OPTIONS);

        $rows = [];
        foreach ($records->groupBy('karyawan_id') as $karyawanId => $group) {
            /** @var TargetProduksi $first */
            $first = $group->first();
            $kry = $first->karyawan;

            $spkCodes = $group
                ->map(fn (TargetProduksi $tp) => $tp->detailPesanan?->pesanan?->kode_pesanan)
                ->filter()
                ->unique()
                ->values();

            $spkSummary = $spkCodes->take(3)->implode(', ');
            if ($spkCodes->count() > 3) {
                $spkSummary .= ' (+' . ($spkCodes->count() - 3) . ')';
            }

            $targetPcs = (int) $group->sum('target_pcs');
            $normalPcs = (int) $group->sum('realisasi_target_pcs');
            $ekstraPcs = (int) $group->sum('pcs_tambahan_lembur');
            $totalOutput = $normalPcs + $ekstraPcs;
            $persen = $targetPcs > 0 ? round(($totalOutput / $targetPcs) * 100, 1) : 0.0;
            $estimasiUpah = round((float) $group->sum(fn (TargetProduksi $tp) => $tp->estimasi_total_upah), 2);
            $hariKerja = $group
                ->map(fn (TargetProduksi $tp) => $tp->tanggal_produksi?->toDateString())
                ->filter()
                ->unique()
                ->count();

            $rows[] = [
                'karyawan_id' => (int) $karyawanId,
                'nama_karyawan' => $kry?->nama_lengkap ?? '-',
                'nomor_identitas' => $kry?->nomor_identitas ?? '-',
                'bagian' => $kry?->bagian ?? '-',
                'spk_summary' => $spkSummary !== '' ? $spkSummary : '-',
                'hari_kerja' => $hariKerja,
                'catatan_count' => $group->count(),
                'target_pcs' => $targetPcs,
                'normal_pcs' => $normalPcs,
                'ekstra_pcs' => $ekstraPcs,
                'total_output' => $totalOutput,
                'persentase' => $persen,
                'estimasi_upah' => $estimasiUpah,
            ];
        }

        usort($rows, function (array $a, array $b) use ($bagianOrder): int {
            $posA = array_search($a['bagian'], $bagianOrder, true);
            $posB = array_search($b['bagian'], $bagianOrder, true);
            $ordA = $posA === false ? 99 : $posA;
            $ordB = $posB === false ? 99 : $posB;

            if ($ordA !== $ordB) {
                return $ordA <=> $ordB;
            }

            return $b['total_output'] <=> $a['total_output'];
        });

        $totalTarget = (int) collect($rows)->sum('target_pcs');
        $totalNormal = (int) collect($rows)->sum('normal_pcs');
        $totalEkstra = (int) collect($rows)->sum('ekstra_pcs');
        $totalOutput = $totalNormal + $totalEkstra;
        $totalPersen = $totalTarget > 0 ? round(($totalOutput / $totalTarget) * 100, 1) : 0.0;
        $totalEstimasiUpah = round((float) collect($rows)->sum('estimasi_upah'), 2);
        $activeDays = $records
            ->map(fn (TargetProduksi $tp) => $tp->tanggal_produksi?->toDateString())
            ->filter()
            ->unique()
            ->count();
        $avgPerDay = $activeDays > 0 ? (int) round($totalOutput / $activeDays) : 0;
        $totalKaryawan = count($rows);
        $avgUpahPerKaryawan = $totalKaryawan > 0 ? round($totalEstimasiUpah / $totalKaryawan, 2) : 0.0;

        return [
            'title' => 'Rekapitulasi Produksi Harian Karyawan',
            'rows' => $rows,
            'totals' => [
                'total_karyawan' => $totalKaryawan,
                'total_karyawan_aktif' => Karyawan::aktif()->count(),
                'total_catatan' => $records->count(),
                'active_days' => $activeDays,
                'avg_per_day' => $avgPerDay,
                'total_target' => $totalTarget,
                'total_normal' => $totalNormal,
                'total_ekstra' => $totalEkstra,
                'total_output' => $totalOutput,
                'persentase' => $totalPersen,
                'total_estimasi_upah' => $totalEstimasiUpah,
                'avg_upah_per_karyawan' => $avgUpahPerKaryawan,
            ],
        ];
    }

    /**
     * Agregasi Tab 2: Ringkasan Pesanan & SPK.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildPesananReport(array $filters): array
    {
        $query = Pesanan::query()
            ->with([
                'pelanggan',
                'detailPesanans' => fn ($q) => $q
                    ->with('katalogProduk:id,harga_mulai_dari')
                    ->withCount('dataPengukurans'),
            ]);

        if ($filters['dari'] !== null && $filters['sampai'] !== null) {
            $query->whereDate('tanggal_pesanan', '>=', $filters['dari'])
                ->whereDate('tanggal_pesanan', '<=', $filters['sampai']);
        }

        if ($filters['tab'] === 'pesanan' && $filters['status'] !== '') {
            $query->status($filters['status']);
        }

        if ($filters['tab'] === 'pesanan' && $filters['q'] !== '') {
            $query->search($filters['q']);
        }

        $orders = $query->orderByDesc('tanggal_pesanan')->orderByDesc('id')->get();

        $rows = [];
        foreach ($orders as $order) {
            $items = $order->detailPesanans;
            $itemNames = $items->pluck('nama_item')->filter()->take(2)->implode(', ');
            if ($items->count() > 2) {
                $itemNames .= ' (+' . ($items->count() - 2) . ')';
            }

            $totalQty = (int) $items->sum('jumlah_pesanan');
            $totalPengukuran = (int) $items->sum('data_pengukurans_count');
            $estimasiBorongan = round((float) $items->sum(
                fn ($det) => ((int) $det->jumlah_pesanan) * ((float) $det->tarif_borongan_pokok)
            ), 2);
            $estimasiOmzet = round((float) $items->sum(
                fn ($det) => ((int) $det->jumlah_pesanan) * ((float) ($det->katalogProduk?->harga_mulai_dari ?? 0))
            ), 2);

            $rows[] = [
                'pesanan_id' => $order->id,
                'kode_pesanan' => $order->kode_pesanan,
                'nama_instansi' => $order->pelanggan?->nama_instansi ?? '-',
                'kategori_instansi' => $order->pelanggan?->kategori ?? '-',
                'tanggal_pesanan_label' => $order->tanggal_pesanan?->translatedFormat('d M Y') ?? '-',
                'deadline_label' => $order->deadline_produksi?->translatedFormat('d M Y') ?? '-',
                'jumlah_item' => $items->count(),
                'ringkasan_item' => $itemNames !== '' ? $itemNames : '-',
                'total_qty' => $totalQty,
                'jumlah_pengukuran' => $totalPengukuran,
                'progres_persen' => (int) ($order->progres_persen ?? 0),
                'tahap_label' => $order->tahap_label,
                'estimasi_borongan' => $estimasiBorongan,
                'estimasi_omzet' => $estimasiOmzet,
                'status_pesanan' => $order->status_pesanan,
                'status_label' => $order->status_label,
            ];
        }

        $totalPesanan = count($rows);
        $calcRows = ($filters['tab'] === 'pesanan' && $filters['status'] === 'dibatalkan')
            ? collect($rows)
            : collect($rows)->where('status_pesanan', '!=', 'dibatalkan');

        $totalQty = (int) $calcRows->sum('total_qty');
        $totalPengukuran = (int) $calcRows->sum('jumlah_pengukuran');
        $totalBorongan = round((float) $calcRows->sum('estimasi_borongan'), 2);
        $totalOmzet = round((float) $calcRows->sum('estimasi_omzet'), 2);
        $porsiUpahPersen = $totalOmzet > 0 ? round(($totalBorongan / $totalOmzet) * 100, 1) : 0.0;
        $avgProgres = $calcRows->count() > 0
            ? round((float) $calcRows->avg('progres_persen'), 1)
            : 0.0;
        $countSelesai = collect($rows)->whereIn('status_pesanan', ['selesai', 'dikirim'])->count();
        $countAktif = collect($rows)->whereNotIn('status_pesanan', ['selesai', 'dikirim', 'dibatalkan'])->count();

        return [
            'title' => 'Ringkasan Pesanan B2B & Surat Perintah Kerja',
            'rows' => $rows,
            'totals' => [
                'total_pesanan' => $totalPesanan,
                'count_selesai' => $countSelesai,
                'count_aktif' => $countAktif,
                'total_qty' => $totalQty,
                'total_pengukuran' => $totalPengukuran,
                'avg_progres' => $avgProgres,
                'total_estimasi_borongan' => $totalBorongan,
                'total_estimasi_omzet' => $totalOmzet,
                'porsi_upah_persen' => $porsiUpahPersen,
            ],
        ];
    }

    /**
     * Agregasi Tab 3: Rekapitulasi Penggajian.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildPenggajianReport(array $filters): array
    {
        $query = Penggajian::query()
            ->with(['karyawan'])
            ->withCount('details');

        if ($filters['dari'] !== null && $filters['sampai'] !== null) {
            $query->where(function ($sub) use ($filters): void {
                $sub->where(function ($q1) use ($filters): void {
                    $q1->whereDate('tanggal_penggajian', '>=', $filters['dari'])
                        ->whereDate('tanggal_penggajian', '<=', $filters['sampai']);
                })->orWhere(function ($q2) use ($filters): void {
                    $q2->whereDate('periode_selesai', '>=', $filters['dari'])
                        ->whereDate('periode_selesai', '<=', $filters['sampai']);
                });
            });
        }

        if ($filters['tab'] === 'penggajian' && $filters['bagian'] !== '') {
            $query->bagian($filters['bagian']);
        }

        if ($filters['tab'] === 'penggajian' && $filters['status'] !== '') {
            $query->status($filters['status']);
        }

        if ($filters['tab'] === 'penggajian' && $filters['q'] !== '') {
            $query->search($filters['q']);
        }

        $slips = $query
            ->orderByDesc('periode_selesai')
            ->orderBy('karyawan_id')
            ->get();

        $rows = [];
        foreach ($slips as $slip) {
            $kry = $slip->karyawan;
            $bagianName = $kry?->bagian ?? '-';

            $rows[] = [
                'penggajian_id' => $slip->id,
                'kode_slip' => $slip->kode_slip,
                'periode_label' => $slip->periode_label,
                'tanggal_penggajian_label' => $slip->tanggal_penggajian?->translatedFormat('d M Y') ?? '-',
                'karyawan_id' => $slip->karyawan_id,
                'nama_karyawan' => $kry?->nama_lengkap ?? '-',
                'nomor_identitas' => $kry?->nomor_identitas ?? '-',
                'bagian' => $bagianName,
                'bobot_label' => Penggajian::persenBobotLabel($bagianName),
                'details_count' => (int) ($slip->details_count ?? 0),
                'pcs_normal' => (int) $slip->jumlah_pcs_target_selesai,
                'pcs_lembur' => (int) $slip->jumlah_pcs_lembur,
                'total_pcs' => (int) $slip->total_pcs_dikerjakan,
                'gaji_pokok' => round((float) $slip->gaji_pokok, 2),
                'bonus_lembur' => round((float) $slip->bonus_lembur, 2),
                'potongan' => round((float) $slip->potongan, 2),
                'total_penghasilan' => round((float) $slip->total_penghasilan, 2),
                'status_pembayaran' => $slip->status_pembayaran,
                'status_label' => $slip->status_label,
                'metode_pembayaran' => $slip->metode_pembayaran ?? '-',
            ];
        }

        $totalKaryawan = collect($rows)->pluck('karyawan_id')->unique()->count();
        $totalPenghasilan = round((float) collect($rows)->sum('total_penghasilan'), 2);
        $avgPerKaryawan = $totalKaryawan > 0 ? round($totalPenghasilan / $totalKaryawan, 2) : 0.0;

        return [
            'title' => 'Rekapitulasi Penggajian Karyawan Borongan',
            'rows' => $rows,
            'totals' => [
                'total_slip' => count($rows),
                'total_karyawan' => $totalKaryawan,
                'count_dibayar' => collect($rows)->where('status_pembayaran', 'dibayar')->count(),
                'count_pending' => collect($rows)->where('status_pembayaran', 'pending')->count(),
                'total_normal' => (int) collect($rows)->sum('pcs_normal'),
                'total_lembur' => (int) collect($rows)->sum('pcs_lembur'),
                'total_pcs' => (int) collect($rows)->sum('total_pcs'),
                'total_gaji_pokok' => round((float) collect($rows)->sum('gaji_pokok'), 2),
                'total_bonus' => round((float) collect($rows)->sum('bonus_lembur'), 2),
                'total_potongan' => round((float) collect($rows)->sum('potongan'), 2),
                'total_penghasilan' => $totalPenghasilan,
                'avg_per_karyawan' => $avgPerKaryawan,
            ],
        ];
    }
}
