<?php

namespace App\Http\Requests;

use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreKategoriProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $kode = strtoupper(trim((string) $this->input('kode_kategori', '')));
        $nama = preg_replace('/\s+/', ' ', trim((string) $this->input('nama_kategori', '')));

        $this->merge([
            'kode_kategori' => $kode !== '' ? $kode : null,
            'nama_kategori' => (string) $nama,
            'deskripsi' => trim((string) $this->input('deskripsi', '')) ?: null,
            'urutan_tampil' => $this->filled('urutan_tampil') ? (int) $this->input('urutan_tampil') : 0,
            'status_aktif' => $this->input('status_aktif', 'aktif'),
        ]);
    }

    public function rules(): array
    {
        return [
            'kode_kategori' => ['nullable', 'string', 'max:20', Rule::unique('kategori_produks', 'kode_kategori')],
            'nama_kategori' => ['required', 'string', 'max:80'],
            'jenis_item' => ['required', Rule::in(array_keys(KatalogProduk::JENIS_OPTIONS))],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'urutan_tampil' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status_aktif' => ['required', Rule::in(['aktif', 'non-aktif'])],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_kategori.unique' => 'Kode kategori sudah digunakan. Kosongkan agar dibuat otomatis.',
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 80 karakter.',
            'jenis_item.required' => 'Jenis item kategori wajib dipilih.',
            'jenis_item.in' => 'Jenis item kategori tidak valid.',
            'status_aktif.in' => 'Status kategori harus Aktif atau Non-Aktif.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->has('nama_kategori')) {
                return;
            }

            $nama = (string) $this->input('nama_kategori', '');
            if (KategoriProduk::existsDuplicateName($nama)) {
                $v->errors()->add(
                    'nama_kategori',
                    "Kategori dengan nama \"{$nama}\" sudah terdaftar. Gunakan nama lain."
                );
            }
        });
    }
}
