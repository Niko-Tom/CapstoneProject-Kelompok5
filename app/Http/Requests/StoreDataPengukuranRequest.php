<?php

namespace App\Http\Requests;

use App\Models\DataPengukuran;
use App\Models\DetailPesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDataPengukuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_pemakai' => trim((string) $this->input('nama_pemakai', '')),
            'nip_id' => trim((string) $this->input('nip_id', '')) ?: null,
            'is_custom' => $this->boolean('is_custom', false),
            'status_fitting' => $this->input('status_fitting', 'lengkap'),
            'catatan_khusus' => trim((string) $this->input('catatan_khusus', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $isLengkap = $this->input('status_fitting', 'lengkap') === 'lengkap';
        $measurePresence = $isLengkap ? 'required' : 'nullable';

        return [
            'detail_pesanan_id' => ['required', 'integer', 'exists:detail_pesanans,id'],
            'nama_pemakai' => ['required', 'string', 'max:150'],
            'nip_id' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['required', Rule::in(array_keys(DataPengukuran::GENDER_OPTIONS))],
            'lingkar_bahu' => [$measurePresence, 'numeric', 'min:10', 'max:150'],
            'lebar_dada' => [$measurePresence, 'numeric', 'min:30', 'max:250'],
            'lingkar_pinggang' => [$measurePresence, 'numeric', 'min:30', 'max:250'],
            'panjang_badan' => [$measurePresence, 'numeric', 'min:20', 'max:200'],
            'panjang_lengan' => [$measurePresence, 'numeric', 'min:10', 'max:150'],
            'is_custom' => ['required', 'boolean'],
            'status_fitting' => ['required', Rule::in(array_keys(DataPengukuran::STATUS_FITTING_OPTIONS))],
            'catatan_khusus' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $detailId = $this->input('detail_pesanan_id');
                if (! $detailId || $validator->errors()->has('detail_pesanan_id')) {
                    return;
                }

                $validOrder = DetailPesanan::whereKey($detailId)
                    ->whereHas('pesanan', fn ($q) => $q->where('status_pesanan', '!=', 'dibatalkan'))
                    ->exists();

                if (! $validOrder) {
                    $validator->errors()->add(
                        'detail_pesanan_id',
                        'Item pesanan terkait tidak ditemukan atau pesanan sudah dibatalkan.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'detail_pesanan_id.required' => 'Instansi & SPK / item pesanan terkait wajib dipilih.',
            'detail_pesanan_id.exists' => 'Item pesanan yang dipilih tidak valid.',
            'nama_pemakai.required' => 'Nama lengkap pegawai / pemakai wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'lingkar_bahu.required' => 'Lebar bahu (cm) wajib diisi untuk status lengkap.',
            'lebar_dada.required' => 'Lingkar dada (cm) wajib diisi untuk status lengkap.',
            'lingkar_pinggang.required' => 'Lingkar pinggang (cm) wajib diisi untuk status lengkap.',
            'panjang_badan.required' => 'Panjang badan (cm) wajib diisi untuk status lengkap.',
            'panjang_lengan.required' => 'Panjang lengan (cm) wajib diisi untuk status lengkap.',
            '*.numeric' => 'Nilai ukuran tubuh harus berupa angka dalam satuan cm.',
            'lingkar_bahu.min' => 'Lebar bahu minimal 10 cm.',
            'lebar_dada.min' => 'Lingkar dada minimal 30 cm.',
            'lingkar_pinggang.min' => 'Lingkar pinggang minimal 30 cm.',
            'panjang_badan.min' => 'Panjang badan minimal 20 cm.',
            'panjang_lengan.min' => 'Panjang lengan minimal 10 cm.',
        ];
    }
}
