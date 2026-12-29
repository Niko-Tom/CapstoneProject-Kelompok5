<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKonsultasiRequest;
use App\Mail\KonsultasiProduksiMail;
use App\Models\DetailPesanan;
use App\Models\KategoriProduk;
use App\Models\PesanKonsultasi;
use App\Support\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PublicContactController extends Controller
{
    public function index(Request $request): View
    {
        $company = CompanyProfile::all();

        $kategoriList = KategoriProduk::query()
            ->aktif()
            ->jenis('produk')
            ->urut()
            ->pluck('nama_kategori')
            ->values()
            ->all();

        $prefillKategori = trim((string) $request->query('kategori', ''));
        $prefillProduk = trim((string) $request->query('produk', ''));

        $prefillPesan = $prefillProduk !== ''
            ? "Halo CV Prasty Mandiri, saya ingin berkonsultasi mengenai pemesanan model {$prefillProduk}. Mohon informasi rekomendasi bahan, estimasi harga, dan jadwal produksinya."
            : '';

        return view('public.hubungi-kami', [
            'company' => $company,
            'kategoriList' => $kategoriList,
            'minOrderPcs' => DetailPesanan::MIN_ORDER_PCS,
            'prefillKategori' => $prefillKategori,
            'prefillPesan' => $prefillPesan,
            'waDirectUrl' => CompanyProfile::whatsappUrl('Halo Tim CV Prasty Mandiri, saya ingin berkonsultasi langsung terkait pengadaan seragam / garmen B2B.'),
            'emailRfqUrl' => CompanyProfile::mailtoUrl(
                'Permintaan Penawaran Resmi (RFQ) — CV Prasty Mandiri',
                "Halo Tim CV Prasty Mandiri,\n\nKami ingin mengajukan permintaan penawaran produksi garmen dengan rincian berikut:\n- Nama Instansi/Perusahaan:\n- Jenis Pakaian / Model:\n- Estimasi Kuantitas (min. 12 pcs):\n- Target Jadwal:\n\nTerima kasih."
            ),
        ]);
    }

    public function store(StoreKonsultasiRequest $request): RedirectResponse
    {
        $konsultasi = PesanKonsultasi::create($request->validated());

        $company = CompanyProfile::all();
        if (! empty($company['email'])) {
            try {
                Mail::to($company['email'])->send(new KonsultasiProduksiMail($konsultasi));
            } catch (\Throwable $e) {
                Log::warning('Pengiriman email notifikasi konsultasi dilewati.', [
                    'kode' => $konsultasi->kode_konsultasi,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $waFollowUpUrl = CompanyProfile::whatsappUrl($konsultasi->buildWhatsappSummaryMessage());

        return redirect()
            ->to(route('public.kontak') . '#formulir-konsultasi')
            ->with('konsultasi_success', [
                'kode' => $konsultasi->kode_konsultasi,
                'nama' => $konsultasi->nama_lengkap,
                'instansi' => $konsultasi->nama_instansi,
                'wa_url' => $waFollowUpUrl,
            ]);
    }
}
