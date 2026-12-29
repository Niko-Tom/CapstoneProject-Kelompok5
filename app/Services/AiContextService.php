<?php

namespace App\Services;

use App\Models\BobotDivisi;
use App\Models\DataPengukuran;
use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Penggajian;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AiContextService
{
    private const MAX_CONTEXT_CHARS = 3600;

    /**
     * Bangun konteks database lokal (Live RAG) berdasarkan pertanyaan pengguna.
     *
     * @return array{context: string, sources: array<int, string>}
     */
    public function build(string $question): array
    {
        $normalized = mb_strtolower(trim($question), 'UTF-8');
        $sources = [];
        $sections = [];

        // Selalu sertakan identitas, aturan bisnis SRS, dan 5 divisi resmi
        $sections[] = $this->buildFoundationSection();
        $sources[] = 'Bobot Divisi & Aturan Sistem';

        $spkCodes = $this->extractCodes($question, '/\bSPK-\d{4}-\d{1,5}\b/i');
        $slipCodes = $this->extractCodes($question, '/\bSLIP-\d{6}-\d{1,5}\b/i');
        $kryCodes = $this->extractCodes($question, '/\bKRY-\d{1,5}\b/i');
        $prdCodes = $this->extractCodes($question, '/\b(?:PRD|KAI)-\d{1,5}\b/i');
        $instCodes = $this->extractCodes($question, '/\bINST-(?:\d{4}-)?\d{1,5}\b/i');

        $isOverview = $this->hasAnyKeyword($normalized, [
            'ringkasan', 'rekap semua', 'operasional', 'kondisi', 'overview', 'hari ini', 'laporan',
        ]);

        $wantsPesanan = ! empty($spkCodes) || $isOverview || $this->hasAnyKeyword($normalized, [
            'pesanan', 'spk', 'order', 'deadline', 'tenggat', 'terlambat', 'telat', 'progres', 'progress', 'kirim', 'dikirim', 'selesai',
        ]);

        $asksTheoryOrFormula = $this->hasAnyKeyword($normalized, [
            'rumus', 'alur', 'cara hitung', 'pembagian', 'definisi', 'fungsi', 'jelaskan',
        ]);

        $asksLiveMetrics = ! empty($slipCodes) || $this->hasAnyKeyword($normalized, [
            'slip', 'bayar', 'dibayar', 'pending', 'menunggu', 'potongan', 'kasbon',
            'rekap', 'total', 'berapa', 'bulan ini', 'pekan ini', 'kondisi', 'output',
            'capaian', 'realisasi', 'target', 'siap digaji', 'belum digaji', 'produktif',
            'terbaik', 'top', 'peringkat', 'ranking',
        ]);

        $wantsProduksi = $isOverview || (
            $this->hasAnyKeyword($normalized, [
                'produksi', 'target', 'realisasi', 'lembur', 'ekstra',
                'cutting', 'bordir', 'penjahit', 'jahit', 'finishing', 'press',
                'siap digaji', 'belum digaji', 'capaian', 'output', 'harian',
                'produktif', 'terbaik', 'top', 'peringkat', 'ranking', 'beban',
            ])
            && (! $asksTheoryOrFormula || $asksLiveMetrics)
        );

        $wantsPenggajian = ! empty($slipCodes) || $isOverview || (
            $this->hasAnyKeyword($normalized, [
                'gaji', 'penggajian', 'upah', 'borongan', 'slip', 'bayar', 'dibayar',
                'pending', 'menunggu', 'bonus', 'potongan', 'bobot', 'tarif', 'kasbon',
            ])
            && (! $asksTheoryOrFormula || $asksLiveMetrics)
        );

        $wantsKaryawan = ! empty($kryCodes) || $this->hasAnyKeyword($normalized, [
            'karyawan', 'pegawai', 'pekerja', 'staf', 'staff', 'tukang', 'non-aktif', 'nonaktif',
        ]);

        $wantsPelanggan = ! empty($instCodes) || $this->hasAnyKeyword($normalized, [
            'pelanggan', 'klien', 'client', 'instansi', 'dinas', 'swasta', 'pendidikan', 'customer',
        ]);

        $wantsKatalog = ! empty($prdCodes) || $this->hasAnyKeyword($normalized, [
            'katalog', 'produk', 'kain', 'bahan', 'harga', 'min order', 'minimal',
            'seri', 'seragam', 'kemeja', 'celana', 'polo', 'jaket', 'drill', 'tropical', 'material',
        ]);

        $wantsPengukuran = $this->hasAnyKeyword($normalized, [
            'ukur', 'pengukuran', 'ukuran', 'size', 'bahu', 'dada', 'pinggang',
            'lengan', 'panjang badan', 'fitting', 'custom', 'draf', 'pemakai', 'nip',
        ]);

        if (! empty($spkCodes)) {
            $sections[] = $this->buildSpecificOrdersSection($spkCodes);
            $sources[] = 'Detail SPK';
        }

        if ($wantsPesanan) {
            $sections[] = $this->buildPesananSection();
            $sources[] = 'Pesanan (SPK)';
        }

        if ($wantsProduksi) {
            $sections[] = $this->buildProduksiSection($normalized);
            $sources[] = 'Target & Hasil Produksi';
        }

        $includeSlipList = ! empty($slipCodes)
            || ! $isOverview
            || $this->hasAnyKeyword($normalized, ['slip', 'daftar', 'rincian', 'siapa']);

        if ($wantsPenggajian) {
            $sections[] = $this->buildPenggajianSection($slipCodes, $includeSlipList);
            $sources[] = 'Penggajian Borongan';
        }

        if ($wantsKaryawan) {
            $sections[] = $this->buildKaryawanSection($normalized, $kryCodes);
            $sources[] = 'Data Karyawan';
        }

        if ($wantsPelanggan) {
            $sections[] = $this->buildPelangganSection($normalized, $instCodes);
            $sources[] = 'Pelanggan & Instansi';
        }

        if ($wantsKatalog) {
            $sections[] = $this->buildKatalogSection($normalized, $prdCodes);
            $sources[] = 'Katalog Produk';
        }

        if ($wantsPengukuran) {
            $sections[] = $this->buildPengukuranSection($question, $spkCodes);
            $sources[] = 'Data Pengukuran';
        }

        // Fallback hanya untuk pertanyaan umum non-teori tanpa kata kunci modul tertentu
        if (count($sections) === 1 && ! $asksTheoryOrFormula) {
            $sections[] = $this->buildPesananSection();
            $sections[] = $this->buildProduksiSection($normalized);
            $sections[] = $this->buildPenggajianSection([], false);
            $sources[] = 'Pesanan (SPK)';
            $sources[] = 'Target & Hasil Produksi';
            $sources[] = 'Penggajian Borongan';
        }

        $context = implode("\n\n", array_filter($sections));
        if (mb_strlen($context, 'UTF-8') > self::MAX_CONTEXT_CHARS) {
            $context = mb_substr($context, 0, self::MAX_CONTEXT_CHARS, 'UTF-8')
                . "\n...[konteks dipotong demi efisiensi]";
        }

        return [
            'context' => $context,
            'sources' => array_values(array_unique($sources)),
        ];
    }

    private function buildFoundationSection(): string
    {
        $weights = $this->getDivisionWeightsReadOnly();
        $todayLabel = now()->translatedFormat('l, d F Y');

        $lines = [
            '[IDENTITAS & ATURAN RESMI CV PRASTY MANDIRI]',
            "- Tanggal sistem: {$todayLabel} (WIB)",
            '- Bisnis: Konveksi B2B made-to-order (Nanggulan, Kulon Progo, D.I. Yogyakarta). Min. order ' . DetailPesanan::MIN_ORDER_PCS . ' pcs/item.',
            '- Fitur di luar cakupan (TIDAK ADA di sistem): stok/inventaris bahan baku, UMK/BPJS, DP/bukti bayar, OCR ukuran.',
            '- Rumus gaji borongan resmi (salin apa adanya, gunakan perkalian x):',
            '  * gaji_pokok = pcs_normal x (tarif_borongan_spk x bobot_divisi)',
            '  * bonus_lembur = pcs_lembur x (tarif_bonus_spk x bobot_divisi)',
            '  * total_penghasilan = (gaji_pokok + bonus_lembur) - potongan',
            '- Urutan resmi 5 divisi & bobot aktif saat ini (total bobot 100%):',
        ];

        foreach ($weights as $row) {
            $pct = BobotDivisi::formatPersen((float) $row['persentase']);
            $lines[] = "  {$row['urutan']}. {$row['bagian']} ({$pct}%): {$row['keterangan']}";
        }

        return implode("\n", $lines);
    }

    private function buildPesananSection(): string
    {
        $today = now()->startOfDay();
        $total = Pesanan::count();
        $byStatus = Pesanan::query()
            ->selectRaw('status_pesanan, COUNT(*) as total')
            ->groupBy('status_pesanan')
            ->pluck('total', 'status_pesanan');

        $activeOrders = Pesanan::query()
            ->aktif()
            ->with(['pelanggan:id,nama_instansi', 'detailPesanans:id,pesanan_id,jumlah_pesanan'])
            ->orderBy('deadline_produksi')
            ->get();

        $deadlineSoonOrLate = $activeOrders->filter(function (Pesanan $order) use ($today): bool {
            if (! $order->deadline_produksi) {
                return false;
            }
            $diff = (int) $today->diffInDays($order->deadline_produksi->copy()->startOfDay(), false);

            return $diff <= 7;
        })->take(8);

        $statusParts = [];
        foreach (Pesanan::STATUS_OPTIONS as $key => $label) {
            $statusParts[] = "{$label}: " . (int) ($byStatus[$key] ?? 0);
        }

        $lines = [
            '[PESANAN & SPK B2B]',
            "- Total SPK: {$total} | Aktif: {$activeOrders->count()} (" . implode(', ', $statusParts) . ')',
        ];

        if ($deadlineSoonOrLate->isNotEmpty()) {
            $lines[] = '- SPK aktif tenggat <= 7 hari atau lewat tenggat:';
            foreach ($deadlineSoonOrLate as $order) {
                $diff = (int) $today->diffInDays($order->deadline_produksi->copy()->startOfDay(), false);
                $deadlineInfo = $diff < 0
                    ? 'LEWAT ' . abs($diff) . ' hari'
                    : ($diff === 0 ? 'HARI INI' : "H-{$diff}");
                $dlDate = $order->deadline_produksi->translatedFormat('d M Y');
                $lines[] = "  * {$order->kode_pesanan} | " . ($order->pelanggan?->nama_instansi ?? '-')
                    . " | {$order->total_qty} pcs | Progres {$order->progres_persen}% ({$order->tahap_label})"
                    . " | Tenggat {$dlDate} ({$deadlineInfo})";
            }
        } else {
            $lines[] = '- Tidak ada SPK aktif dengan tenggat <= 7 hari atau lewat tenggat.';
        }

        $shownIds = $deadlineSoonOrLate->pluck('id')->all();
        $recent = $activeOrders
            ->reject(fn (Pesanan $order) => in_array($order->id, $shownIds, true))
            ->sortByDesc('id')
            ->take(5);

        if ($recent->isNotEmpty()) {
            $lines[] = '- SPK aktif lainnya (maks 5):';
            foreach ($recent as $order) {
                $dlDate = $order->deadline_produksi?->translatedFormat('d M Y') ?? '-';
                $lines[] = "  * {$order->kode_pesanan} | " . ($order->pelanggan?->nama_instansi ?? '-')
                    . " | {$order->total_qty} pcs | {$order->status_label} | {$order->progres_persen}% | Tenggat {$dlDate}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $spkCodes
     */
    private function buildSpecificOrdersSection(array $spkCodes): string
    {
        $orders = Pesanan::query()
            ->whereIn('kode_pesanan', $spkCodes)
            ->with([
                'pelanggan:id,kode_instansi,nama_instansi,kategori',
                'detailPesanans.targetProduksis.karyawan:id,bagian',
                'detailPesanans' => fn ($q) => $q->withCount('dataPengukurans'),
            ])
            ->get();

        if ($orders->isEmpty()) {
            return '[DETAIL SPK]' . "\n- SPK tidak ditemukan: " . implode(', ', $spkCodes);
        }

        $lines = ['[DETAIL SPK SPESIFIK]'];
        foreach ($orders as $order) {
            $dl = $order->deadline_produksi?->translatedFormat('d M Y') ?? '-';
            $lines[] = "- {$order->kode_pesanan} | " . ($order->pelanggan?->nama_instansi ?? '-')
                . " | Status: {$order->status_label} | Tahap: {$order->tahap_label}"
                . " | Progres: {$order->progres_persen}% | Total: {$order->total_qty} pcs | Tenggat: {$dl}";

            foreach ($order->detailPesanans as $detail) {
                $perBagian = $detail->realisasiPerBagian();
                $bagParts = [];
                foreach ($perBagian as $bag => $done) {
                    $bagParts[] = "{$bag}: {$done}/{$detail->jumlah_pesanan}";
                }
                $lines[] = "  * Item: {$detail->nama_item} ({$detail->jumlah_pesanan} pcs, ukur: {$detail->metode_ukur},"
                    . " data ukuran: {$detail->data_pengukurans_count} org, tarif pokok SPK: "
                    . $this->formatRupiah((float) $detail->tarif_borongan_pokok) . ')';
                $lines[] = '    Realisasi divisi: ' . implode(', ', $bagParts);
            }
        }

        return implode("\n", $lines);
    }

    private function buildProduksiSection(string $normalized): string
    {
        $todayStr = now()->toDateString();
        $todayRecords = TargetProduksi::query()
            ->aktif()
            ->tanggal($todayStr)
            ->get();

        $todayTarget = (int) $todayRecords->sum('target_pcs');
        $todayNormal = (int) $todayRecords->sum('realisasi_target_pcs');
        $todayEkstra = (int) $todayRecords->sum('pcs_tambahan_lembur');
        $todayTotal = $todayNormal + $todayEkstra;
        $todayPct = $todayTarget > 0 ? round(($todayTotal / $todayTarget) * 100, 1) : 0.0;

        $start30 = now()->subDays(29)->toDateString();
        $records30 = TargetProduksi::query()
            ->aktif()
            ->with('karyawan:id,nama_lengkap,nomor_identitas,bagian')
            ->whereDate('tanggal_produksi', '>=', $start30)
            ->whereDate('tanggal_produksi', '<=', $todayStr)
            ->get();

        $lines = [
            '[TARGET & HASIL PRODUKSI]',
            "- Hari ini ({$todayStr}): {$todayRecords->count()} catatan | Target {$todayTarget} pcs | Realisasi {$todayTotal} pcs (normal {$todayNormal}, lembur {$todayEkstra}) | Capaian {$todayPct}%",
            '- Output 5 divisi (30 hari terakhir):',
        ];

        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
            $subset = $records30->filter(fn (TargetProduksi $tp) => $tp->karyawan?->bagian === $bagian);
            $targetSum = (int) $subset->sum('target_pcs');
            $normalSum = (int) $subset->sum('realisasi_target_pcs');
            $ekstraSum = (int) $subset->sum('pcs_tambahan_lembur');
            $totalOut = $normalSum + $ekstraSum;
            $pct = $targetSum > 0 ? round(($totalOut / $targetSum) * 100, 1) : 0.0;
            $lines[] = "  * {$bagian}: output {$totalOut} pcs / target {$targetSum} pcs (lembur {$ekstraSum} pcs, capaian {$pct}%)";
        }

        // Catatan siap digaji (belum masuk penggajian_details)
        $siapDigajiQuery = TargetProduksi::query()->siapDigaji();
        $siapCount = (clone $siapDigajiQuery)->count();
        $siapKaryawan = (clone $siapDigajiQuery)->distinct('karyawan_id')->count('karyawan_id');
        $lines[] = "- Siap digaji (belum masuk slip): {$siapCount} catatan dari {$siapKaryawan} karyawan.";

        if ($siapCount > 0 && $this->hasAnyKeyword($normalized, ['siap digaji', 'belum digaji', 'catatan', 'pending'])) {
            $sampleSiap = TargetProduksi::query()
                ->siapDigaji()
                ->with(['karyawan:id,nama_lengkap,bagian', 'detailPesanan.pesanan:id,kode_pesanan'])
                ->orderByDesc('tanggal_produksi')
                ->limit(6)
                ->get();

            foreach ($sampleSiap as $tp) {
                $tgl = $tp->tanggal_produksi?->toDateString() ?? '-';
                $spk = $tp->detailPesanan?->pesanan?->kode_pesanan ?? '-';
                $lines[] = "  * {$tp->kode_produksi} | {$tgl} | " . ($tp->karyawan?->nama_lengkap ?? '-')
                    . ' (' . ($tp->karyawan?->bagian ?? '-') . ") | {$spk} | {$tp->total_hasil_pcs} pcs"
                    . ' | Est. upah: ' . $this->formatRupiah($tp->estimasi_total_upah);
            }
        }

        if ($this->hasAnyKeyword($normalized, ['produktif', 'terbaik', 'top', 'paling', 'peringkat', 'ranking'])) {
            $top = $records30
                ->groupBy('karyawan_id')
                ->map(fn (Collection $g) => [
                    'nama' => $g->first()->karyawan?->nama_lengkap ?? '-',
                    'bagian' => $g->first()->karyawan?->bagian ?? '-',
                    'pcs' => (int) $g->sum(fn (TargetProduksi $tp) => $tp->total_hasil_pcs),
                ])
                ->sortByDesc('pcs')
                ->take(5);

            if ($top->isNotEmpty()) {
                $lines[] = '- 5 karyawan output tertinggi (30 hari):';
                foreach ($top as $item) {
                    $lines[] = "  * {$item['nama']} ({$item['bagian']}): {$item['pcs']} pcs";
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $slipCodes
     */
    private function buildPenggajianSection(array $slipCodes, bool $includeList = true): string
    {
        $paidAgg = Penggajian::query()
            ->where('status_pembayaran', 'dibayar')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(gaji_pokok),0) as gp, COALESCE(SUM(bonus_lembur),0) as bl, COALESCE(SUM(potongan),0) as pot, COALESCE(SUM(total_penghasilan),0) as tot')
            ->first();

        $pendingAgg = Penggajian::query()
            ->where('status_pembayaran', 'pending')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(gaji_pokok),0) as gp, COALESCE(SUM(bonus_lembur),0) as bl, COALESCE(SUM(potongan),0) as pot, COALESCE(SUM(total_penghasilan),0) as tot')
            ->first();

        $paidCount = (int) ($paidAgg->cnt ?? 0);
        $pendingCount = (int) ($pendingAgg->cnt ?? 0);
        $paidTotal = (float) ($paidAgg->tot ?? 0);
        $pendingTotal = (float) ($pendingAgg->tot ?? 0);

        $lines = [
            '[PENGGAJIAN BORONGAN KARYAWAN — BUKAN NILAI/OMZET PESANAN SPK]',
            '- Total slip gaji: ' . ($paidCount + $pendingCount) . ' slip | Total gaji borongan tercatat: ' . $this->formatRupiah($paidTotal + $pendingTotal),
            "- Gaji Sudah Dibayar: {$paidCount} slip | " . $this->formatRupiah($paidTotal)
                . ' (pokok ' . $this->formatRupiah((float) ($paidAgg->gp ?? 0))
                . ', bonus ' . $this->formatRupiah((float) ($paidAgg->bl ?? 0))
                . ', potongan ' . $this->formatRupiah((float) ($paidAgg->pot ?? 0)) . ')',
            "- Gaji Menunggu Pembayaran: {$pendingCount} slip | " . $this->formatRupiah($pendingTotal)
                . ' (pokok ' . $this->formatRupiah((float) ($pendingAgg->gp ?? 0))
                . ', bonus ' . $this->formatRupiah((float) ($pendingAgg->bl ?? 0))
                . ', potongan ' . $this->formatRupiah((float) ($pendingAgg->pot ?? 0)) . ')',
        ];

        if (! $includeList) {
            return implode("\n", $lines);
        }

        $slipsQuery = Penggajian::query()
            ->with(['karyawan:id,nama_lengkap,bagian', 'details:id,penggajian_id,kode_pesanan,nama_item,jumlah_pcs_target_selesai,jumlah_pcs_lembur,subtotal_penghasilan']);

        if (! empty($slipCodes)) {
            $slips = $slipsQuery->whereIn('kode_slip', $slipCodes)->get();
            $lines[] = '- Slip spesifik dicari:';
        } else {
            $slips = $slipsQuery->orderByDesc('periode_selesai')->orderByDesc('id')->limit(5)->get();
            $lines[] = '- 5 slip gaji terbaru:';
        }

        if ($slips->isEmpty()) {
            $lines[] = '  * Tidak ada slip gaji ditemukan.';
        } else {
            foreach ($slips as $slip) {
                $spkList = $slip->details->pluck('kode_pesanan')->filter()->unique()->implode(', ');
                $lines[] = "  * {$slip->kode_slip} - " . ($slip->karyawan?->nama_lengkap ?? '-')
                    . ' (' . ($slip->karyawan?->bagian ?? '-') . "), {$slip->periode_label}, "
                    . "normal {$slip->jumlah_pcs_target_selesai} pcs, lembur {$slip->jumlah_pcs_lembur} pcs, "
                    . 'total ' . $this->formatRupiah((float) $slip->total_penghasilan)
                    . ", {$slip->status_label}" . ($spkList !== '' ? " ({$spkList})" : '');
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $kryCodes
     */
    private function buildKaryawanSection(string $normalized, array $kryCodes): string
    {
        $total = Karyawan::count();
        $aktif = Karyawan::aktif()->count();
        $byBagian = Karyawan::aktif()
            ->selectRaw('bagian, COUNT(*) as total')
            ->groupBy('bagian')
            ->pluck('total', 'bagian');

        $parts = [];
        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
            $parts[] = "{$bagian}: " . (int) ($byBagian[$bagian] ?? 0);
        }

        $lines = [
            '[DATA KARYAWAN]',
            "- Total karyawan: {$total} | Aktif: {$aktif} | Non-aktif: " . ($total - $aktif),
            '- Aktif per divisi: ' . implode(', ', $parts),
        ];

        $query = Karyawan::query();
        if (! empty($kryCodes)) {
            $query->whereIn('nomor_identitas', $kryCodes);
        } else {
            $matchedBagian = null;
            foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
                if (str_contains($normalized, mb_strtolower($bagian, 'UTF-8'))) {
                    $matchedBagian = $bagian;
                    break;
                }
            }
            if ($matchedBagian !== null) {
                $query->where('bagian', $matchedBagian);
            }
        }

        $sample = $query->orderBy('bagian')->orderBy('nama_lengkap')->limit(10)->get();
        if ($sample->isNotEmpty()) {
            $lines[] = '- Daftar sampel (maks 10):';
            foreach ($sample as $kry) {
                $lines[] = "  * {$kry->nomor_identitas} | {$kry->nama_lengkap} | {$kry->bagian} | {$kry->status}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $instCodes
     */
    private function buildPelangganSection(string $normalized, array $instCodes): string
    {
        $total = Pelanggan::count();
        $aktif = Pelanggan::aktif()->count();
        $byKat = Pelanggan::query()
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        $katParts = [];
        foreach (array_keys(Pelanggan::KATEGORI_OPTIONS) as $kat) {
            $katParts[] = "{$kat}: " . (int) ($byKat[$kat] ?? 0);
        }

        $lines = [
            '[PELANGGAN / INSTANSI B2B]',
            "- Total: {$total} | Aktif: {$aktif} (" . implode(', ', $katParts) . ')',
        ];

        $query = Pelanggan::query()->withCount('pesanans');
        if (! empty($instCodes)) {
            $query->whereIn('kode_instansi', $instCodes);
        } else {
            foreach (array_keys(Pelanggan::KATEGORI_OPTIONS) as $kat) {
                if (str_contains($normalized, mb_strtolower(explode(' ', $kat)[0], 'UTF-8'))) {
                    $query->kategori($kat);
                    break;
                }
            }
        }

        $rows = $query->orderByDesc('pesanans_count')->limit(8)->get();
        if ($rows->isNotEmpty()) {
            $lines[] = '- Instansi (maks 8):';
            foreach ($rows as $pl) {
                $lines[] = "  * {$pl->kode_instansi} | {$pl->nama_instansi} | {$pl->kategori} | {$pl->wilayah} | {$pl->pesanans_count} SPK | {$pl->status_aktif}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $prdCodes
     */
    private function buildKatalogSection(string $normalized, array $prdCodes): string
    {
        $total = KatalogProduk::aktif()->count();
        $produkCount = KatalogProduk::aktif()->produk()->count();
        $kainCount = KatalogProduk::aktif()->materialKain()->count();

        $lines = [
            '[KATALOG PRODUK & MATERIAL KAIN — ESTIMASI HARGA MULAI]',
            "- Total aktif: {$total} ({$produkCount} produk garment, {$kainCount} material kain)",
        ];

        $query = KatalogProduk::query()->aktif();
        if (! empty($prdCodes)) {
            $query->whereIn('kode_produk', $prdCodes);
        } else {
            $terms = array_filter([
                str_contains($normalized, 'kemeja') ? 'kemeja' : null,
                str_contains($normalized, 'celana') ? 'celana' : null,
                str_contains($normalized, 'polo') ? 'polo' : null,
                str_contains($normalized, 'jaket') ? 'jaket' : null,
                str_contains($normalized, 'drill') ? 'drill' : null,
                str_contains($normalized, 'tropical') ? 'tropical' : null,
                str_contains($normalized, 'kain') || str_contains($normalized, 'material') ? 'material' : null,
            ]);

            if (in_array('material', $terms, true)) {
                $query->materialKain();
            } else {
                $firstTerm = reset($terms);
                if (is_string($firstTerm) && $firstTerm !== '') {
                    $query->search($firstTerm);
                }
            }
        }

        $items = $query->urut()->limit(8)->get();
        foreach ($items as $item) {
            $bahan = $item->rekomendasi_bahan ? ' | Bahan: ' . Str::limit($item->rekomendasi_bahan, 45) : '';
            $lines[] = "  * {$item->kode_produk} | {$item->nama_produk} ({$item->kategori}) | Est. mulai {$item->harga_formatted} | Min {$item->min_order_pcs} pcs{$bahan}";
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $spkCodes
     */
    private function buildPengukuranSection(string $question, array $spkCodes): string
    {
        $total = DataPengukuran::count();
        $lengkap = DataPengukuran::where('status_fitting', 'lengkap')->count();
        $draf = DataPengukuran::where('status_fitting', 'draf')->count();
        $custom = DataPengukuran::where('is_custom', true)->count();

        $sizes = DataPengukuran::query()
            ->selectRaw('kategori_size, COUNT(*) as total')
            ->groupBy('kategori_size')
            ->pluck('total', 'kategori_size')
            ->all();

        $sizeParts = [];
        foreach ($sizes as $size => $cnt) {
            $sizeParts[] = "{$size}: {$cnt}";
        }

        $lines = [
            '[DATA PENGUKURAN ANTROPOMETRI (5 PARAMETER)]',
            "- Total data: {$total} | Lengkap: {$lengkap} | Draf: {$draf} | Custom: {$custom}",
            '- Distribusi ukuran: ' . (! empty($sizeParts) ? implode(', ', $sizeParts) : 'belum ada'),
            '- Label resmi 5 parameter: ' . implode(', ', array_values(DataPengukuran::PARAMETER_LABELS)),
        ];

        $searchTerm = $this->extractWearerSearchTerm($question);
        if (! empty($spkCodes) || $searchTerm !== null) {
            $query = DataPengukuran::query()->with('detailPesanan.pesanan:id,kode_pesanan');
            if (! empty($spkCodes)) {
                $query->whereHas('detailPesanan.pesanan', fn ($pq) => $pq->whereIn('kode_pesanan', $spkCodes));
            }
            if ($searchTerm !== null) {
                $query->search($searchTerm);
            }

            $rows = $query->orderByDesc('id')->limit(5)->get();
            if ($rows->isNotEmpty()) {
                $lines[] = '- Detail pemakai terkait (dibatasi 5 baris demi privasi):';
                foreach ($rows as $row) {
                    $spk = $row->detailPesanan?->pesanan?->kode_pesanan ?? '-';
                    $dims = DataPengukuran::PARAMETER_LABELS['lingkar_bahu'] . ' ' . ($row->lingkar_bahu ?? '-') . 'cm, '
                        . DataPengukuran::PARAMETER_LABELS['lebar_dada'] . ' ' . ($row->lebar_dada ?? '-') . 'cm, '
                        . DataPengukuran::PARAMETER_LABELS['lingkar_pinggang'] . ' ' . ($row->lingkar_pinggang ?? '-') . 'cm, '
                        . DataPengukuran::PARAMETER_LABELS['panjang_badan'] . ' ' . ($row->panjang_badan ?? '-') . 'cm, '
                        . DataPengukuran::PARAMETER_LABELS['panjang_lengan'] . ' ' . ($row->panjang_lengan ?? '-') . 'cm';
                    $lines[] = "  * {$row->nama_pemakai} ({$spk}) | {$row->kategori_size_label} | {$row->status_fitting} | {$dims}";
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Baca bobot divisi secara read-only agar permintaan AI tidak mengubah tabel.
     *
     * @return array<int, array{bagian: string, persentase: float, keterangan: string, urutan: int}>
     */
    private function getDivisionWeightsReadOnly(): array
    {
        try {
            $rows = BobotDivisi::query()->orderBy('urutan')->orderBy('id')->get();
            if ($rows->isNotEmpty()) {
                return $rows->map(fn (BobotDivisi $r) => [
                    'bagian' => $r->bagian,
                    'persentase' => (float) $r->persentase,
                    'keterangan' => (string) ($r->keterangan ?? ''),
                    'urutan' => (int) $r->urutan,
                ])->all();
            }
        } catch (\Throwable) {
            // Fallback ke DEFAULT_ROWS
        }

        return BobotDivisi::DEFAULT_ROWS;
    }

    /**
     * @return array<int, string>
     */
    private function extractCodes(string $text, string $pattern): array
    {
        if (preg_match_all($pattern, $text, $matches) === false || empty($matches[0])) {
            return [];
        }

        return array_values(array_unique(array_map('strtoupper', $matches[0])));
    }

    private function extractWearerSearchTerm(string $question): ?string
    {
        if (preg_match('/\b(\d{6,})\b/', $question, $nipMatch)) {
            return $nipMatch[1];
        }

        if (preg_match('/(?:pemakai|atas nama|milik)\s+([A-Za-z][A-Za-z\s\.]{2,40})/i', $question, $match)) {
            $candidate = trim(preg_replace('/\b(di|pada|spk|hari|ini|dong|ya|mohon)\b.*$/i', '', $match[1]) ?? '');
            $ignored = ['data', 'semua', 'total', 'rekap', 'jumlah', 'status', 'custom', 'lengkap', 'draf', 'individu', 'tubuh'];
            if ($candidate !== '' && ! in_array(mb_strtolower($candidate, 'UTF-8'), $ignored, true)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private function hasAnyKeyword(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/iu', $haystack) === 1) {
                return true;
            }
        }

        return false;
    }

    private function formatRupiah(float $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}