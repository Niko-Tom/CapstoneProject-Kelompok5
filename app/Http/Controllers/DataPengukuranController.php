<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDataPengukuranRequest;
use App\Http\Requests\UpdateDataPengukuranRequest;
use App\Models\DataPengukuran;
use App\Models\DetailPesanan;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataPengukuranController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'pesanan_id' => trim((string) $request->query('pesanan_id', '')),
            'detail_pesanan_id' => trim((string) $request->query('detail_pesanan_id', '')),
            'pelanggan_id' => trim((string) $request->query('pelanggan_id', '')),
            'jenis_kelamin' => trim((string) $request->query('jenis_kelamin', '')),
            'status_fitting' => trim((string) $request->query('status_fitting', '')),
        ];

        $query = DataPengukuran::query()
            ->with(['detailPesanan.pesanan.pelanggan', 'detailPesanan.katalogProduk']);

        $this->applyFilters($query, $filters);

        $pengukurans = $query
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Daftar detail pesanan aktif (untuk form input & import) beserta jumlah terukur
        $detailPesanans = DetailPesanan::query()
            ->with(['pesanan.pelanggan', 'katalogProduk'])
            ->withCount('dataPengukurans')
            ->whereHas('pesanan', fn (Builder $q) => $q->where('status_pesanan', '!=', 'dibatalkan'))
            ->orderByDesc('id')
            ->get();

        // Daftar SPK aktif dikelompokkan per Pesanan (untuk dropdown filter SPK)
        $pesanans = Pesanan::query()
            ->with([
                'pelanggan:id,nama_instansi',
                'detailPesanans' => fn ($q) => $q->select('id', 'pesanan_id')->withCount('dataPengukurans'),
            ])
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->orderByDesc('id')
            ->get();

        $pelanggans = Pelanggan::query()
            ->orderBy('nama_instansi')
            ->get(['id', 'kode_instansi', 'nama_instansi']);

        // KPI Ringkasan
        $total = DataPengukuran::count();
        $custom = DataPengukuran::where('is_custom', true)->count();
        $lengkap = DataPengukuran::where('status_fitting', 'lengkap')
            ->whereNotNull('lingkar_bahu')
            ->whereNotNull('lebar_dada')
            ->whereNotNull('lingkar_pinggang')
            ->whereNotNull('panjang_badan')
            ->whereNotNull('panjang_lengan')
            ->count();
        $denganCatatan = DataPengukuran::whereNotNull('catatan_khusus')
            ->where('catatan_khusus', '!=', '')
            ->count();
        $totalKuotaSpk = (int) $detailPesanans->sum('jumlah_pesanan');

        // Sebaran kategori ukuran (untuk panel progress bar bawah)
        $distBaseQuery = DataPengukuran::query();
        if ($filters['pesanan_id'] !== '') {
            $pesananId = $filters['pesanan_id'];
            $distBaseQuery->whereHas('detailPesanan', fn (Builder $dq) => $dq->where('pesanan_id', $pesananId));
        }
        if ($filters['detail_pesanan_id'] !== '') {
            $distBaseQuery->where('detail_pesanan_id', $filters['detail_pesanan_id']);
        }
        $distRows = $distBaseQuery->get(['kategori_size', 'is_custom']);
        $distTotal = $distRows->count();

        $countS = $distRows->where('is_custom', false)->where('kategori_size', 'S')->count();
        $countM = $distRows->where('is_custom', false)->where('kategori_size', 'M')->count();
        $countL = $distRows->where('is_custom', false)->where('kategori_size', 'L')->count();
        $countXlXxl = $distRows->where('is_custom', false)->whereIn('kategori_size', ['XL', 'XXL', 'XXL+'])->count();
        $countCustomDist = $distRows->where('is_custom', true)->count();

        $pct = fn (int $n) => $distTotal > 0 ? round(($n / $distTotal) * 100, 1) : 0;

        $activePesanan = $filters['pesanan_id'] !== ''
            ? $pesanans->firstWhere('id', (int) $filters['pesanan_id'])
            : null;

        $activeDetail = $filters['detail_pesanan_id'] !== ''
            ? $detailPesanans->firstWhere('id', (int) $filters['detail_pesanan_id'])
            : null;

        return view('pengukuran.index', [
            'pengukurans' => $pengukurans,
            'pesanans' => $pesanans,
            'detailPesanans' => $detailPesanans,
            'pelanggans' => $pelanggans,
            'activePesanan' => $activePesanan,
            'activeDetail' => $activeDetail,
            'genderOptions' => DataPengukuran::GENDER_OPTIONS,
            'statusFittingOptions' => DataPengukuran::STATUS_FITTING_OPTIONS,
            'filters' => $filters,
            'stats' => [
                'total' => $total,
                'custom' => $custom,
                'custom_persen' => $total > 0 ? round(($custom / $total) * 100, 1) : 0,
                'lengkap' => $lengkap,
                'lengkap_persen' => $total > 0 ? round(($lengkap / $total) * 100, 1) : 0,
                'catatan' => $denganCatatan,
                'kuota_persen' => $totalKuotaSpk > 0 ? min(100, round(($total / $totalKuotaSpk) * 100, 1)) : 0,
            ],
            'sizeDistribution' => [
                'total' => $distTotal,
                'rows' => [
                    ['label' => 'Ukuran S (Standar)', 'count' => $countS, 'percent' => $pct($countS), 'variant' => 'standard'],
                    ['label' => 'Ukuran M (Standar)', 'count' => $countM, 'percent' => $pct($countM), 'variant' => 'standard'],
                    ['label' => 'Ukuran L (Standar)', 'count' => $countL, 'percent' => $pct($countL), 'variant' => 'standard'],
                    ['label' => 'Ukuran XL & XXL (Standar)', 'count' => $countXlXxl, 'percent' => $pct($countXlXxl), 'variant' => 'standard'],
                    ['label' => 'Custom Khusus (Bahu/Perut Non-standar)', 'count' => $countCustomDist, 'percent' => $pct($countCustomDist), 'variant' => 'custom'],
                ],
            ],
        ]);
    }

    public function store(StoreDataPengukuranRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $record = DataPengukuran::updateOrCreate(
            [
                'detail_pesanan_id' => $data['detail_pesanan_id'],
                'nama_pemakai' => $data['nama_pemakai'],
            ],
            $data
        );

        return redirect()
            ->route('pengukuran.index')
            ->with('success', "Data pengukuran atas nama {$record->nama_pemakai} (Size {$record->kategori_size_label}) berhasil disimpan.");
    }

    public function update(UpdateDataPengukuranRequest $request, DataPengukuran $pengukuran): RedirectResponse
    {
        $pengukuran->update($request->validated());

        return redirect()
            ->route('pengukuran.index')
            ->with('success', "Data pengukuran {$pengukuran->nama_pemakai} berhasil diperbarui.");
    }

    public function destroy(DataPengukuran $pengukuran): RedirectResponse
    {
        $nama = $pengukuran->nama_pemakai;
        $pengukuran->delete();

        return redirect()
            ->route('pengukuran.index')
            ->with('success', "Data pengukuran atas nama {$nama} berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['set_lengkap', 'set_custom', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:data_pengukurans,id'],
        ], [
            'ids.required' => 'Pilih minimal satu data pengukuran terlebih dahulu.',
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        if ($validated['action'] === 'set_lengkap') {
            DataPengukuran::whereIn('id', $ids)->update(['status_fitting' => 'lengkap']);
            $message = "{$count} data pengukuran ditandai Lengkap / Terverifikasi.";
        } elseif ($validated['action'] === 'set_custom') {
            DataPengukuran::whereIn('id', $ids)->update(['is_custom' => true]);
            $message = "{$count} data pengukuran ditandai sebagai Ukuran Khusus / Custom.";
        } else {
            DataPengukuran::whereIn('id', $ids)->delete();
            $message = "{$count} data pengukuran terpilih berhasil dihapus.";
        }

        return redirect()
            ->route('pengukuran.index')
            ->with('success', $message);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'detail_pesanan_id' => ['required', 'integer', 'exists:detail_pesanans,id'],
            'file_import' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'update_existing' => ['nullable', 'boolean'],
        ], [
            'detail_pesanan_id.required' => 'Pilih SPK / item pesanan tujuan terlebih dahulu.',
            'file_import.required' => 'Berkas CSV pengukuran wajib dipilih.',
            'file_import.mimes' => 'Format berkas impor harus CSV (.csv). Gunakan tombol Unduh Template agar format kolom cocok.',
            'file_import.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $validOrder = DetailPesanan::whereKey($validated['detail_pesanan_id'])
            ->whereHas('pesanan', fn (Builder $q) => $q->where('status_pesanan', '!=', 'dibatalkan'))
            ->exists();

        if (! $validOrder) {
            return back()
                ->withInput()
                ->withErrors(['detail_pesanan_id' => 'Pesanan terkait tidak valid atau sudah dibatalkan.']);
        }

        $updateExisting = $request->boolean('update_existing', true);
        $path = $request->file('file_import')->getRealPath();
        $handle = fopen($path, 'r');

        if (! $handle) {
            return back()->with('error', 'Berkas CSV tidak dapat dibaca.');
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return back()->with('error', 'Berkas CSV kosong.');
        }

        // Bersihkan UTF-8 BOM & normalisasi header kolom
        $normalizedHeaders = array_map(function ($col) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);
            return strtolower(trim($clean));
        }, $header);

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($handle, $normalizedHeaders, $validated, $updateExisting, &$imported, &$skipped) {
            while (($row = fgetcsv($handle)) !== false) {
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $assoc = [];
                foreach ($normalizedHeaders as $idx => $colName) {
                    $assoc[$colName] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
                }

                $nama = $assoc['nama_pemakai'] ?? $assoc['nama'] ?? '';
                if ($nama === '') {
                    $skipped++;
                    continue;
                }

                $genderRaw = strtolower($assoc['jenis_kelamin'] ?? $assoc['gender'] ?? 'laki_laki');
                $gender = in_array($genderRaw, ['perempuan', 'wanita', 'p', 'f', 'female'], true)
                    ? 'perempuan'
                    : 'laki_laki';

                $bahu = $this->parseMeasure($assoc['lingkar_bahu'] ?? $assoc['lebar_bahu'] ?? $assoc['bahu'] ?? null);
                $dada = $this->parseMeasure($assoc['lebar_dada'] ?? $assoc['lingkar_dada'] ?? $assoc['dada'] ?? null);
                $pinggang = $this->parseMeasure($assoc['lingkar_pinggang'] ?? $assoc['pinggang'] ?? null);
                $badan = $this->parseMeasure($assoc['panjang_badan'] ?? $assoc['panjang_baju'] ?? $assoc['badan'] ?? null);
                $lengan = $this->parseMeasure($assoc['panjang_lengan'] ?? $assoc['lengan'] ?? null);

                if ($bahu === null || $dada === null || $pinggang === null || $badan === null || $lengan === null) {
                    $skipped++;
                    continue;
                }

                $nip = ($assoc['nip_id'] ?? $assoc['nip'] ?? '') ?: null;
                $catatan = ($assoc['catatan_khusus'] ?? $assoc['catatan'] ?? '') ?: null;
                $isCustom = in_array(strtolower($assoc['is_custom'] ?? $assoc['custom'] ?? '0'), ['1', 'ya', 'yes', 'true'], true)
                    || $catatan !== null;

                $payload = [
                    'detail_pesanan_id' => (int) $validated['detail_pesanan_id'],
                    'nama_pemakai' => mb_substr($nama, 0, 150),
                    'nip_id' => $nip ? mb_substr($nip, 0, 50) : null,
                    'jenis_kelamin' => $gender,
                    'lingkar_bahu' => $bahu,
                    'lebar_dada' => $dada,
                    'lingkar_pinggang' => $pinggang,
                    'panjang_badan' => $badan,
                    'panjang_lengan' => $lengan,
                    'is_custom' => $isCustom,
                    'status_fitting' => 'lengkap',
                    'catatan_khusus' => $catatan,
                ];

                if ($updateExisting) {
                    $matchKey = $nip
                        ? ['detail_pesanan_id' => $payload['detail_pesanan_id'], 'nip_id' => $nip]
                        : ['detail_pesanan_id' => $payload['detail_pesanan_id'], 'nama_pemakai' => $payload['nama_pemakai']];

                    DataPengukuran::updateOrCreate($matchKey, $payload);
                } else {
                    DataPengukuran::create($payload);
                }

                $imported++;
            }
        });

        fclose($handle);

        $msg = "Impor selesai: {$imported} data pengukuran berhasil diproses.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} baris dilewati karena data tidak lengkap/valid).";
        }

        return redirect()
            ->route('pengukuran.index', ['detail_pesanan_id' => $validated['detail_pesanan_id']])
            ->with('success', $msg);
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'nama_pemakai',
                'nip_id',
                'jenis_kelamin',
                'lingkar_bahu',
                'lebar_dada',
                'lingkar_pinggang',
                'panjang_badan',
                'panjang_lengan',
                'is_custom',
                'catatan_khusus',
            ]);

            fputcsv($handle, [
                'Hendra Setiawan',
                '198503122008011002',
                'laki_laki',
                '46.0',
                '104.0',
                '88.0',
                '74.0',
                '61.0',
                '0',
                '',
            ]);

            fputcsv($handle, [
                'Siti Aisyah Maharani',
                '199704112022032011',
                'perempuan',
                '37.5',
                '86.0',
                '68.0',
                '72.0',
                '59.0',
                '1',
                'Panjang lengan +4cm model manset kancing 2',
            ]);

            fclose($handle);
        }, 'template-import-pengukuran-cv-prasty-mandiri.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'pesanan_id' => trim((string) $request->query('pesanan_id', '')),
            'detail_pesanan_id' => trim((string) $request->query('detail_pesanan_id', '')),
            'pelanggan_id' => trim((string) $request->query('pelanggan_id', '')),
            'jenis_kelamin' => trim((string) $request->query('jenis_kelamin', '')),
            'status_fitting' => trim((string) $request->query('status_fitting', '')),
        ];

        $query = DataPengukuran::query()
            ->with(['detailPesanan.pesanan.pelanggan']);

        $this->applyFilters($query, $filters);

        $rows = $query->orderBy('detail_pesanan_id')->orderBy('nama_pemakai')->get();
        $filename = 'data-pengukuran-antropometri-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Pesanan',
                'Instansi',
                'Item Busana',
                'Nama Pemakai',
                'NIP / ID',
                'Jenis Kelamin',
                'Lebar Bahu (cm)',
                'Lingkar Dada (cm)',
                'Lingkar Pinggang (cm)',
                'Panjang Badan (cm)',
                'Panjang Lengan (cm)',
                'Kategori Size',
                'Status Fitting',
                'Catatan Khusus',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->detailPesanan?->pesanan?->kode_pesanan ?? '-',
                    $row->detailPesanan?->pesanan?->pelanggan?->nama_instansi ?? '-',
                    $row->detailPesanan?->nama_item ?? '-',
                    $row->nama_pemakai,
                    $row->nip_id ?? '-',
                    $row->gender_singkat,
                    $row->lingkar_bahu ?? '-',
                    $row->lebar_dada ?? '-',
                    $row->lingkar_pinggang ?? '-',
                    $row->panjang_badan ?? '-',
                    $row->panjang_lengan ?? '-',
                    $row->kategori_size_label,
                    $row->status_fitting === 'lengkap' ? 'Lengkap' : 'Draf',
                    $row->catatan_khusus ?? '-',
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

        if (($filters['pesanan_id'] ?? '') !== '') {
            $pesananId = $filters['pesanan_id'];
            $query->whereHas('detailPesanan', function (Builder $dQuery) use ($pesananId) {
                $dQuery->where('pesanan_id', $pesananId);
            });
        }

        if ($filters['detail_pesanan_id'] !== '') {
            $query->where('detail_pesanan_id', $filters['detail_pesanan_id']);
        }

        if ($filters['pelanggan_id'] !== '') {
            $pelangganId = $filters['pelanggan_id'];
            $query->whereHas('detailPesanan.pesanan', function (Builder $pQuery) use ($pelangganId) {
                $pQuery->where('pelanggan_id', $pelangganId);
            });
        }

        if ($filters['jenis_kelamin'] !== '') {
            $query->gender($filters['jenis_kelamin']);
        }

        if ($filters['status_fitting'] !== '') {
            $query->statusFitting($filters['status_fitting']);
        }
    }

    private function parseMeasure(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $clean = str_replace(',', '.', trim($value));
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        $num = (float) $clean;
        return ($num >= 10 && $num <= 250) ? round($num, 2) : null;
    }
}
