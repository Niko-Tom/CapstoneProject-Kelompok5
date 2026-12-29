<?php

namespace App\Http\Requests;

use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\TargetProduksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBatchTargetProduksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'detail_pesanan_id' => ['required', 'integer', 'exists:detail_pesanans,id'],
            'tanggal_produksi' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.karyawan_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('karyawans', 'id')->where('status', 'aktif'),
            ],
            'entries.*.target_pcs' => ['required', 'integer', 'min:1', 'max:10000'],
            'entries.*.realisasi_target_pcs' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'entries.*.pcs_tambahan_lembur' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'entries.*.catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'detail_pesanan_id.required' => 'SPK / Model pakaian terkait wajib dipilih.',
            'detail_pesanan_id.exists' => 'Item pesanan yang dipilih tidak valid.',
            'tanggal_produksi.required' => 'Tanggal produksi wajib diisi.',
            'tanggal_produksi.date' => 'Format tanggal produksi tidak valid.',
            'entries.required' => 'Pilih minimal satu karyawan untuk mencatat produksi.',
            'entries.min' => 'Pilih minimal satu karyawan untuk mencatat produksi.',
            'entries.*.karyawan_id.required' => 'Karyawan wajib dipilih.',
            'entries.*.karyawan_id.distinct' => 'Terdapat karyawan ganda dalam daftar pilihan.',
            'entries.*.karyawan_id.exists' => 'Salah satu karyawan tidak ditemukan atau berstatus non-aktif.',
            'entries.*.target_pcs.required' => 'Target harian wajib diisi untuk setiap karyawan yang dipilih.',
            'entries.*.target_pcs.min' => 'Target harian minimal 1 pcs per karyawan.',
            'entries.*.realisasi_target_pcs.min' => 'Hasil normal tidak boleh kurang dari 0.',
            'entries.*.pcs_tambahan_lembur.min' => 'Hasil ekstra/lembur tidak boleh kurang dari 0.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $detailId = (int) $this->input('detail_pesanan_id');
            $tanggal = (string) $this->input('tanggal_produksi');
            $entries = $this->input('entries', []);

            $detail = DetailPesanan::with('pesanan')->find($detailId);
            if (! $detail || ! $detail->pesanan || in_array($detail->pesanan->status_pesanan, ['dibatalkan', 'selesai', 'dikirim'], true)) {
                $v->errors()->add(
                    'detail_pesanan_id',
                    'Target produksi baru hanya dapat ditetapkan untuk pesanan aktif (belum selesai, dikirim, atau dibatalkan).'
                );

                return;
            }

            $karyawanIds = collect($entries)->pluck('karyawan_id')->map(fn ($id) => (int) $id)->unique()->all();
            $karyawansById = Karyawan::whereIn('id', $karyawanIds)->get()->keyBy('id');

            // Cek duplikasi karyawan + SPK + tanggal yang sudah tercatat di database
            $existingKaryawanIds = TargetProduksi::query()
                ->where('detail_pesanan_id', $detailId)
                ->whereDate('tanggal_produksi', $tanggal)
                ->whereIn('karyawan_id', $karyawanIds)
                ->pluck('karyawan_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $targetSumByBagian = [];
            $totalSumByBagian = [];

            foreach ($entries as $idx => $entry) {
                $kryId = (int) ($entry['karyawan_id'] ?? 0);
                $karyawan = $karyawansById->get($kryId);
                $nama = $karyawan?->nama_lengkap ?? "Karyawan #{$kryId}";
                $bagian = $karyawan?->bagian;

                if (in_array($kryId, $existingKaryawanIds, true)) {
                    $v->errors()->add(
                        "entries.{$idx}.karyawan_id",
                        "{$nama} sudah memiliki catatan produksi pada SPK & tanggal yang sama. Silakan edit catatan yang sudah ada."
                    );
                    continue;
                }

                $targetPcs = max(0, (int) ($entry['target_pcs'] ?? 0));
                $normal = max(0, (int) ($entry['realisasi_target_pcs'] ?? 0));
                $lembur = max(0, (int) ($entry['pcs_tambahan_lembur'] ?? 0));
                $totalInput = $normal + $lembur;

                if ($normal > $targetPcs) {
                    $v->errors()->add(
                        "entries.{$idx}.realisasi_target_pcs",
                        "{$nama}: Hasil normal ({$normal} Pcs) tidak boleh melebihi target harian ({$targetPcs} Pcs). Kelebihannya catat di kolom Hasil Ekstra / Lembur."
                    );
                }

                if ($bagian) {
                    $targetSumByBagian[$bagian] = ($targetSumByBagian[$bagian] ?? 0) + $targetPcs;
                    $totalSumByBagian[$bagian] = ($totalSumByBagian[$bagian] ?? 0) + $totalInput;
                }
            }

            // Validasi sisa kuota gabungan per divisi (krusial jika >= 2 karyawan di 1 divisi dipilih bersamaan)
            foreach ($targetSumByBagian as $bagian => $sumTarget) {
                $sisaKuota = TargetProduksi::sisaKuotaDetail($detailId, $bagian);
                $sumTotal = $totalSumByBagian[$bagian] ?? 0;

                if ($sumTarget > $sisaKuota) {
                    $v->errors()->add(
                        'entries',
                        "Total target harian gabungan divisi {$bagian} ({$sumTarget} Pcs) melebihi sisa kuota {$bagian} pada item pesanan ini ({$sisaKuota} Pcs)."
                    );
                }

                if ($sumTotal > 0 && $sumTotal > $sisaKuota) {
                    $v->errors()->add(
                        'entries',
                        "Total hasil produksi gabungan divisi {$bagian} ({$sumTotal} Pcs) melebihi sisa kuota {$bagian} pada item pesanan ini ({$sisaKuota} Pcs)."
                    );
                }
            }
        });
    }
}
