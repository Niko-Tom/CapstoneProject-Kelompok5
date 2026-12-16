<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTargetProduksiRequest;
use App\Http\Requests\UpdateTargetProduksiRequest;
use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            ]);

        $this->applyFilters($query, $filters);

        $targets = $query
            ->orderByDesc('tanggal_produksi')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Hitung metrik KPI berdasarkan periode tanggal, SPK, & divisi terpilih (tidak dibatalkan)
        $statsBase = TargetProduksi::query()
            ->with('detailPesanan')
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

        $karyawans = Karyawan::aktif()
            ->orderBy('bagian')
            ->orderBy('nama_lengkap')
            ->get();

        $detailPesanans = DetailPesanan::query()
            ->with(['pesanan.pelanggan', 'targetProduksis.karyawan'])
            ->whereHas('pesanan', fn (Builder $q) => $q->where('status_pesanan', '!=', 'dibatalkan'))
            ->orderByDesc('id')
            ->get();

        $pesanans = Pesanan::query()
            ->with('pelanggan:id,nama_instansi')
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->orderByDesc('id')
            ->get();

        return view('target-produksi.index', [
            'targets' => $targets,
            'karyawans' => $karyawans,
            'bagianOptions' => Karyawan::BAGIAN_OPTIONS,
            'detailPesanans' => $detailPesanans,
            'pesanans' => $pesanans,
            'statusOptions' => TargetProduksi::STATUS_OPTIONS,
            'filters' => $filters,
            'stats' => [
                'total_target' => $totalTarget,
                'total_hasil' => $totalHasil,
                'total_ekstra' => $totalEkstra,
                'persen_capaian' => $persenCapaian,
                'total_bonus' => $totalBonus,
                'total_catatan' => $allInScope->count(),
            ],
        ]);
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
        $count = count($ids);

        if ($validated['action'] === 'cancel') {
            TargetProduksi::whereIn('id', $ids)->update(['status_target' => 'dibatalkan']);
            $message = "{$count} catatan produksi terpilih berhasil dibatalkan.";
        } else {
            TargetProduksi::whereIn('id', $ids)->delete();
            $message = "{$count} catatan produksi terpilih berhasil dihapus.";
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
