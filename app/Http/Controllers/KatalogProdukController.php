<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKatalogProdukRequest;
use App\Http\Requests\UpdateKatalogProdukRequest;
use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KatalogProdukController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $jenisItem = (string) $request->query('jenis_item', '');
        $kategori = (string) $request->query('kategori', '');
        $status = (string) $request->query('status', '');

        $query = KatalogProduk::query()
            ->with('kategoriProduk')
            ->search($search)
            ->kategori($kategori)
            ->urut();

        if (array_key_exists($jenisItem, KatalogProduk::JENIS_OPTIONS)) {
            $query->where('jenis_item', $jenisItem);
        }

        if (in_array($status, ['aktif', 'non-aktif'], true)) {
            $query->where('status_aktif', $status);
        }

        $produks = $query->paginate(10)->withQueryString();

        $kategoris = KategoriProduk::query()->urut()->get();
        $kategorisAktif = $kategoris->where('status_aktif', 'aktif')->values();

        $stats = [
            'total' => KatalogProduk::count(),
            'produk' => KatalogProduk::produk()->count(),
            'material_kain' => KatalogProduk::materialKain()->count(),
            'publik' => KatalogProduk::publik()->count(),
            'aktif' => KatalogProduk::aktif()->count(),
        ];

        return view('katalog-produk.index', [
            'produks' => $produks,
            'stats' => $stats,
            'jenisOptions' => KatalogProduk::JENIS_OPTIONS,
            'kategoris' => $kategoris,
            'kategorisAktif' => $kategorisAktif,
            'filters' => [
                'q' => $search,
                'jenis_item' => $jenisItem,
                'kategori' => $kategori,
                'status' => $status,
            ],
        ]);
    }

    public function store(StoreKatalogProdukRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto_produk')) {
            $data['foto_produk'] = $request->file('foto_produk')
                ->store('katalog-produk', 'public');
        } else {
            unset($data['foto_produk']);
        }

        $produk = KatalogProduk::create($data);

        return redirect()
            ->route('katalog-produk.index')
            ->with('success', "Item katalog {$produk->nama_produk} ({$produk->kode_produk}) berhasil ditambahkan.");
    }

    public function update(UpdateKatalogProdukRequest $request, KatalogProduk $katalog_produk): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto_produk')) {
            $fotoLama = $katalog_produk->foto_produk;

            $data['foto_produk'] = $request->file('foto_produk')
                ->store('katalog-produk', 'public');

            $this->deleteStoredPhoto($fotoLama);
        } else {
            unset($data['foto_produk']);
        }

        $katalog_produk->update($data);

        return redirect()
            ->route('katalog-produk.index')
            ->with('success', "Item katalog {$katalog_produk->nama_produk} ({$katalog_produk->kode_produk}) berhasil diperbarui.");
    }

    public function destroy(KatalogProduk $katalog_produk): RedirectResponse
    {
        $nama = $katalog_produk->nama_produk;
        $kode = $katalog_produk->kode_produk;

        $usageCount = $katalog_produk->detailPesanans()->count();
        if ($usageCount > 0) {
            return redirect()
                ->route('katalog-produk.index')
                ->with('error', "Item katalog {$nama} ({$kode}) tidak dapat dihapus karena masih digunakan pada {$usageCount} rincian pesanan. Nonaktifkan status item jika tidak lagi ditawarkan.");
        }

        $this->deleteStoredPhoto($katalog_produk->foto_produk);
        $katalog_produk->delete();

        return redirect()
            ->route('katalog-produk.index')
            ->with('success', "Item katalog {$nama} ({$kode}) berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:katalog_produks,id'],
        ], [
            'ids.required' => 'Pilih minimal satu item katalog terlebih dahulu.',
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        if ($validated['action'] === 'activate') {
            KatalogProduk::whereIn('id', $ids)->update(['status_aktif' => 'aktif']);
            $message = "{$count} item katalog terpilih berhasil diaktifkan.";
        } elseif ($validated['action'] === 'deactivate') {
            KatalogProduk::whereIn('id', $ids)->update(['status_aktif' => 'non-aktif']);
            $message = "{$count} item katalog terpilih berhasil dinonaktifkan.";
        } else {
            $protectedIds = KatalogProduk::whereIn('id', $ids)
                ->whereHas('detailPesanans')
                ->pluck('id')
                ->all();

            $deletableIds = array_values(array_diff($ids, $protectedIds));

            if (count($deletableIds) === 0) {
                return redirect()
                    ->route('katalog-produk.index')
                    ->with('error', 'Item katalog terpilih tidak dapat dihapus karena seluruhnya masih digunakan pada rincian pesanan.');
            }

            $items = KatalogProduk::whereIn('id', $deletableIds)->get();
            foreach ($items as $item) {
                $this->deleteStoredPhoto($item->foto_produk);
            }
            KatalogProduk::whereIn('id', $deletableIds)->delete();

            $deletedCount = count($deletableIds);
            $protectedCount = count($protectedIds);

            $message = $protectedCount > 0
                ? "{$deletedCount} item katalog berhasil dihapus, sedangkan {$protectedCount} item dilewati karena masih digunakan pada pesanan."
                : "{$deletedCount} item katalog terpilih berhasil dihapus.";
        }

        return redirect()
            ->route('katalog-produk.index')
            ->with('success', $message);
    }

    private function deleteStoredPhoto(?string $path): void
    {
        if (! empty($path) && ! Str::startsWith($path, ['http://', 'https://', '/'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
