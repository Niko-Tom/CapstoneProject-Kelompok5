<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Support\CompanyProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicOrderTrackingController extends Controller
{
    /**
     * Metadata tampilan 5 divisi resmi workshop untuk log kemajuan publik.
     *
     * @var array<string, array{judul: string, deskripsi: string, icon: string}>
     */
    private const DIVISION_META = [
        'Cutting' => [
            'judul' => 'Pola & Pemotongan Kain (Cutting)',
            'deskripsi' => 'Pemotongan kain presisi mengikuti pola dan rincian ukuran sesuai SPK.',
            'icon' => 'scissors',
        ],
        'Bordir' => [
            'judul' => 'Bordir Komputer Logo & Atribut (Bordir)',
            'deskripsi' => 'Aplikasi bordir identitas instansi, logo, dan nama dengan kerapatan benang presisi.',
            'icon' => 'sparkles',
        ],
        'Penjahit' => [
            'judul' => 'Perakitan Jahit & Obras (Penjahit)',
            'deskripsi' => 'Penyatuan komponen garmen, jahitan penguat titik beban, serta pemasangan aksesoris.',
            'icon' => 'layers',
        ],
        'Finishing' => [
            'judul' => 'Quality Control & Pembersihan Benang (Finishing)',
            'deskripsi' => 'Pembersihan sisa benang, pemasangan kancing/lubang kancing, dan inspeksi mutu jahitan.',
            'icon' => 'check-badge',
        ],
        'Tukang Press' => [
            'judul' => 'Setrika Uap & Pengemasan Akhir (Tukang Press)',
            'deskripsi' => 'Setrika uap industri, pelipatan rapi, dan pengemasan per ukuran siap serah terima.',
            'icon' => 'cube',
        ],
    ];

    public function index(Request $request): View
    {
        $rawKode = trim((string) $request->query('kode', ''));
        $rawKontak = trim((string) $request->query('kontak', ''));

        $normalizedKode = ltrim(strtoupper(preg_replace('/\s+/', '', $rawKode) ?? ''), '#');
        $hasSearched = $normalizedKode !== '';

        $tracking = null;
        $notFound = false;

        if ($hasSearched) {
            $pesanan = Pesanan::query()
                ->with([
                    'pelanggan:id,nama_instansi,kategori,wilayah,nama_kontak_person,no_hp_wa,email',
                    'detailPesanans:id,pesanan_id,nama_item,bahan_kain,kategori_jahit,metode_ukur,jumlah_pesanan,qty_s,qty_m,qty_l,qty_xl,qty_xxl,qty_custom',
                ])
                ->whereRaw('UPPER(kode_pesanan) = ?', [$normalizedKode])
                ->first();

            if ($pesanan) {
                $tracking = $this->buildTrackingPayload($pesanan, $rawKontak);
            } else {
                $notFound = true;
            }
        }

        return view('public.lacak-pesanan', [
            'company' => CompanyProfile::all(),
            'queryKode' => $rawKode,
            'queryKontak' => $rawKontak,
            'hasSearched' => $hasSearched,
            'notFound' => $notFound,
            'tracking' => $tracking,
        ]);
    }

    /**
     * Susun payload publik yang aman tanpa membocorkan tarif, upah, nama pekerja, atau ukuran individu.
     *
     * @return array<string, mixed>
     */
    private function buildTrackingPayload(Pesanan $pesanan, string $rawKontak): array
    {
        $totalQty = max(0, (int) $pesanan->total_qty);

        // Ambil realisasi produksi aktif per divisi (hanya kolom divisi, tanggal, dan qty — tanpa nama karyawan)
        $records = TargetProduksi::query()
            ->with('karyawan:id,bagian')
            ->aktif()
            ->pesanan((string) $pesanan->id)
            ->orderBy('tanggal_produksi')
            ->get(['id', 'karyawan_id', 'detail_pesanan_id', 'tanggal_produksi', 'realisasi_target_pcs', 'pcs_tambahan_lembur', 'updated_at']);

        $divisiLogs = $this->buildDivisionLogs($records, $totalQty, $pesanan->status_pesanan);
        $avgPersen = $this->resolveOverallPercent($pesanan, $divisiLogs);

        $isCancelled = $pesanan->status_pesanan === 'dibatalkan';
        $isCompleted = in_array($pesanan->status_pesanan, ['selesai', 'dikirim'], true);

        $picVerification = $this->evaluatePicVerification($pesanan, $rawKontak);
        $milestones = $this->buildMilestones($pesanan, $divisiLogs, $avgPersen);
        $scheduleNote = $this->resolveScheduleNote($pesanan, $avgPersen);

        $lastDate = $records->max('tanggal_produksi');
        $lastUpdatedLabel = $lastDate
            ? Carbon::parse($lastDate)->translatedFormat('d M Y')
            : ($pesanan->updated_at?->translatedFormat('d M Y') ?? '-');

        $firstItem = $pesanan->detailPesanans->first();
        $extraCount = max(0, $pesanan->detailPesanans->count() - 1);
        $ringkasanItem = ($firstItem?->nama_item ?? 'Seragam Custom B2B')
            . ($extraCount > 0 ? " (+{$extraCount} model lainnya)" : '');

        $itemsSummary = $pesanan->detailPesanans->map(function ($detail): array {
            $sizeParts = [];
            foreach (['S' => $detail->qty_s, 'M' => $detail->qty_m, 'L' => $detail->qty_l, 'XL' => $detail->qty_xl, 'XXL' => $detail->qty_xxl, 'Custom' => $detail->qty_custom] as $label => $qty) {
                if ((int) $qty > 0) {
                    $sizeParts[] = "{$label}: {$qty}";
                }
            }

            return [
                'nama_item' => $detail->nama_item,
                'bahan_kain' => $detail->bahan_kain ?: 'Standar Industri',
                'jumlah_pesanan' => (int) $detail->jumlah_pesanan,
                'metode_label' => $detail->metode_ukur === 'ukur_individu' ? 'Pengukuran Individu' : 'Size Matrix',
                'ukuran_ringkas' => ! empty($sizeParts) ? implode(', ', $sizeParts) : 'Sesuai daftar ukuran SPK',
            ];
        })->values()->all();

        $waMessage = "Halo CV Prasty Mandiri, saya ingin menanyakan update pengiriman/produksi untuk pesanan {$pesanan->kode_pesanan}.";

        return [
            'kode_pesanan' => $pesanan->kode_pesanan,
            'nama_instansi' => $pesanan->pelanggan?->nama_instansi ?? 'Instansi Mitra',
            'sektor_instansi' => $pesanan->pelanggan?->kategori ?? 'Mitra B2B',
            'status_pesanan' => $pesanan->status_pesanan,
            'status_label' => $pesanan->status_label,
            'status_tone' => $this->resolveStatusTone($pesanan->status_pesanan),
            'tahap_label' => $isCancelled ? 'Pesanan Dibatalkan' : $pesanan->tahap_label,
            'progres_persen' => $avgPersen,
            'is_cancelled' => $isCancelled,
            'is_completed' => $isCompleted,
            'schedule_note' => $scheduleNote['text'],
            'schedule_tone' => $scheduleNote['tone'],
            'ringkasan_item' => $ringkasanItem,
            'total_qty' => $totalQty,
            'total_model' => $pesanan->detailPesanans->count(),
            'tanggal_pesanan' => $pesanan->tanggal_pesanan?->translatedFormat('d F Y') ?? '-',
            'deadline_produksi' => $pesanan->deadline_produksi?->translatedFormat('d F Y') ?? '-',
            'last_updated_label' => $lastUpdatedLabel,
            'items' => $itemsSummary,
            'milestones' => $milestones,
            'divisions' => $divisiLogs,
            'pic_verification' => $picVerification,
            'verified_delivery' => $picVerification['status'] === 'verified' ? [
                'nama_pic' => $pesanan->pelanggan?->nama_kontak_person ?: '-',
                'metode_penyerahan' => $pesanan->metode_penyerahan_label,
                'wilayah' => $pesanan->pelanggan?->wilayah ?: 'Sesuai alamat SPK',
            ] : null,
            'wa_url' => CompanyProfile::whatsappUrl($waMessage),
        ];
    }

    /**
     * Hitung progres 5 divisi kerja dari realisasi TargetProduksi.
     *
     * @param Collection<int, TargetProduksi> $records
     * @return array<int, array<string, mixed>>
     */
    private function buildDivisionLogs(Collection $records, int $totalQty, string $statusPesanan): array
    {
        $logs = [];
        $orderComplete = in_array($statusPesanan, ['selesai', 'dikirim'], true);

        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
            $meta = self::DIVISION_META[$bagian] ?? [
                'judul' => $bagian,
                'deskripsi' => 'Tahap produksi garmen workshop.',
                'icon' => 'layers',
            ];

            $divRecords = $records->filter(fn (TargetProduksi $tp) => $tp->karyawan?->bagian === $bagian);
            $donePcs = (int) $divRecords->sum(fn (TargetProduksi $tp) => $tp->total_hasil_pcs);
            $cappedPcs = $totalQty > 0 ? min($totalQty, $donePcs) : $donePcs;

            if ($orderComplete && $donePcs === 0 && $totalQty > 0) {
                $persen = 100;
                $cappedPcs = $totalQty;
            } elseif ($totalQty > 0) {
                $persen = min(100, (int) round(($donePcs / $totalQty) * 100));
            } else {
                $persen = 0;
            }

            $lastDivDate = $divRecords->max('tanggal_produksi');
            $dateLabel = $lastDivDate
                ? Carbon::parse($lastDivDate)->translatedFormat('d M Y')
                : null;

            if ($persen >= 100) {
                $state = 'done';
                $badgeText = '100% SELESAI';
                $subText = $dateLabel ? "Selesai • {$dateLabel}" : 'Tahap Selesai';
            } elseif ($persen > 0) {
                $state = 'active';
                $badgeText = "{$persen}% BERJALAN";
                $subText = $dateLabel ? "Update • {$dateLabel}" : 'Sedang Dikerjakan';
            } else {
                $state = 'pending';
                $badgeText = 'MENUNGGU GILIRAN';
                $subText = 'Belum dimulai';
            }

            $logs[] = [
                'bagian' => $bagian,
                'judul' => $meta['judul'],
                'deskripsi' => $meta['deskripsi'],
                'icon' => $meta['icon'],
                'done_pcs' => $cappedPcs,
                'total_qty' => $totalQty,
                'persen' => $persen,
                'state' => $state,
                'badge_text' => $badgeText,
                'sub_text' => $subText,
                'last_date' => $dateLabel,
            ];
        }

        return $logs;
    }

    /**
     * Tentukan persentase progres keseluruhan yang sinkron antara status pesanan dan rata-rata 5 divisi.
     *
     * @param array<int, array<string, mixed>> $divisiLogs
     */
    private function resolveOverallPercent(Pesanan $pesanan, array $divisiLogs): int
    {
        if ($pesanan->status_pesanan === 'dibatalkan') {
            return 0;
        }

        if (in_array($pesanan->status_pesanan, ['selesai', 'dikirim'], true)) {
            return 100;
        }

        $hasAnyProgress = collect($divisiLogs)->sum('persen') > 0;
        if ($hasAnyProgress && count($divisiLogs) > 0) {
            return min(100, (int) round(collect($divisiLogs)->avg('persen')));
        }

        return max(0, min(100, (int) $pesanan->progres_persen));
    }

    /**
     * Susun 5 fase milestone horizontal sesuai alur konveksi.
     *
     * @param array<int, array<string, mixed>> $divisiLogs
     * @return array<int, array<string, string>>
     */
    private function buildMilestones(Pesanan $pesanan, array $divisiLogs, int $avgPersen): array
    {
        $byBagian = collect($divisiLogs)->keyBy('bagian');

        $cuttingPct = (int) ($byBagian->get('Cutting')['persen'] ?? 0);
        $bordirPct = (int) ($byBagian->get('Bordir')['persen'] ?? 0);
        $jahitPct = (int) ($byBagian->get('Penjahit')['persen'] ?? 0);
        $finishingPct = (int) ($byBagian->get('Finishing')['persen'] ?? 0);
        $pressPct = (int) ($byBagian->get('Tukang Press')['persen'] ?? 0);

        $phase2Pct = (int) round(($cuttingPct + $bordirPct) / 2);
        $phase4Pct = (int) round(($finishingPct + $pressPct) / 2);

        $isCancelled = $pesanan->status_pesanan === 'dibatalkan';
        $isShipped = $pesanan->status_pesanan === 'dikirim';
        $isReady = $pesanan->status_pesanan === 'selesai' || $avgPersen >= 100;

        $tglPesan = $pesanan->tanggal_pesanan?->translatedFormat('d M Y') ?? '-';
        $tglDeadline = $pesanan->deadline_produksi?->translatedFormat('d M Y') ?? '-';

        // Fase 1: Pesanan Baru (SPK Diterbitkan)
        $f1State = $isCancelled ? 'cancelled' : 'done';
        $f1Foot = $isCancelled ? 'Dibatalkan' : "Selesai • {$tglPesan}";

        // Fase 2: Cutting & Bordir
        if ($isCancelled) {
            $f2State = 'pending';
            $f2Foot = 'Dihentikan';
        } elseif ($phase2Pct >= 100 || $isReady || $isShipped) {
            $f2State = 'done';
            $f2Date = $byBagian->get('Bordir')['last_date'] ?: $byBagian->get('Cutting')['last_date'];
            $f2Foot = $f2Date ? "Selesai • {$f2Date}" : 'Selesai';
        } elseif ($phase2Pct > 0 || $pesanan->tahap_produksi === 'potong_kain') {
            $f2State = 'active';
            $f2Foot = "Berjalan • {$phase2Pct}%";
        } else {
            $f2State = $pesanan->status_pesanan === 'pending' ? 'active' : 'pending';
            $f2Foot = $pesanan->status_pesanan === 'pending' ? 'Antrean Produksi' : 'Menunggu';
        }

        // Fase 3: Produksi Jahit
        if ($isCancelled) {
            $f3State = 'pending';
            $f3Foot = 'Dihentikan';
        } elseif ($jahitPct >= 100 || $isReady || $isShipped) {
            $f3State = 'done';
            $f3Date = $byBagian->get('Penjahit')['last_date'];
            $f3Foot = $f3Date ? "Selesai • {$f3Date}" : 'Selesai';
        } elseif ($jahitPct > 0 || $pesanan->tahap_produksi === 'jahit_perakitan') {
            $f3State = 'active';
            $f3Foot = "Berjalan • {$jahitPct}%";
        } else {
            $f3State = 'pending';
            $f3Foot = 'Menunggu Giliran';
        }

        // Fase 4: Finishing & Press
        if ($isCancelled) {
            $f4State = 'pending';
            $f4Foot = 'Dihentikan';
        } elseif ($phase4Pct >= 100 || $isReady || $isShipped) {
            $f4State = 'done';
            $f4Date = $byBagian->get('Tukang Press')['last_date'] ?: $byBagian->get('Finishing')['last_date'];
            $f4Foot = $f4Date ? "Selesai • {$f4Date}" : 'Selesai QC';
        } elseif ($phase4Pct > 0 || $pesanan->tahap_produksi === 'finishing_qc') {
            $f4State = 'active';
            $f4Foot = "Berjalan • {$phase4Pct}%";
        } else {
            $f4State = 'pending';
            $f4Foot = "Est. {$tglDeadline}";
        }

        // Fase 5: Siap / Dikirim
        if ($isCancelled) {
            $f5State = 'pending';
            $f5Foot = 'Dibatalkan';
        } elseif ($isShipped) {
            $f5State = 'done';
            $f5Foot = 'Terkirim / Diserahkan';
        } elseif ($isReady) {
            $f5State = 'active';
            $f5Foot = 'Siap Serah Terima';
        } else {
            $f5State = 'pending';
            $f5Foot = "Target • {$tglDeadline}";
        }

        return [
            [
                'kode' => 'FASE 01',
                'judul' => 'Pesanan Baru',
                'deskripsi' => 'Penerbitan SPK, verifikasi spesifikasi bahan & rincian ukuran.',
                'state' => $f1State,
                'foot' => $f1Foot,
            ],
            [
                'kode' => 'FASE 02',
                'judul' => 'Cutting & Bordir',
                'deskripsi' => 'Pemotongan pola kain sesuai ukuran & bordir logo instansi.',
                'state' => $f2State,
                'foot' => $f2Foot,
            ],
            [
                'kode' => 'FASE 03',
                'judul' => 'Produksi Jahit',
                'deskripsi' => 'Perakitan jahit utama & obras pada seluruh unit pesanan.',
                'state' => $f3State,
                'foot' => $f3Foot,
            ],
            [
                'kode' => 'FASE 04',
                'judul' => 'Finishing & QC',
                'deskripsi' => 'Inspeksi jahitan, setrika uap (press), & pengemasan per ukuran.',
                'state' => $f4State,
                'foot' => $f4Foot,
            ],
            [
                'kode' => 'FASE 05',
                'judul' => 'Siap / Dikirim',
                'deskripsi' => 'Pengiriman ke alamat instansi atau pengambilan mandiri di workshop.',
                'state' => $f5State,
                'foot' => $f5Foot,
            ],
        ];
    }

    /**
     * Evaluasi verifikasi opsional WA / Email PIC (Opsi A).
     *
     * @return array{status: string, label: string, note: string}
     */
    private function evaluatePicVerification(Pesanan $pesanan, string $rawKontak): array
    {
        if ($rawKontak === '') {
            return [
                'status' => 'public',
                'label' => 'Akses Publik SPK',
                'note' => 'Isi WhatsApp atau Email PIC terdaftar untuk verifikasi detail serah terima.',
            ];
        }

        $emailTarget = mb_strtolower(trim((string) ($pesanan->pelanggan?->email ?? '')), 'UTF-8');
        $emailInput = mb_strtolower($rawKontak, 'UTF-8');
        $emailMatch = $emailTarget !== '' && $emailInput === $emailTarget;

        $phoneTarget = $this->normalizePhone((string) ($pesanan->pelanggan?->no_hp_wa ?? ''));
        $phoneInput = $this->normalizePhone($rawKontak);
        $phoneMatch = $phoneTarget !== '' && $phoneInput !== '' && $phoneInput === $phoneTarget;

        if ($emailMatch || $phoneMatch) {
            return [
                'status' => 'verified',
                'label' => 'Terverifikasi PIC',
                'note' => 'Kontak PIC cocok dengan data terdaftar pada SPK ini.',
            ];
        }

        return [
            'status' => 'mismatch',
            'label' => 'Verifikasi PIC Tidak Cocok',
            'note' => 'WhatsApp/Email yang dimasukkan tidak cocok dengan PIC terdaftar. Sistem hanya menampilkan status progres umum.',
        ];
    }

    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        return $digits;
    }

    /**
     * @return array{text: string, tone: string}
     */
    private function resolveScheduleNote(Pesanan $pesanan, int $avgPersen): array
    {
        if ($pesanan->status_pesanan === 'dibatalkan') {
            return ['text' => 'SPK dibatalkan oleh admin/klien', 'tone' => 'danger'];
        }

        if ($pesanan->status_pesanan === 'dikirim') {
            return ['text' => 'Pesanan telah dikirim / diserahkan', 'tone' => 'emerald'];
        }

        if ($pesanan->status_pesanan === 'selesai' || $avgPersen >= 100) {
            return ['text' => 'Produksi rampung & siap serah terima', 'tone' => 'emerald'];
        }

        $sisa = $pesanan->sisa_hari_deadline;
        if ($sisa < 0) {
            $lewat = abs($sisa);

            return ['text' => "Melewati target tenggat ({$lewat} hari)", 'tone' => 'amber'];
        }

        if ($sisa === 0) {
            return ['text' => 'Target serah terima hari ini', 'tone' => 'amber'];
        }

        return ['text' => "Dalam jadwal • Sisa {$sisa} hari", 'tone' => 'emerald'];
    }

    private function resolveStatusTone(string $status): string
    {
        return match ($status) {
            'selesai', 'dikirim' => 'emerald',
            'dalam_proses' => 'indigo',
            'dibatalkan' => 'crimson',
            default => 'amber',
        };
    }
}
