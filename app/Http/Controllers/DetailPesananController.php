<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\DetailPesanan;
use Illuminate\Http\Request;

class DetailPesananController extends Controller
{
    // Menambahkan item ke pesanan
    public function store(Request $request, Pesanan $pesanan)
    {
        $validated = $request->validate([
            'nama_item' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'kuantitas' => 'required|integer|min:1',
            'satuan' => 'required|string|max:50',
            'keterangan' => 'nullable|string',
        ]);

        $pesanan->detailPesanan()->create($validated);

        return redirect()
            ->route('pesanans.show', $pesanan->id)
            ->with('success', 'Item pesanan berhasil ditambahkan.');
    }

    // Memperbarui item pesanan
    public function update(Request $request, DetailPesanan $detailPesanan)
    {
        $validated = $request->validate([
            'nama_item' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'kuantitas' => 'required|integer|min:1',
            'satuan' => 'required|string|max:50',
            'keterangan' => 'nullable|string',
        ]);

        $detailPesanan->update($validated);

        return redirect()
            ->route('pesanans.show', $detailPesanan->pesanan_id)
            ->with('success', 'Item pesanan berhasil diperbarui.');
    }

    // Menghapus item pesanan
    public function destroy(DetailPesanan $detailPesanan)
    {
        $pesananId = $detailPesanan->pesanan_id;

        $detailPesanan->delete();

        return redirect()
            ->route('pesanans.show', $pesananId)
            ->with('success', 'Item pesanan berhasil dihapus.');
    }
}
