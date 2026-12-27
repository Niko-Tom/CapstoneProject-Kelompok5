<?php

namespace App\Http\Requests;

use App\Models\Penggajian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GeneratePenggajianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'tanggal_penggajian' => ['required', 'date'],
            'karyawan_id' => ['nullable', 'integer', 'exists:karyawans,id'],
            'metode_pembayaran' => ['nullable', 'string', Rule::in(array_keys(Penggajian::METODE_PEMBAYARAN_OPTIONS))],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'periode_mulai.required' => 'Tanggal mulai periode wajib diisi.',
            'periode_selesai.required' => 'Tanggal selesai periode wajib diisi.',
            'periode_selesai.after_or_equal' => 'Tanggal selesai periode tidak boleh lebih awal dari tanggal mulai.',
            'tanggal_penggajian.required' => 'Tanggal penggajian wajib diisi.',
            'karyawan_id.exists' => 'Karyawan yang dipilih tidak ditemukan.',
            'metode_pembayaran.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ];
    }
}
