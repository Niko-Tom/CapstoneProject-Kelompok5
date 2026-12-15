<?php

namespace App\Http\Controllers;

use App\Models\DataPengukuran;
use App\Models\DetailPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataPengukuranController extends Controller
{
    /**
     * Menampilkan halaman data pengukuran.
     */
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));

        $detailPesananId = $request->query('detail_pesanan_id');

        // Query data pengukuran.
        $query = DataPengukuran::query()
            ->with([
                'detailPesanan.pesanan.pelanggan'
            ]);

        // Pencarian data pengukuran.
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword) {

                $builder->where(
                    'nama_pemakai',
                    'like',
                    "%{$keyword}%"
                );

                $builder->orWhereHas(
                    'detailPesanan.pesanan',
                    function ($pesanan) use ($keyword) {

                        $pesanan->where(
                            'kode_pesanan',
                            'like',
                            "%{$keyword}%"
                        );

                        $pesanan->orWhereHas(
                            'pelanggan',
                            function ($pelanggan) use ($keyword) {

                                $pelanggan->where(
                                    'nama_instansi',
                                    'like',
                                    "%{$keyword}%"
                                );
                            }
                        );
                    }
                );
            });
        }

        // Filter berdasarkan detail pesanan.
        if (!empty($detailPesananId)) {
            $query->where(
                'detail_pesanan_id',
                $detailPesananId
            );
        }

        // Pagination.
        $pengukurans = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Mengambil detail pesanan yang tidak dibatalkan.
        $detailPesanans = DetailPesanan::query()
            ->with([
                'pesanan.pelanggan',
                'katalogProduk'
            ])
            ->whereHas('pesanan', function ($query) {
                $query->whereNotIn(
                    'status',
                    ['dibatalkan']
                );
            })
            ->orderByDesc('id')
            ->get();

        // Statistik data pengukuran.
        $total = DataPengukuran::count();

        // Menghitung data dengan ukuran lengkap.
        $lengkap = DataPengukuran::whereNotNull('lingkar_dada')
            ->whereNotNull('lingkar_pinggang')
            ->whereNotNull('lingkar_pinggul')
            ->whereNotNull('panjang_lengan')
            ->whereNotNull('panjang_baju')
            ->count();

        // Menghitung data yang memiliki catatan.
        $custom = DataPengukuran::whereNotNull('catatan')
            ->where('catatan', '!=', '')
            ->count();

        return view('pengukuran.index', [
            'pengukurans' => $pengukurans,

            'detailPesanans' => $detailPesanans,

            'filters' => [
                'q' => $keyword,
                'detail_pesanan_id' => $detailPesananId,
            ],

            'stats' => [
                'total' => $total,
                'lengkap' => $lengkap,
                'custom' => $custom,
                'perlu_validasi' => max(0, $total - $lengkap),
            ],
        ]);
    }

    /**
     * Menyimpan data pengukuran.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([

            'detail_pesanan_id' => [
                'required',
                'integer',
                'exists:detail_pesanans,id'
            ],

            'nama_pemakai' => [
                'required',
                'string',
                'max:255'
            ],

            'jenis_kelamin' => [
                'required',
                'in:laki_laki,perempuan'
            ],

            'lingkar_dada' => [
                'required',
                'numeric',
                'min:1',
                'max:300'
            ],

            'lingkar_pinggang' => [
                'required',
                'numeric',
                'min:1',
                'max:300'
            ],

            'lingkar_pinggul' => [
                'required',
                'numeric',
                'min:1',
                'max:300'
            ],

            'panjang_lengan' => [
                'required',
                'numeric',
                'min:1',
                'max:200'
            ],

            'panjang_baju' => [
                'required',
                'numeric',
                'min:1',
                'max:200'
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:2000'
            ],

        ], [

            'detail_pesanan_id.required' =>
                'Pilih SPK dan item pesanan terlebih dahulu.',

            '*.required' =>
                'Bagian ini wajib diisi.',

            '*.numeric' =>
                'Ukuran harus berupa angka.',

        ]);

        // Memastikan detail pesanan tersedia dan tidak dibatalkan.
        $detailPesananValid = DetailPesanan::where(
            'id',
            $validated['detail_pesanan_id']
        )
            ->whereHas('pesanan', function ($query) {
                $query->whereNotIn(
                    'status',
                    ['dibatalkan']
                );
            })
            ->exists();

        if (!$detailPesananValid) {
            return back()
                ->withInput()
                ->withErrors([
                    'detail_pesanan_id' =>
                        'Pesanan tidak ditemukan atau sudah dibatalkan.'
                ]);
        }

        // Data disesuaikan dengan kolom model DataPengukuran.
        $data = [
            'detail_pesanan_id' => $validated['detail_pesanan_id'],
            'nama_pemakai' => $validated['nama_pemakai'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'lingkar_dada' => $validated['lingkar_dada'],
            'lingkar_pinggang' => $validated['lingkar_pinggang'],
            'lingkar_pinggul' => $validated['lingkar_pinggul'],
            'panjang_lengan' => $validated['panjang_lengan'],
            'panjang_baju' => $validated['panjang_baju'],
            'catatan' => $validated['catatan'] ?? null,
        ];

        // Memperbarui data jika nama pemakai pada detail pesanan sama.
        // Jika belum ada, data baru akan dibuat.
        DataPengukuran::updateOrCreate(
            [
                'detail_pesanan_id' => $validated['detail_pesanan_id'],
                'nama_pemakai' => $validated['nama_pemakai'],
            ],
            $data
        );

        return redirect()
            ->route('pengukuran.index')
            ->with(
                'success',
                'Data pengukuran berhasil disimpan.'
            );
    }
}
