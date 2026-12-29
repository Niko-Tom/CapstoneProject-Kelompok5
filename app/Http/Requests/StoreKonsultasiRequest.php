<?php

namespace App\Http\Requests;

use App\Models\DetailPesanan;
use Illuminate\Foundation\Http\FormRequest;

class StoreKonsultasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawWa = (string) $this->input('no_whatsapp', '');
        $digitsWa = preg_replace('/\D+/', '', $rawWa) ?? '';

        $this->merge([
            'nama_lengkap' => trim((string) $this->input('nama_lengkap', '')),
            'nama_instansi' => trim((string) $this->input('nama_instansi', '')),
            'no_whatsapp' => $digitsWa,
            'email' => trim((string) $this->input('email', '')),
            'kategori_produk' => trim((string) $this->input('kategori_produk', '')),
            'pesan_spesifikasi' => trim((string) $this->input('pesan_spesifikasi', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:100'],
            'nama_instansi' => ['required', 'string', 'min:2', 'max:150'],
            'no_whatsapp' => ['required', 'regex:/^[0-9]{11,13}$/'],
            'email' => ['required', 'email:rfc', 'max:120'],
            'kategori_produk' => ['required', 'string', 'max:100'],
            'estimasi_jumlah' => ['required', 'integer', 'min:' . DetailPesanan::MIN_ORDER_PCS, 'max:100000'],
            'pesan_spesifikasi' => ['required', 'string', 'min:15', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 karakter.',
            'nama_instansi.required' => 'Nama perusahaan atau instansi wajib diisi.',
            'no_whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'no_whatsapp.regex' => 'Nomor WhatsApp harus terdiri dari 11 hingga 13 digit angka (contoh: 081234567890).',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'kategori_produk.required' => 'Silakan pilih jenis kebutuhan garmen.',
            'estimasi_jumlah.required' => 'Estimasi jumlah kuantitas wajib diisi.',
            'estimasi_jumlah.integer' => 'Estimasi jumlah harus berupa angka bulat.',
            'estimasi_jumlah.min' => 'Minimal kuantitas pesanan B2B adalah ' . DetailPesanan::MIN_ORDER_PCS . ' pcs (1 lusin).',
            'pesan_spesifikasi.required' => 'Pesan dan rincian spesifikasi wajib diisi.',
            'pesan_spesifikasi.min' => 'Mohon jelaskan spesifikasi minimal 15 karakter agar tim kami dapat memberi estimasi akurat.',
        ];
    }
}
