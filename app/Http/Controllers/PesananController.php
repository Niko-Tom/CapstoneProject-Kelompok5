<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePesananRequest;
use App\Http\Requests\UpdatePesananRequest;
use App\Models\DetailPesanan;
use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PesananController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'periode' => trim((string) $request->query('periode', '')),
            'kategori' => trim((string) $request->query('kategori', '')),
        ];

        $query = Pesanan::query()
            ->with([
                'pelanggan',
                'detailPesanans' => fn ($dq) => $dq
                    ->with([
                        'katalogProduk',
                        'targetProduksis' => fn ($tq) => $tq
                            ->where('status_target', '!=', 'dibatalkan')
                            ->with('karyawan:id,bagian'),
                    ])
                    ->withCount(['targetProduksis as produksi_aktif_count' => fn ($tq) => $tq->where('status_target', '!=', 'dibatalkan')]),
                'creator',
            ]);

        $this->applyFilters($query, $filters);

        $pesanans = $query
            ->orderByRaw("FIELD(status_pesanan, 'dalam_proses', 'pending', 'selesai', 'dikirim', 'dibatalkan')")
            ->orderBy('deadline_produksi')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => Pesanan::count(),
            'aktif' => Pesanan::aktif()->count(),
            'sedang_dijahit' => Pesanan::where('status_pesanan', 'dalam_proses')->count(),
            'menunggu_ukur' => Pesanan::aktif()->where('tahap_produksi', 'menunggu_ukur')->count(),
            'deadline_minggu_ini' => Pesanan::deadlineMingguIni()->count(),
            'count_pending' => Pesanan::where('status_pesanan', 'pending')->count(),
            'count_dalam_proses' => Pesanan::where('status_pesanan', 'dalam_proses')->count(),
            'count_selesai' => Pesanan::where('status_pesanan', 'selesai')->count(),
            'count_dikirim' => Pesanan::where('status_pesanan', 'dikirim')->count(),
            'count_dibatalkan' => Pesanan::where('status_pesanan', 'dibatalkan')->count(),
            'antrian_potong' => Pesanan::aktif()->where('tahap_produksi', 'potong_kain')->count(),
        ];

        $pelanggans = Pelanggan::query()
            ->aktif()
            ->orderBy('nama_instansi')
            ->get(['id', 'kode_instansi', 'nama_instansi', 'nama_kontak_person', 'no_hp_wa', 'alamat']);

        $katalogProduks = KatalogProduk::query()
            ->produk()
            ->aktif()
            ->urut()
            ->get(['id', 'kode_produk', 'nama_produk', 'kategori', 'rekomendasi_bahan', 'harga_mulai_dari', 'min_order_pcs']);

        return view('pesanan.index', [
            'pesanans' => $pesanans,
            'stats' => $stats,
            'filters' => $filters,
            'pelanggans' => $pelanggans,
            'katalogProduks' => $katalogProduks,
            'nextKode' => Pesanan::generateNextCode(),
            'statusOptions' => Pesanan::STATUS_OPTIONS,
            'tahapOptions' => Pesanan::TAHAP_PRODUKSI_OPTIONS,
            'metodePenyerahanOptions' => Pesanan::METODE_PENYERAHAN_OPTIONS,
            'metodeUkurOptions' => DetailPesanan::METODE_UKUR_OPTIONS,
            'kategoriJahitOptions' => DetailPesanan::KATEGORI_JAHIT_OPTIONS,
            'kategoriProdukOptions' => KategoriProduk::query()
                ->jenis('produk')
                ->urut()
                ->pluck('nama_kategori', 'nama_kategori')
                ->all(),
        ]);
    }

    public function store(StorePesananRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $pesanan = DB::transaction(function () use ($validated) {
            $pelanggan = Pelanggan::find($validated['pelanggan_id']);
            $alamatPengiriman = trim((string) ($validated['alamat_pengiriman'] ?? ''));
            if ($alamatPengiriman === '' && $validated['metode_penyerahan'] === 'kirim_instansi') {
                $alamatPengiriman = (string) ($pelanggan?->alamat ?? '');
            }

            $statusPesanan = $validated['status_pesanan'] ?? 'dalam_proses';

            $pesanan = Pesanan::create([
                'kode_pesanan' => Pesanan::generateNextCode(),
                'pelanggan_id' => $validated['pelanggan_id'],
                'tanggal_pesanan' => $validated['tanggal_pesanan'],
                'deadline_produksi' => $validated['deadline_produksi'],
                'metode_penyerahan' => $validated['metode_penyerahan'],
                'alamat_pengiriman' => $alamatPengiriman !== '' ? $alamatPengiriman : null,
                'status_pesanan' => $statusPesanan,
                'tahap_produksi' => 'menunggu_ukur',
                'progres_persen' => $statusPesanan === 'dalam_proses' ? 10 : 0,
                'catatan' => $validated['catatan'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($validated['items'] as $itemData) {
                $pesanan->detailPesanans()->create($this->normalizeItemPayload($itemData));
            }

            return $pesanan;
        });

        return redirect()
            ->route('pesanan.index')
            ->with('success', "Pesanan {$pesanan->kode_pesanan} berhasil disimpan dengan " . count($validated['items']) . ' item.');
    }

    public function update(UpdatePesananRequest $request, Pesanan $pesanan): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $pesanan) {
            $status = $validated['status_pesanan'];
            $tahap = $validated['tahap_produksi'];
            $progres = (int) $validated['progres_persen'];

            if ($status === 'dikirim') {
                $tahap = 'terkirim';
                $progres = 100;
            } elseif ($status === 'selesai') {
                if (! in_array($tahap, ['siap_kirim', 'terkirim'], true)) {
                    $tahap = 'siap_kirim';
                }
                $progres = 100;
            }

            $pesanan->update([
                'pelanggan_id' => $validated['pelanggan_id'],
                'tanggal_pesanan' => $validated['tanggal_pesanan'],
                'deadline_produksi' => $validated['deadline_produksi'],
                'metode_penyerahan' => $validated['metode_penyerahan'],
                'alamat_pengiriman' => $validated['alamat_pengiriman'] ?? null,
                'status_pesanan' => $status,
                'tahap_produksi' => $tahap,
                'progres_persen' => $progres,
                'catatan' => $validated['catatan'] ?? null,
                'catatan_revisi' => $validated['catatan_revisi'] ?? null,
            ]);

            $submittedIds = collect($validated['items'])
                ->pluck('id')
                ->filter(fn ($id) => ! empty($id))
                ->map(fn ($id) => (int) $id)
                ->all();

            // Hapus item yang dihapus user pada repeater modal edit
            $pesanan->detailPesanans()
                ->when(count($submittedIds) > 0, fn ($q) => $q->whereNotIn('id', $submittedIds))
                ->delete();

            foreach ($validated['items'] as $itemData) {
                $payload = $this->normalizeItemPayload($itemData);
                $itemId = ! empty($itemData['id']) ? (int) $itemData['id'] : null;

                if ($itemId) {
                    $existing = $pesanan->detailPesanans()->where('id', $itemId)->first();
                    if ($existing) {
                        $existing->update($payload);
                        continue;
                    }
                }

                $pesanan->detailPesanans()->create($payload);
            }
        });

        return redirect()
            ->route('pesanan.index')
            ->with('success', "Perubahan pada pesanan {$pesanan->kode_pesanan} berhasil disimpan.");
    }

    public function destroy(Pesanan $pesanan): RedirectResponse
    {
        $kode = $pesanan->kode_pesanan;
        $hasProduction = $pesanan->detailPesanans()->whereHas('targetProduksis')->exists();
        if ($hasProduction) {
            return redirect()
                ->route('pesanan.index')
                ->with('error', "Pesanan {$kode} tidak dapat dihapus karena sudah memiliki catatan target/hasil produksi. Ubah status pesanan menjadi Dibatalkan jika perlu.");
        }

        $pesanan->delete();

        return redirect()
            ->route('pesanan.index')
            ->with('success', "Pesanan {$kode} beserta seluruh rincian itemnya berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['proses', 'selesai', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pesanans,id'],
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        if ($validated['action'] === 'proses') {
            Pesanan::whereIn('id', $ids)->update([
                'status_pesanan' => 'dalam_proses',
            ]);

            return redirect()
                ->route('pesanan.index')
                ->with('success', "{$count} pesanan berhasil ditandai Dalam Proses.");
        }

        if ($validated['action'] === 'selesai') {
            Pesanan::whereIn('id', $ids)->update([
                'status_pesanan' => 'selesai',
                'tahap_produksi' => 'siap_kirim',
                'progres_persen' => 100,
            ]);

            return redirect()
                ->route('pesanan.index')
                ->with('success', "{$count} pesanan berhasil ditandai Selesai.");
        }

        $protectedIds = Pesanan::whereIn('id', $ids)
            ->whereHas('detailPesanans.targetProduksis')
            ->pluck('id')
            ->all();

        $deletableIds = array_values(array_diff($ids, $protectedIds));

        if (count($deletableIds) === 0) {
            return redirect()
                ->route('pesanan.index')
                ->with('error', 'Pesanan terpilih tidak dapat dihapus karena seluruhnya sudah memiliki catatan target/hasil produksi.');
        }

        Pesanan::whereIn('id', $deletableIds)->delete();
        $deletedCount = count($deletableIds);
        $protectedCount = count($protectedIds);

        $message = $protectedCount > 0
            ? "{$deletedCount} pesanan berhasil dihapus, sedangkan {$protectedCount} pesanan dilewati karena sudah memiliki catatan produksi."
            : "{$deletedCount} pesanan terpilih berhasil dihapus.";

        return redirect()
            ->route('pesanan.index')
            ->with('success', $message);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'periode' => trim((string) $request->query('periode', '')),
            'kategori' => trim((string) $request->query('kategori', '')),
        ];

        $query = Pesanan::query()
            ->with(['pelanggan', 'detailPesanans']);

        $this->applyFilters($query, $filters);

        $rows = $query->orderByDesc('tanggal_pesanan')->get();

        $filename = 'data-pesanan-b2b-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Pesanan',
                'Tanggal Masuk',
                'Deadline Produksi',
                'Instansi Pelanggan',
                'PIC',
                'No. HP/WA',
                'Jumlah Model Item',
                'Total Kuantitas (Pcs)',
                'Rincian Item',
                'Metode Penyerahan',
                'Status Pesanan',
                'Tahap Produksi',
                'Progres (%)',
            ]);

            foreach ($rows as $pesanan) {
                $rincian = $pesanan->detailPesanans
                    ->map(fn ($d) => "{$d->nama_item} ({$d->jumlah_pesanan} pcs)")
                    ->implode('; ');

                fputcsv($handle, [
                    $pesanan->kode_pesanan,
                    $pesanan->tanggal_pesanan?->format('Y-m-d') ?? '-',
                    $pesanan->deadline_produksi?->format('Y-m-d') ?? '-',
                    $pesanan->pelanggan->nama_instansi ?? '-',
                    $pesanan->pelanggan->nama_kontak_person ?? '-',
                    $pesanan->pelanggan->no_hp_wa ?? '-',
                    $pesanan->total_item,
                    $pesanan->total_qty,
                    $rincian,
                    $pesanan->metode_penyerahan_label,
                    $pesanan->status_label,
                    $pesanan->tahap_label,
                    $pesanan->progres_persen,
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

        if ($filters['status'] !== '') {
            $query->status($filters['status']);
        }

        if ($filters['periode'] === 'minggu_ini') {
            $query->deadlineMingguIni();
        } elseif ($filters['periode'] === 'bulan_ini') {
            $query->whereMonth('deadline_produksi', now()->month)
                ->whereYear('deadline_produksi', now()->year);
        } elseif ($filters['periode'] === 'terlambat') {
            $query->aktif()
                ->whereDate('deadline_produksi', '<', now()->toDateString());
        }

        if ($filters['kategori'] !== '') {
            $kategori = $filters['kategori'];
            $query->whereHas('detailPesanans.katalogProduk', function (Builder $kpQuery) use ($kategori) {
                $kpQuery->where('kategori', $kategori);
            });
        }
    }

    private function normalizeItemPayload(array $item): array
    {
        $metode = $item['metode_ukur'] ?? 'size_matrix';
        $qtyS = (int) ($item['qty_s'] ?? 0);
        $qtyM = (int) ($item['qty_m'] ?? 0);
        $qtyL = (int) ($item['qty_l'] ?? 0);
        $qtyXl = (int) ($item['qty_xl'] ?? 0);
        $qtyXxl = (int) ($item['qty_xxl'] ?? 0);
        $qtyCustom = (int) ($item['qty_custom'] ?? 0);

        $jumlahPesanan = $metode === 'size_matrix'
            ? ($qtyS + $qtyM + $qtyL + $qtyXl + $qtyXxl + $qtyCustom)
            : (int) ($item['jumlah_pesanan'] ?? 0);

        return [
            'katalog_produk_id' => (int) $item['katalog_produk_id'],
            'nama_item' => trim((string) $item['nama_item']),
            'bahan_kain' => ! empty($item['bahan_kain']) ? trim((string) $item['bahan_kain']) : null,
            'kategori_jahit' => ! empty($item['kategori_jahit']) ? trim((string) $item['kategori_jahit']) : null,
            'metode_ukur' => $metode,
            'qty_s' => $metode === 'size_matrix' ? $qtyS : 0,
            'qty_m' => $metode === 'size_matrix' ? $qtyM : 0,
            'qty_l' => $metode === 'size_matrix' ? $qtyL : 0,
            'qty_xl' => $metode === 'size_matrix' ? $qtyXl : 0,
            'qty_xxl' => $metode === 'size_matrix' ? $qtyXxl : 0,
            'qty_custom' => $metode === 'size_matrix' ? $qtyCustom : 0,
            'jumlah_pesanan' => $jumlahPesanan,
            'tarif_borongan_pokok' => (float) ($item['tarif_borongan_pokok'] ?? 0),
            'tarif_bonus_lembur' => (float) ($item['tarif_bonus_lembur'] ?? 0),
            'catatan_item' => ! empty($item['catatan_item']) ? trim((string) $item['catatan_item']) : null,
        ];
    }
}