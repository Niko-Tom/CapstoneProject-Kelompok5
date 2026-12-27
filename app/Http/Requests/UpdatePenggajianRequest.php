<?php

namespace App\Http\Requests;

use App\Models\Penggajian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenggajianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_penggajian' => ['required', 'date'],
            'potongan' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'metode_pembayaran' => ['nullable', 'string', Rule::in(array_keys(Penggajian::METODE_PEMBAYARAN_OPTIONS))],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_penggajian.required' => 'Tanggal penggajian wajib diisi.',
            'potongan.numeric' => 'Nominal potongan harus berupa angka.',
            'potongan.min' => 'Nominal potongan tidak boleh bernilai negatif.',
            'metode_pembayaran.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ];
    }
}
