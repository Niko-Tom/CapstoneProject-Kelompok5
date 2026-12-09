<?php

namespace App\Http\Requests;

use App\Models\KatalogProduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKatalogProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_produk' => strtoupper(trim((string) $this->input('kode_produk', ''))),
            'nama_produk' => trim((string) $this->input('nama_produk', '')),
            'label_seri' => trim((string) $this->input('label_seri', '')) ?: null,
            'badge_unggulan' => trim((string) $this->input('badge_unggulan', '')) ?: null,
            'deskripsi_spesifikasi' => trim((string) $this->input('deskripsi_spesifikasi', '')),
            'rekomendasi_bahan' => trim((string) $this->input('rekomendasi_bahan', '')) ?: null,
            'karakteristik_fisik' => trim((string) $this->input('karakteristik_fisik', '')) ?: null,
            'cocok_untuk' => trim((string) $this->input('cocok_untuk', '')) ?: null,
            'opsi_kustomisasi' => trim((string) $this->input('opsi_kustomisasi', '')) ?: null,
            'urutan_tampil' => $this->filled('urutan_tampil') ? (int) $this->input('urutan_tampil') : 0,
            'tampil_publik' => $this->boolean('tampil_publik', false),
            'status_aktif' => $this->input('status_aktif', 'aktif'),
        ]);
    }

    public function rules(): array
    {
        /** @var KatalogProduk|null $produk */
        $produk = $this->route('katalog_produk');

        return [
            'kode_produk' => [
                'required',
                'string',
                'max:30',
                Rule::unique('katalog_produks', 'kode_produk')->ignore($produk?->id),
            ],
            'jenis_item' => ['required', Rule::in(array_keys(KatalogProduk::JENIS_OPTIONS))],
            'kategori' => ['required', Rule::in(array_keys(KatalogProduk::KATEGORI_OPTIONS))],
            'nama_produk' => ['required', 'string', 'max:120'],
            'label_seri' => ['nullable', 'string', 'max:80'],
            'badge_unggulan' => ['nullable', 'string', 'max:80'],
            'deskripsi_spesifikasi' => ['required', 'string', 'max:3000'],
            'rekomendasi_bahan' => ['nullable', 'string', 'max:1000'],
            'karakteristik_fisik' => ['nullable', 'string', 'max:1000'],
            'cocok_untuk' => ['nullable', 'string', 'max:1000'],
            'opsi_kustomisasi' => ['nullable', 'string', 'max:1000'],
            'harga_mulai_dari' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'min_order_pcs' => ['required', 'integer', 'min:12', 'max:100000'],
            'urutan_tampil' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'tampil_publik' => ['required', 'boolean'],
            'status_aktif' => ['required', Rule::in(['aktif', 'non-aktif'])],
            'foto_produk' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_produk.required' => 'Kode produk wajib diisi.',
            'kode_produk.unique' => 'Kode produk sudah digunakan oleh item katalog lain.',
            'kode_produk.max' => 'Kode produk maksimal 30 karakter.',
            'jenis_item.required' => 'Jenis item katalog wajib dipilih.',
            'jenis_item.in' => 'Jenis item katalog tidak valid.',
            'kategori.required' => 'Kategori produk wajib dipilih.',
            'kategori.in' => 'Kategori produk yang dipilih tidak valid.',
            'nama_produk.required' => 'Nama produk atau material wajib diisi.',
            'nama_produk.max' => 'Nama produk maksimal 120 karakter.',
            'deskripsi_spesifikasi.required' => 'Deskripsi & spesifikasi teknis wajib diisi.',
            'harga_mulai_dari.required' => 'Harga mulai dari wajib diisi.',
            'harga_mulai_dari.numeric' => 'Harga mulai dari harus berupa angka.',
            'harga_mulai_dari.min' => 'Harga mulai dari tidak boleh bernilai negatif.',
            'min_order_pcs.required' => 'Minimal order (pcs) wajib diisi.',
            'min_order_pcs.integer' => 'Minimal order harus berupa angka bulat.',
            'min_order_pcs.min' => 'Minimal order konveksi B2B adalah 12 pcs (1 lusin).',
            'status_aktif.in' => 'Status aktif harus bernilai Aktif atau Non-Aktif.',
            'foto_produk.image' => 'Berkas yang diunggah harus berupa gambar.',
            'foto_produk.mimes' => 'Format foto produk harus JPG, JPEG, PNG, atau WEBP.',
            'foto_produk.max' => 'Ukuran foto produk maksimal 2 MB.',
        ];
    }
}
