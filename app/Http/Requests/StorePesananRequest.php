<?php

namespace App\Http\Requests;

use App\Models\DetailPesanan;
use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pelanggan_id' => [
                'required',
                'integer',
                Rule::exists('pelanggans', 'id')->where('status_aktif', 'aktif'),
            ],
            'tanggal_pesanan' => ['required', 'date'],
            'deadline_produksi' => ['required', 'date', 'after_or_equal:tanggal_pesanan'],
            'metode_penyerahan' => ['required', Rule::in(array_keys(Pesanan::METODE_PENYERAHAN_OPTIONS))],
            'alamat_pengiriman' => ['nullable', 'string', 'max:1000'],
            'status_pesanan' => ['nullable', Rule::in(['pending', 'dalam_proses'])],
            'catatan' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.katalog_produk_id' => [
                'required',
                'integer',
                Rule::exists('katalog_produks', 'id')
                    ->where('status_aktif', 'aktif')
                    ->where('jenis_item', 'produk'),
            ],
            'items.*.nama_item' => ['required', 'string', 'max:150'],
            'items.*.bahan_kain' => ['nullable', 'string', 'max:120'],
            'items.*.kategori_jahit' => ['nullable', 'string', 'max:80'],
            'items.*.metode_ukur' => ['required', Rule::in(array_keys(DetailPesanan::METODE_UKUR_OPTIONS))],
            'items.*.qty_s' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_m' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_l' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_xl' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_xxl' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_custom' => ['nullable', 'integer', 'min:0'],
            'items.*.jumlah_pesanan' => ['required', 'integer', 'min:1'],
            'items.*.tarif_borongan_pokok' => ['required', 'numeric', 'min:0'],
            'items.*.tarif_bonus_lembur' => ['required', 'numeric', 'min:0'],
            'items.*.catatan_item' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $items = $this->input('items', []);
            if (! is_array($items)) {
                return;
            }

            foreach ($items as $index => $item) {
                $metode = $item['metode_ukur'] ?? 'size_matrix';
                $qty = $metode === 'size_matrix'
                    ? (int) ($item['qty_s'] ?? 0)
                        + (int) ($item['qty_m'] ?? 0)
                        + (int) ($item['qty_l'] ?? 0)
                        + (int) ($item['qty_xl'] ?? 0)
                        + (int) ($item['qty_xxl'] ?? 0)
                        + (int) ($item['qty_custom'] ?? 0)
                    : (int) ($item['jumlah_pesanan'] ?? 0);

                if ($qty < DetailPesanan::MIN_ORDER_PCS) {
                    $num = $index + 1;
                    $validator->errors()->add(
                        "items.{$index}.jumlah_pesanan",
                        "Item #{$num} minimal harus berjumlah " . DetailPesanan::MIN_ORDER_PCS . ' pcs (1 lusin).'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'pelanggan_id.required' => 'Instansi pemesan wajib dipilih.',
            'pelanggan_id.exists' => 'Data instansi pemesan tidak valid.',
            'tanggal_pesanan.required' => 'Tanggal masuk pesanan wajib diisi.',
            'deadline_produksi.required' => 'Tenggat selesai produksi wajib diisi.',
            'deadline_produksi.after_or_equal' => 'Tenggat selesai tidak boleh lebih awal dari tanggal masuk pesanan.',
            'items.required' => 'Minimal harus ada 1 item busana dalam pesanan.',
            'items.min' => 'Minimal harus ada 1 item busana dalam pesanan.',
            'items.*.katalog_produk_id.required' => 'Produk katalog wajib dipilih pada setiap item.',
            'items.*.nama_item.required' => 'Nama item busana wajib diisi.',
            'items.*.tarif_borongan_pokok.required' => 'Tarif borongan pokok wajib diisi.',
            'items.*.tarif_bonus_lembur.required' => 'Tarif bonus lembur wajib diisi.',
        ];
    }
}