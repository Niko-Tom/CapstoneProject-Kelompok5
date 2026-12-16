<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePelangganRequest;
use App\Http\Requests\UpdatePelangganRequest;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', '');
        $status = (string) $request->query('status', '');

        $query = Pelanggan::query()
            ->with(['pesanans' => fn ($q) => $q->with('detailPesanans')->latest('tanggal_pesanan')->latest('id')])
            ->search($search)
            ->kategori($kategori)
            ->orderBy('kode_instansi');

        if (in_array($status, ['aktif', 'non-aktif'], true)) {
            $query->where('status_aktif', $status);
        }

        $pelanggans = $query->paginate(5)->withQueryString();

        $totalMitra = Pelanggan::count();
        $totalAktif = Pelanggan::aktif()->count();
        $totalAnggota = (int) Pelanggan::sum('estimasi_anggota');

        $countDinas = Pelanggan::where('kategori', 'Dinas / Pemda')->count();
        $countSwasta = Pelanggan::where('kategori', 'Swasta')->count();
        $countPendidikan = Pelanggan::where('kategori', 'Pendidikan')->count();
        $countLainnya = Pelanggan::where('kategori', 'Lainnya')->count();

        $persenDinas = $totalMitra > 0 ? round(($countDinas / $totalMitra) * 100) : 0;
        $persenSwasta = $totalMitra > 0 ? round(($countSwasta / $totalMitra) * 100) : 0;
        $persenPendidikan = $totalMitra > 0 ? round(($countPendidikan / $totalMitra) * 100) : 0;
        $persenLainnya = $totalMitra > 0 ? max(0, 100 - $persenDinas - $persenSwasta - $persenPendidikan) : 0;

        $kategoriMap = [
            'Dinas & Pemda' => $countDinas,
            'Korporasi Swasta' => $countSwasta,
            'Institusi Pendidikan' => $countPendidikan,
            'Kategori Lainnya' => $countLainnya,
        ];
        arsort($kategoriMap);
        $dominanLabel = array_key_first($kategoriMap) ?? 'Dinas & Pemda';
        $dominanCount = $kategoriMap[$dominanLabel] ?? 0;
        $dominanPersen = $totalMitra > 0 ? round(($dominanCount / $totalMitra) * 100) : 0;

        return view('pelanggan.index', [
            'pelanggans' => $pelanggans,
            'kategoriOptions' => Pelanggan::KATEGORI_OPTIONS,
            'nextKode' => Pelanggan::generateNextCode(),
            'filters' => [
                'q' => $search,
                'kategori' => $kategori,
                'status' => $status,
            ],
            'stats' => [
                'total' => $totalMitra,
                'aktif' => $totalAktif,
                'total_anggota' => $totalAnggota,
                'dinas' => $countDinas,
                'swasta' => $countSwasta,
                'pendidikan' => $countPendidikan,
                'lainnya' => $countLainnya,
                'persen_dinas' => $persenDinas,
                'persen_swasta' => $persenSwasta,
                'persen_pendidikan' => $persenPendidikan,
                'persen_lainnya' => $persenLainnya,
                'dominan_label' => $dominanLabel,
                'dominan_persen' => $dominanPersen,
            ],
        ]);
    }

    public function store(StorePelangganRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['kode_instansi'] = Pelanggan::generateNextCode();

        $pelanggan = Pelanggan::create($data);

        return redirect()
            ->route('pelanggan.index')
            ->with('success', "Data instansi {$pelanggan->nama_instansi} ({$pelanggan->kode_instansi}) berhasil ditambahkan.");
    }

    public function update(UpdatePelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $pelanggan->update($request->validated());

        return redirect()
            ->route('pelanggan.index')
            ->with('success', "Data instansi {$pelanggan->nama_instansi} ({$pelanggan->kode_instansi}) berhasil diperbarui.");
    }

    public function destroy(Pelanggan $pelanggan): RedirectResponse
    {
        $nama = $pelanggan->nama_instansi;
        $kode = $pelanggan->kode_instansi;

        $orderCount = $pelanggan->pesanans()->count();
        if ($orderCount > 0) {
            return redirect()
                ->route('pelanggan.index')
                ->with('error', "Instansi {$nama} ({$kode}) tidak dapat dihapus karena masih memiliki {$orderCount} pesanan tercatat. Nonaktifkan status instansi jika sudah tidak aktif bermitra.");
        }

        $pelanggan->delete();

        return redirect()
            ->route('pelanggan.index')
            ->with('success', "Data instansi {$nama} ({$kode}) berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pelanggans,id'],
        ], [
            'ids.required' => 'Pilih minimal satu instansi terlebih dahulu.',
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        if ($validated['action'] === 'activate') {
            Pelanggan::whereIn('id', $ids)->update(['status_aktif' => 'aktif']);
            $message = "{$count} instansi terpilih berhasil diaktifkan.";
        } elseif ($validated['action'] === 'deactivate') {
            Pelanggan::whereIn('id', $ids)->update(['status_aktif' => 'non-aktif']);
            $message = "{$count} instansi terpilih berhasil dinonaktifkan.";
        } else {
            $protectedIds = Pelanggan::whereIn('id', $ids)
                ->whereHas('pesanans')
                ->pluck('id')
                ->all();

            $deletableIds = array_values(array_diff($ids, $protectedIds));

            if (count($deletableIds) === 0) {
                return redirect()
                    ->route('pelanggan.index')
                    ->with('error', 'Instansi terpilih tidak dapat dihapus karena seluruhnya masih memiliki riwayat pesanan tercatat.');
            }

            Pelanggan::whereIn('id', $deletableIds)->delete();
            $deletedCount = count($deletableIds);
            $protectedCount = count($protectedIds);

            $message = $protectedCount > 0
                ? "{$deletedCount} instansi berhasil dihapus, sedangkan {$protectedCount} instansi dilewati karena masih memiliki riwayat pesanan."
                : "{$deletedCount} instansi terpilih berhasil dihapus.";
        }

        return redirect()
            ->route('pelanggan.index')
            ->with('success', $message);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $nama = trim((string) $request->query('nama', ''));
        $ignoreId = $request->filled('ignore_id') ? (int) $request->query('ignore_id') : null;

        if ($nama === '') {
            return response()->json(['duplicate' => false]);
        }

        $isDuplicate = Pelanggan::existsDuplicateName($nama, $ignoreId);

        return response()->json([
            'duplicate' => $isDuplicate,
            'message' => $isDuplicate
                ? "Peringatan: Instansi dengan nama \"{$nama}\" sudah terdaftar di sistem."
                : null,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = Pelanggan::query()
            ->search($request->query('q'))
            ->kategori($request->query('kategori'))
            ->orderBy('kode_instansi');

        if (in_array($status = (string) $request->query('status', ''), ['aktif', 'non-aktif'], true)) {
            $query->where('status_aktif', $status);
        }

        $rows = $query->get();
        $filename = 'data-pelanggan-cv-prasty-mandiri-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Kode Instansi', 'Nama Instansi', 'Kategori', 'NPWP', 'Wilayah', 'Alamat', 'Kontak PIC', 'Jabatan PIC', 'No HP / WA', 'Email', 'Estimasi Anggota', 'Status', 'Catatan Khusus']);

            foreach ($rows as $row) {
                fputcsv($output, [
                    $row->kode_instansi,
                    $row->nama_instansi,
                    $row->kategori,
                    $row->npwp ?? '-',
                    $row->wilayah ?? '-',
                    $row->alamat,
                    $row->nama_kontak_person,
                    $row->jabatan_pic ?? '-',
                    $row->no_hp_wa,
                    $row->email ?? '-',
                    $row->estimasi_anggota,
                    $row->is_aktif ? 'Aktif' : 'Non-Aktif',
                    $row->catatan_khusus ?? '-',
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
