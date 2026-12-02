<?php

namespace App\Http\Requests;

use App\Models\Karyawan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateKaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $noHp = trim((string) $this->input('no_hp', ''));
        if ($noHp !== '' && ! str_starts_with($noHp, '0') && ! str_starts_with($noHp, '+') && str_starts_with($noHp, '8')) {
            $noHp = '0' . $noHp;
        }

        $this->merge([
            'nama_lengkap' => trim((string) $this->input('nama_lengkap', '')),
            'no_hp' => $noHp,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'bagian' => ['required', 'string', Rule::in(array_keys(Karyawan::BAGIAN_OPTIONS))],
            'tanggal_masuk' => ['required', 'date'],
            'status' => ['required', Rule::in(['aktif', 'non-aktif'])],
            'catatan_khusus' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $noHp = (string) $this->input('no_hp', '');
                if ($noHp !== '' && ! $validator->errors()->has('no_hp')) {
                    $digits = preg_replace('/\D/', '', $noHp);
                    $length = strlen((string) $digits);
                    if ($length < 11 || $length >= 14) {
                        $validator->errors()->add(
                            'no_hp',
                            'Nomor telepon / WhatsApp harus terdiri dari 11 hingga 13 digit angka.'
                        );
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap karyawan wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'no_hp.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'no_hp.max' => 'Nomor telepon maksimal 20 karakter.',
            'no_hp.regex' => 'Nomor telepon hanya boleh berisi angka (boleh disertai tanda + atau -).',
            'bagian.required' => 'Bagian / divisi kerja wajib dipilih.',
            'bagian.in' => 'Bagian / divisi kerja yang dipilih tidak valid.',
            'tanggal_masuk.required' => 'Tanggal mulai bekerja wajib diisi.',
            'tanggal_masuk.date' => 'Format tanggal mulai bekerja tidak valid.',
            'status.required' => 'Status kepegawaian wajib dipilih.',
            'status.in' => 'Status kepegawaian harus Aktif atau Non-Aktif.',
        ];
    }
}
