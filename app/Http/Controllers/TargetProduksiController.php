<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBatchTargetProduksiRequest;
use App\Http\Requests\StoreTargetProduksiRequest;
use App\Http\Requests\UpdateTargetProduksiRequest;
use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\Penggajian;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TargetProduksiController extends Controller
{
    public function index(Request $request): View
    {
        $rawTanggal = $request->query('tanggal');
        if ($rawTanggal === null) {
            $tanggal = now()->toDateString();
        } elseif ($rawTanggal === 'all' || trim((string) $rawTanggal) === '') {
            $tanggal = '';
        } else {
            $tanggal = trim((string) $rawTanggal);
        }

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tanggal' => $tanggal,
            'pesanan_id' => trim((string) $request->query('pesanan_id', '')),
            'bagian' => trim((string) $request->query('bagian', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        $query = TargetProduksi::query()
            ->with([
                'karyawan',
                'detailPesanan.pesanan.pelanggan',
                'detailPesanan.katalogProduk',
                'penggajianDetail.penggajian:id,kode_slip,status_pembayaran',
            ]);

        $this->applyFilters($query, $filters);

        $targets = $query
            ->orderByDesc('tanggal_produksi')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Hitung metrik KPI berdasarkan periode tanggal, SPK, & divisi terpilih (tidak dibatalkan)
        $statsBase = TargetProduksi::query()
            ->with(['detailPesanan', 'karyawan:id,bagian'])
            ->tanggal($filters['tanggal'])
            ->pesanan($filters['pesanan_id'])
            ->bagian($filters['bagian']);

        $allInScope = $statsBase->get();
        $activeInScope = $allInScope->where('status_target', '!=', 'dibatalkan');

        $totalTarget = (int) $activeInScope->sum('target_pcs');
        $totalNormal = (int) $activeInScope->sum('realisasi_target_pcs');
        $totalEkstra = (int) $activeInScope->sum('pcs_tambahan_lembur');
        $totalHasil = $totalNormal + $totalEkstra;
        $persenCapaian = $totalTarget > 0 ? round(($totalHasil / $totalTarget) * 100, 1) : 0;
        $totalBonus = (float) $activeInScope->sum(fn (TargetProduksi $tp) => $tp->estimasi_bonus_lembur);

        $bagianOrder = array_keys(Karyawan::BAGIAN_OPTIONS);
        $karyawans = Karyawan::aktif()
            ->orderBy('nama_lengkap')
            ->get()
            ->sortBy(fn (Karyawan $k) => [
                array_search($k->bagian, $bagianOrder, true) === false ? 99 : array_search($k->bagian, $bagianOrder, true),
                $k->nama_lengkap,
            ])
            ->values();

        $detailPesanans = DetailPesanan::query()
            ->with(['pesanan.pelanggan', 'targetProduksis.karyawan'])
            ->whereHas('pesanan', fn (Builder $q) => $q->where('status_pesanan', '!=', 'dibatalkan'))
            ->orderByDesc('id')
            ->get();

        // Khusus modal Catat Produksi Baru: hanya SPK aktif (bukan selesai, dikirim, atau dibatalkan) yang masih punya sisa kuota
        $activeDetailPesanans = $detailPesanans
            ->filter(function (DetailPesanan $dp): bool {
                if (! in_array($dp->pesanan?->status_pesanan, ['pending', 'dalam_proses'], true)) {
                    return false;
                }

                return collect($dp->sisaKuotaPerBagian())->contains(fn ($sisa) => (int) $sisa > 0);
            })
            ->values();

        // Metadata karyawan aktif untuk checklist multi-karyawan di modal Create
        $karyawansMeta = $karyawans
            ->map(fn (Karyawan $k): array => [
                'id' => (int) $k->id,
                'nomor_identitas' => $k->nomor_identitas,
                'nama_lengkap' => $k->nama_lengkap,
                'bagian' => $k->bagian,
                'inisial' => $k->inisial,
            ])
            ->values()
            ->all();

        // Daftar kunci duplikasi (karyawan_id|detail_pesanan_id|YYYY-MM-DD) untuk cek duplikasi real-time di modal Create
        $existingRecordKeys = TargetProduksi::query()
            ->select('karyawan_id', 'detail_pesanan_id', 'tanggal_produksi')
            ->get()
            ->map(function (TargetProduksi $tp): string {
                $dt = $tp->tanggal_produksi instanceof Carbon
                    ? $tp->tanggal_produksi->toDateString()
                    : Carbon::parse($tp->tanggal_produksi)->toDateString();

                return $tp->karyawan_id . '|' . $tp->detail_pesanan_id . '|' . $dt;
            })
            ->unique()
            ->values()
            ->all();

        $pesanans = Pesanan::query()
            ->with('pelanggan:id,nama_instansi')
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->orderByDesc('id')
            ->get();

        // Daftar seluruh tanggal yang memiliki catatan produksi untuk indikator titik kalender
        $activeProductionDates = TargetProduksi::query()
            ->aktif()
            ->pesanan($filters['pesanan_id'])
            ->bagian($filters['bagian'])
            ->select('tanggal_produksi')
            ->distinct()
            ->orderByDesc('tanggal_produksi')
            ->pluck('tanggal_produksi')
            ->map(fn ($dt) => $dt instanceof Carbon ? $dt->toDateString() : Carbon::parse($dt)->toDateString())
            ->unique()
            ->values()
            ->all();

        // Ringkasan riwayat pengerjaan lengkap ketika memfilter 1 SPK / Pesanan tertentu
        $selectedPesananHistory = null;
        if ($filters['pesanan_id'] !== '') {
            $selectedOrder = Pesanan::with(['pelanggan', 'detailPesanans'])->find($filters['pesanan_id']);
            if ($selectedOrder) {
                $historyRecords = TargetProduksi::query()
                    ->with(['karyawan', 'detailPesanan'])
                    ->aktif()
                    ->pesanan((string) $selectedOrder->id)
                    ->orderBy('tanggal_produksi')
                    ->orderBy('id')
                    ->get();

                $totalOrderQty = (int) $selectedOrder->total_qty;
                $divisiProgress = [];
                foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagianName) {
                    $donePcs = (int) $historyRecords
                        ->filter(fn (TargetProduksi $tp) => $tp->karyawan?->bagian === $bagianName)
                        ->sum(fn (TargetProduksi $tp) => $tp->total_hasil_pcs);
                    $divisiProgress[$bagianName] = [
                        'done' => $donePcs,
                        'quota' => $totalOrderQty,
                        'percent' => $totalOrderQty > 0 ? min(100, (int) round(($donePcs / $totalOrderQty) * 100)) : 0,
                    ];
                }

                $karyawanList = $historyRecords
                    ->groupBy('karyawan_id')
                    ->map(function ($group) {
                        $first = $group->first();
                        return [
                            'nama' => $first->karyawan?->nama_lengkap ?? '-',
                            'bagian' => $first->karyawan?->bagian ?? '-',
                            'total_pcs' => (int) $group->sum(fn (TargetProduksi $tp) => $tp->total_hasil_pcs),
                            'hari_kerja' => $group->pluck('tanggal_produksi')->map(fn ($d) => $d?->toDateString())->unique()->count(),
                        ];
                    })
                    ->values()
                    ->all();

                $distinctDates = $historyRecords
                    ->pluck('tanggal_produksi')
                    ->filter()
                    ->map(fn ($d) => $d instanceof Carbon ? $d : Carbon::parse($d))
                    ->sortBy(fn (Carbon $d) => $d->timestamp)
                    ->values();

                $avgDivisiPct = count($divisiProgress) > 0
                    ? round(collect($divisiProgress)->avg('percent'), 1)
                    : 0.0;

                $finishedPcs = min(
                    (int) ($divisiProgress['Finishing']['done'] ?? 0),
                    (int) ($divisiProgress['Tukang Press']['done'] ?? 0)
                );

                $itemBreakdown = [];
                foreach ($selectedOrder->detailPesanans as $dpItem) {
                    $dpRecords = $historyRecords->where('detail_pesanan_id', $dpItem->id);
                    $dpDivisi = [];
                    foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagianName) {
                        $dpDivisi[$bagianName] = (int) $dpRecords
                            ->filter(fn (TargetProduksi $tp) => $tp->karyawan?->bagian === $bagianName)
                            ->sum(fn (TargetProduksi $tp) => $tp->total_hasil_pcs);
                    }
                    $itemBreakdown[] = [
                        'nama_item' => $dpItem->nama_item,
                        'kuota' => (int) $dpItem->jumlah_pesanan,
                        'divisi' => $dpDivisi,
                    ];
                }

                $selectedPesananHistory = [
                    'pesanan' => $selectedOrder,
                    'total_catatan' => $historyRecords->count(),
                    'total_hari' => $distinctDates->map(fn (Carbon $d) => $d->toDateString())->unique()->count(),
                    'first_date' => $distinctDates->first(),
                    'last_date' => $distinctDates->last(),
                    'divisi_progress' => $divisiProgress,
                    'item_breakdown' => $itemBreakdown,
                    'karyawan_list' => $karyawanList,
                    'overall_progress_pct' => $avgDivisiPct,
                    'finished_pcs' => min($totalOrderQty, $finishedPcs),
                ];
            }
        }

        $activeKaryawanCount = $activeInScope->pluck('karyawan_id')->unique()->count();
        $kpiMode = 'daily';
        if ($selectedPesananHistory !== null && $filters['bagian'] === '' && $filters['tanggal'] === '') {
            $kpiMode = 'spk_overview';
        } elseif ($selectedPesananHistory !== null && $filters['bagian'] !== '') {
            $kpiMode = 'spk_division';
        }

        // Daftar periode penggajian berstatus Sudah Dibayar (untuk peringatan lembut di form Catat Produksi)
        $paidPayrollPeriods = Penggajian::query()
            ->select('periode_mulai', 'periode_selesai')
            ->where('status_pembayaran', 'dibayar')
            ->whereNotNull('periode_mulai')
            ->whereNotNull('periode_selesai')
            ->distinct()
            ->orderByDesc('periode_selesai')
            ->get()
            ->map(function ($row): array {
                $s = $row->periode_mulai instanceof Carbon ? $row->periode_mulai : Carbon::parse($row->periode_mulai);
                $e = $row->periode_selesai instanceof Carbon ? $row->periode_selesai : Carbon::parse($row->periode_selesai);

                return [
                    'start' => $s->toDateString(),
                    'end' => $e->toDateString(),
                    'label' => $s->isSameDay($e)
                        ? $s->translatedFormat('d M Y')
                        : $s->translatedFormat('d M') . ' – ' . $e->translatedFormat('d M Y'),
                ];
            })
            ->values()
            ->all();

        return view('target-produksi.index', [
            'targets' => $targets,
            'karyawans' => $karyawans,
            'karyawansMeta' => $karyawansMeta,
            'bagianOptions' => Karyawan::BAGIAN_OPTIONS,
            'detailPesanans' => $detailPesanans,
            'activeDetailPesanans' => $activeDetailPesanans,
            'existingRecordKeys' => $existingRecordKeys,
            'pesanans' => $pesanans,
            'statusOptions' => TargetProduksi::STATUS_OPTIONS,
            'filters' => $filters,
            'activeProductionDates' => $activeProductionDates,
            'paidPayrollPeriods' => $paidPayrollPeriods,
            'selectedPesananHistory' => $selectedPesananHistory,
            'kpiMode' => $kpiMode,
            'stats' => [
                'total_target' => $totalTarget,
                'total_hasil' => $totalHasil,
                'total_ekstra' => $totalEkstra,
                'persen_capaian' => $persenCapaian,
                'total_bonus' => $totalBonus,
                'total_catatan' => $allInScope->count(),
                'karyawan_aktif_count' => $activeKaryawanCount,
            ],
        ]);
    }

    public function storeBatch(StoreBatchTargetProduksiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $detailId = (int) $validated['detail_pesanan_id'];
        $tanggal = $validated['tanggal_produksi'];
        $entries = $validated['entries'];
        $adminId = Auth::id();

        $createdCount = 0;
        $totalPcs = 0;

        DB::transaction(function () use ($entries, $detailId, $tanggal, $adminId, &$createdCount, &$totalPcs): void {
            foreach ($entries as $entry) {
                $normal = (int) ($entry['realisasi_target_pcs'] ?? 0);
                $lembur = (int) ($entry['pcs_tambahan_lembur'] ?? 0);

                TargetProduksi::create([
                    'karyawan_id' => (int) $entry['karyawan_id'],
                    'detail_pesanan_id' => $detailId,
                    'tanggal_produksi' => $tanggal,
                    'target_pcs' => (int) $entry['target_pcs'],
                    'realisasi_target_pcs' => $normal,
                    'pcs_tambahan_lembur' => $lembur,
                    'catatan' => isset($entry['catatan']) && trim((string) $entry['catatan']) !== '' ? trim((string) $entry['catatan']) : null,
                    'created_by' => $adminId,
                ]);

                $createdCount++;
                $totalPcs += ($normal + $lembur);
            }
        });

        $detail = DetailPesanan::with('pesanan')->find($detailId);
        $spkLabel = $detail?->pesanan?->kode_pesanan ?? 'SPK';
        $pcsInfo = $totalPcs > 0 ? " (Total hasil {$totalPcs} Pcs)" : ' (Target harian ditetapkan)';

        return redirect()
            ->route('target-produksi.index', ['tanggal' => $tanggal])
            ->with('success', "Berhasil mencatat produksi untuk {$createdCount} karyawan pada {$spkLabel}{$pcsInfo}.");
    }

    public function store(StoreTargetProduksiRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $target = TargetProduksi::create([
            'karyawan_id' => $validated['karyawan_id'],
            'detail_pesanan_id' => $validated['detail_pesanan_id'],
            'tanggal_produksi' => $validated['tanggal_produksi'],
            'target_pcs' => (int) $validated['target_pcs'],
            'realisasi_target_pcs' => (int) ($validated['realisasi_target_pcs'] ?? 0),
            'pcs_tambahan_lembur' => (int) ($validated['pcs_tambahan_lembur'] ?? 0),
            'catatan' => $validated['catatan'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $target->load('karyawan');
        $nama = $target->karyawan?->nama_lengkap ?? 'Karyawan';

        return redirect()
            ->route('target-produksi.index', ['tanggal' => $target->tanggal_produksi->toDateString()])
            ->with('success', "Catatan produksi {$target->kode_produksi} untuk {$nama} (Target {$target->target_pcs} Pcs) berhasil disimpan.");
    }

    public function update(UpdateTargetProduksiRequest $request, TargetProduksi $targetProduksi): RedirectResponse
    {
        $validated = $request->validated();

        $statusInput = $validated['status_target'] ?? 'auto';
        $statusTarget = $statusInput === 'dibatalkan' ? 'dibatalkan' : 'berjalan';

        $targetProduksi->update([
            'karyawan_id' => $validated['karyawan_id'],
            'detail_pesanan_id' => $validated['detail_pesanan_id'],
            'tanggal_produksi' => $validated['tanggal_produksi'],
            'target_pcs' => (int) $validated['target_pcs'],
            'realisasi_target_pcs' => (int) ($validated['realisasi_target_pcs'] ?? 0),
            'pcs_tambahan_lembur' => (int) ($validated['pcs_tambahan_lembur'] ?? 0),
            'status_target' => $statusTarget,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()
            ->route('target-produksi.index', ['tanggal' => $targetProduksi->tanggal_produksi->toDateString()])
            ->with('success', "Catatan produksi {$targetProduksi->kode_produksi} berhasil diperbarui.");
    }

    public function destroy(TargetProduksi $targetProduksi): RedirectResponse
    {
        $kode = $targetProduksi->kode_produksi;
        $tanggal = $targetProduksi->tanggal_produksi?->toDateString();

        $detailSlip = $targetProduksi->penggajianDetail()->with('penggajian:id,kode_slip')->first();
        if ($detailSlip) {
            $kodeSlip = $detailSlip->penggajian?->kode_slip ?? 'slip gaji';
            return redirect()
                ->route('target-produksi.index', $tanggal ? ['tanggal' => $tanggal] : [])
                ->with('error', "Catatan produksi {$kode} tidak dapat dihapus karena sudah tercatat pada {$kodeSlip}.");
        }

        $targetProduksi->delete();

        return redirect()
            ->route('target-produksi.index', $tanggal ? ['tanggal' => $tanggal] : [])
            ->with('success', "Catatan produksi {$kode} berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:cancel,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:target_produksis,id'],
        ], [
            'ids.required' => 'Pilih minimal satu catatan produksi terlebih dahulu.',
        ]);

        $ids = $validated['ids'];

        $paidCount = TargetProduksi::query()
            ->whereIn('id', $ids)
            ->whereHas('penggajianDetail')
            ->count();

        if ($paidCount > 0) {
            $verb = $validated['action'] === 'delete' ? 'dihapus' : 'dibatalkan';
            return redirect()
                ->route('target-produksi.index')
                ->with('error', "{$paidCount} catatan produksi terpilih sudah masuk slip gaji sehingga tidak dapat {$verb}.");
        }

        $count = count($ids);

        $affectedPesananIds = TargetProduksi::query()
            ->whereIn('id', $ids)
            ->with('detailPesanan:id,pesanan_id')
            ->get()
            ->pluck('detailPesanan.pesanan_id')
            ->filter()
            ->unique()
            ->all();

        if ($validated['action'] === 'cancel') {
            TargetProduksi::whereIn('id', $ids)->update(['status_target' => 'dibatalkan']);
            $message = "{$count} catatan produksi terpilih berhasil dibatalkan.";
        } else {
            TargetProduksi::whereIn('id', $ids)->delete();
            $message = "{$count} catatan produksi terpilih berhasil dihapus.";
        }

        if (! empty($affectedPesananIds)) {
            Pesanan::whereIn('id', $affectedPesananIds)->get()->each->syncProductionProgress();
        }

        return redirect()
            ->route('target-produksi.index')
            ->with('success', $message);
    }

    public function export(Request $request): StreamedResponse
    {
        $rawTanggal = $request->query('tanggal');
        $tanggal = ($rawTanggal === null || $rawTanggal === 'all' || trim((string) $rawTanggal) === '')
            ? ''
            : trim((string) $rawTanggal);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tanggal' => $tanggal,
            'pesanan_id' => trim((string) $request->query('pesanan_id', '')),
            'bagian' => trim((string) $request->query('bagian', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        $query = TargetProduksi::query()
            ->with(['karyawan', 'detailPesanan.pesanan.pelanggan']);

        $this->applyFilters($query, $filters);

        $rows = $query->orderByDesc('tanggal_produksi')->orderBy('id')->get();
        $filename = 'laporan-target-hasil-produksi-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Produksi',
                'Tanggal Produksi',
                'ID Karyawan',
                'Nama Karyawan',
                'Bagian',
                'Kode SPK',
                'Instansi',
                'Model Pakaian',
                'Target (Pcs)',
                'Hasil Normal (Pcs)',
                'Hasil Ekstra (Pcs)',
                'Total Hasil (Pcs)',
                'Status Capaian',
                'Estimasi Gaji Pokok (Rp)',
                'Estimasi Bonus Lembur (Rp)',
                'Catatan',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->kode_produksi,
                    $row->tanggal_produksi?->format('Y-m-d') ?? '-',
                    $row->karyawan?->nomor_identitas ?? '-',
                    $row->karyawan?->nama_lengkap ?? '-',
                    $row->karyawan?->bagian ?? '-',
                    $row->detailPesanan?->pesanan?->kode_pesanan ?? '-',
                    $row->detailPesanan?->pesanan?->pelanggan?->nama_instansi ?? '-',
                    $row->detailPesanan?->nama_item ?? '-',
                    $row->target_pcs,
                    $row->realisasi_target_pcs,
                    $row->pcs_tambahan_lembur,
                    $row->total_hasil_pcs,
                    $row->status_label,
                    (int) round($row->estimasi_gaji_pokok),
                    (int) round($row->estimasi_bonus_lembur),
                    $row->catatan ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['q'] !== '') {
            $query->search($filters['q']);
        }

        if ($filters['tanggal'] !== '') {
            $query->tanggal($filters['tanggal']);
        }

        if ($filters['pesanan_id'] !== '') {
            $query->pesanan($filters['pesanan_id']);
        }

        if (($filters['bagian'] ?? '') !== '') {
            $query->bagian($filters['bagian']);
        }

        if ($filters['status'] !== '') {
            $query->status($filters['status']);
        }
    }
}
