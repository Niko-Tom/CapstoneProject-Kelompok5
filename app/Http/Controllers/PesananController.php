<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PesananController extends Controller
{
    // Menampilkan semua pesanan
    public function index(Request $request)
    {
        $pesanans = Pesanan::with('detailPesanan')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('nomor_spk', 'like', "%{$search}%")
                        ->orWhere('pelanggan_instansi', 'like', "%{$search}%")
                        ->orWhere('pic', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pesanans.index', compact('pesanans'));
    }

    // Menampilkan form tambah pesanan
    public function create()
    {
        return view('pesanans.create');
    }

    // Menyimpan pesanan baru beserta detailnya
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nomor_spk' => 'required|string|max:255|unique:pesanans,nomor_spk',
            'tanggal_spk' => 'required|date',
            'pelanggan_instansi' => 'required|string|max:255',
            'pic' => 'nullable|string|max:255',
            'lokasi_pengiriman' => 'nullable|string|max:255',
            'tenggat' => 'required|date|after_or_equal:tanggal_spk',
            'status' => [
                'required',
                Rule::in([
                    'Menunggu Produksi',
                    'Dalam Proses Jahit',
                    'Selesai',
                    'Dikirim'
                ])
            ],
            'catatan' => 'nullable|string',

            'detail' => 'required|array|min:1',
            'detail.*.nama_item' => 'required|string|max:255',
            'detail.*.model' => 'nullable|string|max:255',
            'detail.*.kuantitas' => 'required|integer|min:1',
            'detail.*.satuan' => 'required|string|max:50',
            'detail.*.keterangan' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {

            $pesanan = Pesanan::create([
                'nomor_spk' => $validated['nomor_spk'],
                'tanggal_spk' => $validated['tanggal_spk'],
                'pelanggan_instansi' => $validated['pelanggan_instansi'],
                'pic' => $validated['pic'] ?? null,
                'lokasi_pengiriman' => $validated['lokasi_pengiriman'] ?? null,
                'tenggat' => $validated['tenggat'],
                'status' => $validated['status'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $pesanan->detailPesanan()->createMany($validated['detail']);
        });

        return redirect()
            ->route('pesanans.index')
            ->with('success', 'Pesanan berhasil ditambahkan.');
    }

    // Menampilkan detail pesanan
    public function show(Pesanan $pesanan)
    {
        $pesanan->load('detailPesanan');

        return view('pesanans.show', compact('pesanan'));
    }

    // Menampilkan form edit pesanan
    public function edit(Pesanan $pesanan)
    {
        $pesanan->load('detailPesanan');

        return view('pesanans.edit', compact('pesanan'));
    }

    // Memperbarui pesanan beserta detailnya
    public function update(Request $request, Pesanan $pesanan)
    {
        $validated = $request->validate([
            'nomor_spk' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pesanans', 'nomor_spk')->ignore($pesanan->id),
            ],
            'tanggal_spk' => 'required|date',
            'pelanggan_instansi' => 'required|string|max:255',
            'pic' => 'nullable|string|max:255',
            'lokasi_pengiriman' => 'nullable|string|max:255',
            'tenggat' => 'required|date|after_or_equal:tanggal_spk',
            'status' => [
                'required',
                Rule::in([
                    'Menunggu Produksi',
                    'Dalam Proses Jahit',
                    'Selesai',
                    'Dikirim'
                ])
            ],
            'catatan' => 'nullable|string',

            'detail' => 'required|array|min:1',
            'detail.*.nama_item' => 'required|string|max:255',
            'detail.*.model' => 'nullable|string|max:255',
            'detail.*.kuantitas' => 'required|integer|min:1',
            'detail.*.satuan' => 'required|string|max:50',
            'detail.*.keterangan' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $pesanan) {

            $pesanan->update([
                'nomor_spk' => $validated['nomor_spk'],
                'tanggal_spk' => $validated['tanggal_spk'],
                'pelanggan_instansi' => $validated['pelanggan_instansi'],
                'pic' => $validated['pic'] ?? null,
                'lokasi_pengiriman' => $validated['lokasi_pengiriman'] ?? null,
                'tenggat' => $validated['tenggat'],
                'status' => $validated['status'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            // Mengganti seluruh rincian item pesanan
            $pesanan->detailPesanan()->delete();

            $pesanan->detailPesanan()->createMany($validated['detail']);
        });

        return redirect()
            ->route('pesanans.index')
            ->with('success', 'Pesanan berhasil diperbarui.');
    }

    // Menghapus pesanan
    public function destroy(Pesanan $pesanan)
    {
        $pesanan->delete();

        return redirect()
            ->route('pesanans.index')
            ->with('success', 'Pesanan berhasil dihapus.');
    }
}
