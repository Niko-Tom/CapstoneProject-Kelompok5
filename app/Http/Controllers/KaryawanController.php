<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKaryawanRequest;
use App\Http\Requests\UpdateKaryawanRequest;
use App\Models\Karyawan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $bagian = (string) $request->query('bagian', '');
        $status = (string) $request->query('status', '');

        $query = Karyawan::query()->orderBy('nomor_identitas');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nomor_identitas', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        if ($bagian !== '') {
            $query->where('bagian', $bagian);
        }

        if (in_array($status, ['aktif', 'non-aktif'], true)) {
            $query->where('status', $status);
        }

        $karyawans = $query->paginate(6)->withQueryString();

        $totalTenagaKerja = Karyawan::count();
        $totalAktif = Karyawan::aktif()->count();
        $totalSewing = Karyawan::where('bagian', 'Penjahit')->count();
        $persenSewing = $totalTenagaKerja > 0
            ? round(($totalSewing / $totalTenagaKerja) * 100, 1)
            : 0;
        $persenAktif = $totalTenagaKerja > 0
            ? round(($totalAktif / $totalTenagaKerja) * 100, 1)
            : 0;

        $selectedKaryawan = $karyawans->first();
        if ($request->filled('detail')) {
            $found = $karyawans->firstWhere('id', (int) $request->query('detail'));
            if ($found) {
                $selectedKaryawan = $found;
            }
        }

        return view('karyawan.index', [
            'karyawans' => $karyawans,
            'selectedKaryawan' => $selectedKaryawan,
            'bagianOptions' => Karyawan::BAGIAN_OPTIONS,
            'nextKode' => Karyawan::generateNextCode(),
            'filters' => [
                'q' => $search,
                'bagian' => $bagian,
                'status' => $status,
            ],
            'stats' => [
                'total' => $totalTenagaKerja,
                'aktif' => $totalAktif,
                'sewing' => $totalSewing,
                'persen_sewing' => $persenSewing,
                'persen_aktif' => $persenAktif,
            ],
        ]);
    }

    public function store(StoreKaryawanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['nomor_identitas'] = Karyawan::generateNextCode();

        $karyawan = Karyawan::create($data);

        return redirect()
            ->route('karyawan.index')
            ->with('success', "Data karyawan {$karyawan->nama_lengkap} ({$karyawan->nomor_identitas}) berhasil ditambahkan.");
    }

    public function update(UpdateKaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $karyawan->update($request->validated());

        return redirect()
            ->route('karyawan.index')
            ->with('success', "Data karyawan {$karyawan->nama_lengkap} ({$karyawan->nomor_identitas}) berhasil diperbarui.");
    }

    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $nama = $karyawan->nama_lengkap;
        $kode = $karyawan->nomor_identitas;

        $targetCount = $karyawan->targetProduksis()->count();
        $gajiCount = $karyawan->penggajians()->count();
        if ($targetCount > 0 || $gajiCount > 0) {
            $alasan = [];
            if ($targetCount > 0) {
                $alasan[] = "{$targetCount} catatan target/produksi";
            }
            if ($gajiCount > 0) {
                $alasan[] = "{$gajiCount} riwayat slip gaji";
            }
            return redirect()
                ->route('karyawan.index')
                ->with('error', "Karyawan {$nama} ({$kode}) tidak dapat dihapus karena masih memiliki " . implode(' dan ', $alasan) . '. Nonaktifkan status karyawan jika sudah tidak bekerja.');
        }

        $karyawan->delete();

        return redirect()
            ->route('karyawan.index')
            ->with('success', "Data karyawan {$nama} ({$kode}) berhasil dihapus.");
    }

    public function toggleStatus(Karyawan $karyawan): RedirectResponse
    {
        $newStatus = $karyawan->status === 'aktif' ? 'non-aktif' : 'aktif';
        $karyawan->update(['status' => $newStatus]);

        $label = $newStatus === 'aktif' ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('karyawan.index')
            ->with('success', "Status karyawan {$karyawan->nama_lengkap} ({$karyawan->nomor_identitas}) berhasil {$label}.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:karyawans,id'],
        ], [
            'ids.required' => 'Pilih minimal satu karyawan terlebih dahulu.',
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        if ($validated['action'] === 'activate') {
            Karyawan::whereIn('id', $ids)->update(['status' => 'aktif']);
            $message = "{$count} karyawan terpilih berhasil diaktifkan.";
        } elseif ($validated['action'] === 'deactivate') {
            Karyawan::whereIn('id', $ids)->update(['status' => 'non-aktif']);
            $message = "{$count} karyawan terpilih berhasil dinonaktifkan.";
        } else {
            $protectedIds = Karyawan::whereIn('id', $ids)
                ->where(function ($q) {
                    $q->whereHas('targetProduksis')
                        ->orWhereHas('penggajians');
                })
                ->pluck('id')
                ->all();

            $deletableIds = array_values(array_diff($ids, $protectedIds));

            if (count($deletableIds) === 0) {
                return redirect()
                    ->route('karyawan.index')
                    ->with('error', 'Karyawan terpilih tidak dapat dihapus karena seluruhnya masih memiliki catatan produksi atau riwayat penggajian.');
            }

            Karyawan::whereIn('id', $deletableIds)->delete();
            $deletedCount = count($deletableIds);
            $protectedCount = count($protectedIds);

            $message = $protectedCount > 0
                ? "{$deletedCount} karyawan berhasil dihapus, sedangkan {$protectedCount} karyawan dilewati karena masih memiliki catatan produksi/penggajian."
                : "{$deletedCount} karyawan terpilih berhasil dihapus.";
        }

        return redirect()
            ->route('karyawan.index')
            ->with('success', $message);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = Karyawan::query()->orderBy('nomor_identitas');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nomor_identitas', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        if ($bagian = (string) $request->query('bagian', '')) {
            $query->where('bagian', $bagian);
        }

        if (in_array($status = (string) $request->query('status', ''), ['aktif', 'non-aktif'], true)) {
            $query->where('status', $status);
        }

        $rows = $query->get();
        $filename = 'data-karyawan-cv-prasty-mandiri-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['ID Karyawan', 'Nama Lengkap', 'Nomor HP / WA', 'Bagian', 'Divisi', 'Tanggal Masuk', 'Status', 'Catatan Khusus']);

            foreach ($rows as $row) {
                fputcsv($output, [
                    $row->nomor_identitas,
                    $row->nama_lengkap,
                    $row->no_hp,
                    $row->bagian,
                    $row->sub_divisi,
                    $row->tanggal_masuk?->format('Y-m-d'),
                    $row->status === 'aktif' ? 'Aktif' : 'Non-Aktif',
                    $row->catatan_khusus ?? '-',
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
