<?php

namespace App\Http\Controllers;

use App\Models\DetailPesanan;
use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use App\Models\Pesanan;
use App\Support\CompanyProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function home(): View
    {
        $produkUnggulan = KatalogProduk::query()
            ->publik()
            ->produk()
            ->urut()
            ->take(6)
            ->get();

        $kainUnggulan = KatalogProduk::query()
            ->publik()
            ->materialKain()
            ->urut()
            ->take(5)
            ->get();

        $photoWall = [
            ['src' => asset('images/public/workshop-floor.jpg'), 'alt' => 'Lini jahit industri CV Prasty Mandiri', 'caption' => 'Lini Jahit Terstandar'],
            ['src' => asset('images/public/hero-embroidery.jpg'), 'alt' => 'Mesin bordir komputer presisi tinggi', 'caption' => 'Bordir Komputer HD'],
            ['src' => asset('images/public/portfolio-kemeja.jpg'), 'alt' => 'Kemeja kerja eksekutif & instansi', 'caption' => 'Kemeja Korporat'],
            ['src' => asset('images/public/fabric-swatches.jpg'), 'alt' => 'Seleksi bahan kain grade A', 'caption' => 'Kurasi Material Kain'],
            ['src' => asset('images/public/portfolio-wearpack.jpg'), 'alt' => 'Wearpack safety reflektor 3M', 'caption' => 'Wearpack K3'],
            ['src' => asset('images/public/portfolio-jaket.jpg'), 'alt' => 'Jaket lapangan dan bomber korporat', 'caption' => 'Jaket & Outerwear'],
            ['src' => asset('images/public/portfolio-polo-celana.jpg'), 'alt' => 'Polo shirt bordir instansi', 'caption' => 'Polo Shirt B2B'],
            ['src' => asset('images/public/factory-qc.jpg'), 'alt' => 'Inspeksi mutu & pengemasan garment', 'caption' => 'Quality Control Akhir'],
        ];

        $fallbackImages = $this->productFallbackMap();

        return view('public.home', [
            'company' => CompanyProfile::all(),
            'produkUnggulan' => $produkUnggulan,
            'kainUnggulan' => $kainUnggulan,
            'photoWall' => $photoWall,
            'fallbackImages' => $fallbackImages,
            'minOrderPcs' => DetailPesanan::MIN_ORDER_PCS,
        ]);
    }

    public function katalog(Request $request): View
    {
        $selectedKategori = trim((string) $request->query('kategori', ''));

        $kategoriList = KategoriProduk::query()
            ->aktif()
            ->jenis('produk')
            ->urut()
            ->get();

        $produks = KatalogProduk::query()
            ->publik()
            ->produk()
            ->kategori($selectedKategori)
            ->urut()
            ->get();

        $materials = KatalogProduk::query()
            ->publik()
            ->materialKain()
            ->urut()
            ->get();

        $matriksKesesuaian = [
            [
                'target' => 'Seragam Pabrik & Lapangan',
                'desc' => 'Dibutuhkan kain dengan densitas anyaman tinggi dan tahan gesek operasional.',
                'rows' => [
                    ['kain' => 'American Drill 1919', 'tag' => 'PALING PAS', 'tone' => 'emerald'],
                    ['kain' => 'Japan Drill Original', 'tag' => 'LEBIH TEBAL', 'tone' => 'indigo'],
                    ['kain' => 'Taipan Tropical', 'tag' => 'AREA PANAS', 'tone' => 'slate'],
                ],
            ],
            [
                'target' => 'Kemeja Dinas & Kantor',
                'desc' => 'Dibutuhkan kain bertekstur rapi, tidak kaku, dan nyaman untuk aktivitas ber-AC.',
                'rows' => [
                    ['kain' => 'Taipan Tropical', 'tag' => 'PALING PAS', 'tone' => 'emerald'],
                    ['kain' => 'Oxford Yarn-Dyed', 'tag' => 'TEKSTUR KLASIK', 'tone' => 'indigo'],
                    ['kain' => 'Japan Drill Soft-Touch', 'tag' => 'FORMAL KOKOH', 'tone' => 'slate'],
                ],
            ],
            [
                'target' => 'Jaket Bomber & Outdoor',
                'desc' => 'Dibutuhkan sifat windproof, water-repellent, dan perlindungan cuaca lapangan.',
                'rows' => [
                    ['kain' => 'Taslan Milky WP', 'tag' => 'ANTI ANGIN', 'tone' => 'emerald'],
                    ['kain' => 'Micro Parasut Halus', 'tag' => 'RINGAN SPORTY', 'tone' => 'indigo'],
                    ['kain' => 'Baby Canvas Katun', 'tag' => 'KOKOH URBAN', 'tone' => 'slate'],
                ],
            ],
            [
                'target' => 'Wearpack Safety K3',
                'desc' => 'Prioritas ketebalan gramasi, ketahanan robek, dan kompatibilitas reflektor 3M.',
                'rows' => [
                    ['kain' => 'Japan Drill High Density', 'tag' => 'TAHAN ROBEK', 'tone' => 'emerald'],
                    ['kain' => 'American Drill Grade A', 'tag' => 'STANDAR PROYEK', 'tone' => 'indigo'],
                    ['kain' => 'Ripstop Anti-Tear', 'tag' => 'AREA BERISIKO', 'tone' => 'slate'],
                ],
            ],
            [
                'target' => 'Polo Shirt B2B',
                'desc' => 'Dibutuhkan rajutan pori bersirkulasi udara baik dengan kerah kaku tidak melinting.',
                'rows' => [
                    ['kain' => 'Lacoste CVC 24s', 'tag' => 'SERAP KERINGAT', 'tone' => 'emerald'],
                    ['kain' => 'Cotton Pique Premium', 'tag' => 'MEWAH HALUS', 'tone' => 'indigo'],
                    ['kain' => 'Lacoste PE Dobel', 'tag' => 'EKONOMIS EVENT', 'tone' => 'slate'],
                ],
            ],
            [
                'target' => 'Celana Kerja Lapangan',
                'desc' => 'Dibutuhkan kelenturan gerak serta ketahanan gesekan pada bagian lutut dan saku.',
                'rows' => [
                    ['kain' => 'Katun Twill Stretch', 'tag' => 'ERGONOMIS', 'tone' => 'emerald'],
                    ['kain' => 'American Drill Katun', 'tag' => 'AWET PADAT', 'tone' => 'indigo'],
                    ['kain' => 'Ripstop Tactical', 'tag' => 'MULTI-KANTONG', 'tone' => 'slate'],
                ],
            ],
        ];

        return view('public.katalog', [
            'company' => CompanyProfile::all(),
            'kategoriList' => $kategoriList,
            'selectedKategori' => $selectedKategori,
            'produks' => $produks,
            'materials' => $materials,
            'matriksKesesuaian' => $matriksKesesuaian,
            'fallbackImages' => $this->productFallbackMap(),
            'minOrderPcs' => DetailPesanan::MIN_ORDER_PCS,
        ]);
    }

    public function portofolio(Request $request): View
    {
        $selectedFilter = trim((string) $request->query('kategori', 'semua'));

        $categories = [
            'semua' => 'Semua Proyek',
            'seragam-pabrik' => 'Seragam Pabrik & Manufaktur',
            'wearpack-k3' => 'Pakaian Kerja K3 & Wearpack',
            'kemeja-korporat' => 'Kemeja Korporat & Instansi',
            'jaket-lapangan' => 'Jaket Lapangan & Tactical',
            'polo-event' => 'Polo Shirt & Event Resmi',
        ];

        if (! array_key_exists($selectedFilter, $categories)) {
            $selectedFilter = 'semua';
        }

        $allProjects = [
            [
                'id' => 'prj-1',
                'category_key' => 'seragam-pabrik',
                'badge_top' => 'SERAGAM OPERASIONAL',
                'badge_sector' => 'PERUSAHAAN MANUFAKTUR & BENGKEL',
                'sector_tone' => 'indigo',
                'title' => 'Proyek Pengadaan Seragam Teknisi & Operator Pabrik',
                'bahan' => 'American Drill 1919 Original (High-Ventilation Weave)',
                'kebutuhan' => 'Ketahanan gesek tinggi di area perakitan, sirkulasi udara optimal untuk iklim workshop tropis, serta identifikasi divisi melalui aksen piping warna.',
                'hasil' => 'Potongan ergonomis untuk fleksibilitas gerak mekanik dengan jahitan ganda anti-robek dan ketahanan warna stabil terhadap pencucian berulang.',
                'tags' => ['Bordir Komputer HD', 'Jahitan Rantai Ganda', 'Kancing Tanam Tersembunyi'],
                'image' => asset('images/public/workshop-floor.jpg'),
                'kain_anchor' => '#material-kain',
            ],
            [
                'id' => 'prj-2',
                'category_key' => 'wearpack-k3',
                'badge_top' => 'SAFETY WORKWEAR K3',
                'badge_sector' => 'KONSTRUKSI & ENERGI LAPANGAN',
                'sector_tone' => 'crimson',
                'title' => 'Wearpack Safety Heavy-Duty Konstruksi & Kelistrikan',
                'bahan' => 'Japan Drill Original High-Twist + Reflektor 3M',
                'kebutuhan' => 'Visibilitas tinggi di area proyek malam hari, ketahanan kain terhadap gesekan intensif, serta ritsleting proteksi ganda anti-macet.',
                'hasil' => 'Implementasi pita reflektor 3M Scotchlite 5 cm pada dada, punggung, dan lengan dengan penguatan bar-tack di 14 titik beban saku.',
                'tags' => ['Scotchlite 3M Reflektif', 'Zipper YKK Heavy Metal', 'Bar-tack Reinforced Pocket'],
                'image' => asset('images/public/portfolio-wearpack.jpg'),
                'kain_anchor' => '#material-kain',
            ],
            [
                'id' => 'prj-3',
                'category_key' => 'kemeja-korporat',
                'badge_top' => 'EXECUTIVE CORPORATE',
                'badge_sector' => 'INSTANSI PEMERINTAH & PERBANKAN',
                'sector_tone' => 'indigo',
                'title' => 'Kemeja PDH Eksekutif & Staf Administrasi Dinas',
                'bahan' => 'Taipan Tropical Fine Plain (Sejuk & Tidak Mudah Kusut)',
                'kebutuhan' => 'Penampilan formal rapi berwibawa untuk lingkungan kantor ber-AC, rasa kain halus di kulit, serta kerah tegak kaku sepanjang hari kerja.',
                'hasil' => 'Menggunakan interlining kerah premium, jahitan placket rapi, bordir monogram logo instansi presisi tinggi, serta opsi pengukuran tubuh individu 5 parameter.',
                'tags' => ['Interlining Kerah Rapi', 'Bordir Monogram Halus', 'Potongan Slim & Regular Fit'],
                'image' => asset('images/public/portfolio-kemeja.jpg'),
                'kain_anchor' => '#material-kain',
            ],
            [
                'id' => 'prj-4',
                'category_key' => 'jaket-lapangan',
                'badge_top' => 'FIELD GEAR & TACTICAL',
                'badge_sector' => 'TIM SURVEI & INSPEKSI LAPANGAN',
                'sector_tone' => 'olive',
                'title' => 'Jaket Lapangan All-Weather Windproof & Water-Repellent',
                'bahan' => 'Taslan Coating Waterproof & Furing Jaring Breathable',
                'kebutuhan' => 'Perlindungan angin dan gerimis untuk tim survei lapangan, kapasitas kompartemen penyimpanan saku fungsional, dan kenyamanan sirkulasi udara.',
                'hasil' => 'Dilengkapi 6 kantong utility 3D, lapisan furing jaring sejuk, rib elastis tahan kendur, serta tali pengatur pinggang yang kokoh.',
                'tags' => ['Coating Anti-Air', 'Saku Tactical 3D', 'Furing Mesh Sirkulasi'],
                'image' => asset('images/public/portfolio-jaket.jpg'),
                'kain_anchor' => '#material-kain',
            ],
            [
                'id' => 'prj-5',
                'category_key' => 'polo-event',
                'badge_top' => 'UNIFORM DISTRIBUTION',
                'badge_sector' => 'PERBANKAN & OPERASIONAL EVENT',
                'sector_tone' => 'indigo',
                'title' => 'Polo Shirt Lacoste Bordir Komputer Instansi & Event',
                'bahan' => 'Lacoste CVC Pique Premium 24s (Daya Serap Tinggi)',
                'kebutuhan' => 'Seragam smart-casual untuk aktivitas lapangan dan acara korporat yang sejuk menyerap keringat serta kerah tidak mudah melinting.',
                'hasil' => 'Rajutan kerah flat-knit kokoh dengan belahan samping reinforced tape dan bordir komputer logo instansi padat presisi tinggi.',
                'tags' => ['Kerah Anti-Melinting', 'Bordir Benang Polyester', 'Jahitan Hemming Rapi'],
                'image' => asset('images/public/portfolio-polo-celana.jpg'),
                'kain_anchor' => '#material-kain',
            ],
            [
                'id' => 'prj-6',
                'category_key' => 'seragam-pabrik',
                'badge_top' => 'FIELD UNIFORM & WORKWEAR',
                'badge_sector' => 'PENDIDIKAN VOKASI & PROYEK',
                'sector_tone' => 'indigo',
                'title' => 'Seragam Praktek Bengkel & Celana Kerja Heavy-Duty',
                'bahan' => 'Japan Drill Original & American Drill Grade A',
                'kebutuhan' => 'Pakaian praktek bengkel mahasiswa dan teknisi yang tahan gesek, memiliki saku alat kerja ergonomis, dan konsisten antar ukuran S hingga XXL.',
                'hasil' => 'Penguatan gusset selangkangan celana, bar-tack pada sudut saku kargo, serta pengemasan rapi per ukuran/kelas siap distribusi.',
                'tags' => ['Tenun Drill Tahan Robek', 'Bar-tack Penguat Saku', 'Sortir Ukuran Lengkap'],
                'image' => asset('images/public/factory-qc.jpg'),
                'kain_anchor' => '#material-kain',
            ],
        ];

        $projects = $selectedFilter === 'semua'
            ? $allProjects
            : array_values(array_filter($allProjects, fn (array $p) => $p['category_key'] === $selectedFilter));

        // Tambahan Opsi B (Dinamis dari DB): Rekam Jejak Pengadaan Selesai/Dikirim (hanya data aman publik, tanpa tarif/kontak pribadi!)
        $completedOrders = Pesanan::query()
            ->whereIn('status_pesanan', ['selesai', 'dikirim'])
            ->with(['pelanggan:id,kategori,wilayah', 'detailPesanans:id,pesanan_id,nama_item,bahan_kain,jumlah_pesanan'])
            ->orderByDesc('deadline_produksi')
            ->take(6)
            ->get()
            ->map(function (Pesanan $order): array {
                $firstItem = $order->detailPesanans->first();
                $extraCount = max(0, $order->detailPesanans->count() - 1);

                return [
                    'sektor' => $order->pelanggan?->kategori ?? 'Instansi Mitra',
                    'wilayah' => $order->pelanggan?->wilayah ?? 'D.I. Yogyakarta',
                    'item_utama' => ($firstItem?->nama_item ?? 'Seragam Custom B2B') . ($extraCount > 0 ? " (+{$extraCount} item lainnya)" : ''),
                    'bahan' => $firstItem?->bahan_kain ?: 'Standar Industri Grade A',
                    'total_qty' => (int) $order->total_qty,
                    'status_label' => $order->status_label,
                    'periode_selesai' => $order->deadline_produksi?->translatedFormat('M Y') ?? now()->translatedFormat('M Y'),
                ];
            })
            ->values()
            ->all();

        return view('public.portofolio', [
            'company' => CompanyProfile::all(),
            'categories' => $categories,
            'selectedFilter' => $selectedFilter,
            'projects' => $projects,
            'completedOrders' => $completedOrders,
        ]);
    }

    /**
     * Peta gambar ilustrasi cadangan apabila item katalog belum memiliki foto upload admin.
     *
     * @return array<string, string>
     */
    private function productFallbackMap(): array
    {
        return [
            'PRD-001' => asset('images/public/workshop-floor.jpg'),
            'PRD-002' => asset('images/public/portfolio-kemeja.jpg'),
            'PRD-003' => asset('images/public/portfolio-jaket.jpg'),
            'PRD-004' => asset('images/public/factory-qc.jpg'),
            'PRD-005' => asset('images/public/portfolio-wearpack.jpg'),
            'PRD-006' => asset('images/public/portfolio-polo-celana.jpg'),
            'default_produk' => asset('images/public/workshop-floor.jpg'),
            'default_kain' => asset('images/public/fabric-swatches.jpg'),
        ];
    }
}
