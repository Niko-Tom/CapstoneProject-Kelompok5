<?php

namespace App\Http\Requests;

use App\Models\DetailPesanan;
use App\Models\Karyawan;
use App\Models\TargetProduksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTargetProduksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'karyawan_id' => [
                'required',
                'integer',
                Rule::exists('karyawans', 'id')->where('status', 'aktif'),
            ],
            'detail_pesanan_id' => [
                'required',
                'integer',
                'exists:detail_pesanans,id',
            ],
            'tanggal_produksi' => ['required', 'date'],
            'target_pcs' => ['required', 'integer', 'min:1', 'max:10000'],
            'realisasi_target_pcs' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'pcs_tambahan_lembur' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'karyawan_id.required' => 'Karyawan wajib dipilih.',
            'karyawan_id.exists' => 'Karyawan tidak ditemukan atau berstatus non-aktif (ditolak otomatis oleh sistem).',
            'detail_pesanan_id.required' => 'SPK / Model pakaian terkait wajib dipilih.',
            'detail_pesanan_id.exists' => 'Item pesanan yang dipilih tidak valid.',
            'tanggal_produksi.required' => 'Tanggal produksi wajib diisi.',
            'tanggal_produksi.date' => 'Format tanggal produksi tidak valid.',
            'target_pcs.required' => 'Target produksi harian wajib diisi.',
            'target_pcs.integer' => 'Target produksi harus berupa bilangan bulat.',
            'target_pcs.min' => 'Target produksi harian minimal 1 pcs.',
            'realisasi_target_pcs.integer' => 'Hasil normal harus berupa bilangan bulat.',
            'realisasi_target_pcs.min' => 'Hasil normal tidak boleh kurang dari 0.',
            'pcs_tambahan_lembur.integer' => 'Hasil ekstra/lembur harus berupa bilangan bulat.',
            'pcs_tambahan_lembur.min' => 'Hasil ekstra/lembur tidak boleh kurang dari 0.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $detailId = (int) $this->input('detail_pesanan_id');
            $karyawanId = (int) $this->input('karyawan_id');
            $tanggal = (string) $this->input('tanggal_produksi');

            $detail = DetailPesanan::with('pesanan')->find($detailId);
            if (! $detail || ! $detail->pesanan || in_array($detail->pesanan->status_pesanan, ['dibatalkan', 'selesai', 'dikirim'], true)) {
                $v->errors()->add(
                    'detail_pesanan_id',
                    'Target produksi baru hanya dapat ditetapkan untuk pesanan aktif (belum selesai, dikirim, atau dibatalkan).'
                );
                return;
            }

            // Cegah duplikasi target untuk karyawan + item pesanan + tanggal yang sama
            $existsDuplicate = TargetProduksi::query()
                ->where('karyawan_id', $karyawanId)
                ->where('detail_pesanan_id', $detailId)
                ->whereDate('tanggal_produksi', $tanggal)
                ->exists();

            if ($existsDuplicate) {
                $v->errors()->add(
                    'karyawan_id',
                    'Karyawan ini sudah memiliki catatan target pada SPK & tanggal produksi yang sama. Silakan edit catatan yang sudah ada.'
                );
                return;
            }

            // Validasi batas target harian, hasil normal, & sisa kuota per divisi/bagian kerja (SRS F07/F08)
            $targetPcs = max(0, (int) $this->input('target_pcs', 0));
            $normal = max(0, (int) $this->input('realisasi_target_pcs', 0));
            $lembur = max(0, (int) $this->input('pcs_tambahan_lembur', 0));
            $totalInput = $normal + $lembur;

            $bagian = Karyawan::whereKey($karyawanId)->value('bagian');
            $sisaKuota = TargetProduksi::sisaKuotaDetail($detailId, $bagian);
            $bagianText = $bagian ? " bagian {$bagian}" : '';

            if ($targetPcs > $sisaKuota) {
                $v->errors()->add(
                    'target_pcs',
                    "Target harian ({$targetPcs} Pcs) melebihi sisa kuota{$bagianText} pada item pesanan ini ({$sisaKuota} Pcs)."
                );
            }

            if ($normal > $targetPcs) {
                $v->errors()->add(
                    'realisasi_target_pcs',
                    "Hasil normal ({$normal} Pcs) tidak boleh melebihi target harian ({$targetPcs} Pcs). Kelebihan hasil silakan dicatat pada kolom Hasil Ekstra / Lembur."
                );
            }

            if ($totalInput > 0 && $totalInput > $sisaKuota) {
                $v->errors()->add(
                    'realisasi_target_pcs',
                    "Total hasil produksi ({$totalInput} Pcs) melebihi sisa kuota{$bagianText} pada item pesanan ini ({$sisaKuota} Pcs)."
                );
            }
        });
    }
}
