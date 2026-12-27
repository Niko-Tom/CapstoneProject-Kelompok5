<?php

namespace App\Http\Requests;

use App\Models\KatalogProduk;
use App\Models\KategoriProduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateKategoriProdukRequest extends FormRequest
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
            'kode_kategori' => $kode,
            'nama_kategori' => (string) $nama,
            'deskripsi' => trim((string) $this->input('deskripsi', '')) ?: null,
            'urutan_tampil' => $this->filled('urutan_tampil') ? (int) $this->input('urutan_tampil') : 0,
            'status_aktif' => $this->input('status_aktif', 'aktif'),
        ]);
    }

    public function rules(): array
    {
        /** @var KategoriProduk|null $kategori */
        $kategori = $this->route('kategori_produk');

        return [
            'kode_kategori' => [
                'required',
                'string',
                'max:20',
                Rule::unique('kategori_produks', 'kode_kategori')->ignore($kategori?->id),
            ],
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
            'kode_kategori.required' => 'Kode kategori wajib diisi.',
            'kode_kategori.unique' => 'Kode kategori sudah digunakan oleh kategori lain.',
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
            /** @var KategoriProduk|null $kategori */
            $kategori = $this->route('kategori_produk');

            if (! $v->errors()->has('nama_kategori')) {
                $nama = (string) $this->input('nama_kategori', '');
                if (KategoriProduk::existsDuplicateName($nama, $kategori?->id)) {
                    $v->errors()->add(
                        'nama_kategori',
                        "Kategori dengan nama \"{$nama}\" sudah digunakan oleh kategori lain."
                    );
                }
            }

            if (
                $kategori
                && ! $v->errors()->has('jenis_item')
                && $this->input('jenis_item') !== $kategori->jenis_item
                && $kategori->katalogProduks()->exists()
            ) {
                $jumlah = $kategori->katalogProduks()->count();
                $v->errors()->add(
                    'jenis_item',
                    "Jenis item kategori tidak dapat diubah karena masih digunakan oleh {$jumlah} item katalog."
                );
            }
        });
    }
}
