<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KatalogProdukController extends Controller
{
    public function index(Request $request)
    {
        $query = Produk::query();

        // Pencarian produk
        if ($request->filled('q')) {
            $search = $request->q;

            $query->where(function ($q) use ($search) {
                $q->where('kode_produk', 'like', "%{$search}%")
                    ->orWhere('nama_produk', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        // Filter kategori
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $produks = $query->latest()->paginate(10)->withQueryString();

        // Statistik produk
        $stats = [
            'total' => Produk::count(),
            'total_stok' => Produk::sum('stok'),
            'stok_menipis' => Produk::where('stok', '<=', 5)->count(),
            'total_kategori' => Produk::distinct('kategori')->count('kategori'),
        ];

        // Daftar kategori untuk filter
        $kategoriOptions = Produk::select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $filters = [
            'q' => $request->q ?? '',
            'kategori' => $request->kategori ?? '',
        ];

        return view('katalog-produk.index', compact(
            'produks',
            'stats',
            'kategoriOptions',
            'filters'
        ));
    }

    // Tambah produk
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_produk' => 'required|string|max:255|unique:produks,kode_produk',
            'nama_produk' => 'required|string|max:255',
            'kategori' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('produk', 'public');
        }

        Produk::create($validated);

        return redirect()->route('katalog-produk.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    // Edit produk
    public function update(Request $request, Produk $katalog_produk)
    {
        $validated = $request->validate([
            'kode_produk' => [
                'required',
                'string',
                'max:255',
                Rule::unique('produks', 'kode_produk')
                    ->ignore($katalog_produk->id),
            ],
            'nama_produk' => 'required|string|max:255',
            'kategori' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $fotoLama = $katalog_produk->foto;

            $validated['foto'] = $request->file('foto')
                ->store('produk', 'public');

            if ($fotoLama) {
                Storage::disk('public')->delete($fotoLama);
            }
        }

        $katalog_produk->update($validated);

        return redirect()->route('katalog-produk.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    // Hapus produk
    public function destroy(Produk $katalog_produk)
    {
        if ($katalog_produk->foto) {
            Storage::disk('public')->delete($katalog_produk->foto);
        }

        $katalog_produk->delete();

        return redirect()->route('katalog-produk.index')
            ->with('success', 'Produk berhasil dihapus.');
    }
}
