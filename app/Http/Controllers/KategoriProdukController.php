<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKategoriProdukRequest;
use App\Http\Requests\UpdateKategoriProdukRequest;
use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriProdukController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $jenisItem = (string) $request->query('jenis_item', '');
        $status = (string) $request->query('status', '');

        $query = KategoriProduk::query()
            ->withCount('katalogProduks')
            ->search($search)
            ->jenis($jenisItem)
            ->urut();

        if (in_array($status, ['aktif', 'non-aktif'], true)) {
            $query->where('status_aktif', $status);
        }

        $kategoris = $query->paginate(10)->withQueryString();

        $stats = [
            'total' => KategoriProduk::count(),
            'produk' => KategoriProduk::jenis('produk')->count(),
            'material_kain' => KategoriProduk::jenis('material_kain')->count(),
            'aktif' => KategoriProduk::aktif()->count(),
            'total_item_terkait' => KatalogProduk::whereNotNull('kategori_produk_id')->count(),
        ];

        return view('kategori-produk.index', [
            'kategoris' => $kategoris,
            'stats' => $stats,
            'nextKode' => KategoriProduk::generateNextCode(),
            'jenisOptions' => KatalogProduk::JENIS_OPTIONS,
            'filters' => [
                'q' => $search,
                'jenis_item' => $jenisItem,
                'status' => $status,
            ],
        ]);
    }

    public function store(StoreKategoriProdukRequest $request): RedirectResponse
    {
        $kategori = KategoriProduk::create($request->validated());

        return redirect()
            ->route('kategori-produk.index')
            ->with('success', "Kategori {$kategori->nama_kategori} ({$kategori->kode_kategori}) berhasil ditambahkan.");
    }

    public function update(UpdateKategoriProdukRequest $request, KategoriProduk $kategori_produk): RedirectResponse
    {
        $kategori_produk->update($request->validated());

        return redirect()
            ->route('kategori-produk.index')
            ->with('success', "Kategori {$kategori_produk->nama_kategori} ({$kategori_produk->kode_kategori}) berhasil diperbarui.");
    }

    public function destroy(KategoriProduk $kategori_produk): RedirectResponse
    {
        $nama = $kategori_produk->nama_kategori;
        $kode = $kategori_produk->kode_kategori;

        $usedCount = $kategori_produk->katalogProduks()->count();
        if ($usedCount > 0) {
            return redirect()
                ->route('kategori-produk.index')
                ->with('error', "Kategori {$nama} ({$kode}) tidak dapat dihapus karena masih digunakan oleh {$usedCount} item di Daftar Produk. Pindahkan item atau nonaktifkan kategori terlebih dahulu.");
        }

        $kategori_produk->delete();

        return redirect()
            ->route('kategori-produk.index')
            ->with('success', "Kategori {$nama} ({$kode}) berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:kategori_produks,id'],
        ], [
            'ids.required' => 'Pilih minimal satu kategori terlebih dahulu.',
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        if ($validated['action'] === 'activate') {
            KategoriProduk::whereIn('id', $ids)->update(['status_aktif' => 'aktif']);
            $message = "{$count} kategori terpilih berhasil diaktifkan.";
        } elseif ($validated['action'] === 'deactivate') {
            KategoriProduk::whereIn('id', $ids)->update(['status_aktif' => 'non-aktif']);
            $message = "{$count} kategori terpilih berhasil dinonaktifkan.";
        } else {
            $protectedIds = KategoriProduk::whereIn('id', $ids)
                ->whereHas('katalogProduks')
                ->pluck('id')
                ->all();

            $deletableIds = array_values(array_diff($ids, $protectedIds));

            if (count($deletableIds) === 0) {
                return redirect()
                    ->route('kategori-produk.index')
                    ->with('error', 'Kategori terpilih tidak dapat dihapus karena seluruhnya masih digunakan oleh item pada Daftar Produk.');
            }

            KategoriProduk::whereIn('id', $deletableIds)->delete();
            $deletedCount = count($deletableIds);
            $protectedCount = count($protectedIds);

            $message = $protectedCount > 0
                ? "{$deletedCount} kategori berhasil dihapus, sedangkan {$protectedCount} kategori dilewati karena masih digunakan oleh item produk."
                : "{$deletedCount} kategori terpilih berhasil dihapus.";
        }

        return redirect()
            ->route('kategori-produk.index')
            ->with('success', $message);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $nama = trim((string) $request->query('nama', ''));
        $ignoreId = $request->filled('ignore_id') ? (int) $request->query('ignore_id') : null;

        if ($nama === '') {
            return response()->json(['duplicate' => false]);
        }

        $isDuplicate = KategoriProduk::existsDuplicateName($nama, $ignoreId);

        return response()->json([
            'duplicate' => $isDuplicate,
            'message' => $isDuplicate
                ? "Peringatan: Kategori \"{$nama}\" sudah terdaftar di sistem."
                : null,
        ]);
    }
}
