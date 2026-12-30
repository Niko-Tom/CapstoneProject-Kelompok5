<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKontakPublikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawWa = (string) $this->input('no_whatsapp', '');
        $digitsWa = preg_replace('/\D+/', '', $rawWa) ?? '';

        $this->merge([
            'nama_perusahaan' => trim((string) $this->input('nama_perusahaan', '')),
            'tagline' => trim((string) $this->input('tagline', '')),
            'nama_pemilik' => trim((string) $this->input('nama_pemilik', '')),
            'deskripsi_singkat' => trim((string) $this->input('deskripsi_singkat', '')),
            'judul_alamat' => trim((string) $this->input('judul_alamat', '')),
            'alamat_singkat' => trim((string) $this->input('alamat_singkat', '')),
            'alamat_lengkap' => trim((string) $this->input('alamat_lengkap', '')),
            'jam_senin_jumat' => trim((string) $this->input('jam_senin_jumat', '')),
            'jam_sabtu' => trim((string) $this->input('jam_sabtu', '')),
            'jam_ringkas' => trim((string) $this->input('jam_ringkas', '')),
            'no_whatsapp' => $digitsWa,
            'whatsapp_tampil' => trim((string) $this->input('whatsapp_tampil', '')),
            'email_resmi' => trim((string) $this->input('email_resmi', '')),
            'maps_lat' => trim((string) $this->input('maps_lat', '')),
            'maps_lng' => trim((string) $this->input('maps_lng', '')),
            'maps_url' => trim((string) $this->input('maps_url', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_perusahaan' => ['required', 'string', 'min:3', 'max:120'],
            'tagline' => ['required', 'string', 'max:120'],
            'nama_pemilik' => ['required', 'string', 'min:3', 'max:100'],
            'deskripsi_singkat' => ['required', 'string', 'min:15', 'max:600'],
            'judul_alamat' => ['required', 'string', 'max:120'],
            'alamat_singkat' => ['required', 'string', 'max:180'],
            'alamat_lengkap' => ['required', 'string', 'min:10', 'max:400'],
            'jam_senin_jumat' => ['required', 'string', 'max:60'],
            'jam_sabtu' => ['required', 'string', 'max:60'],
            'jam_ringkas' => ['required', 'string', 'max:100'],
            'no_whatsapp' => ['required', 'regex:/^(0[0-9]{10,12}|62[0-9]{10,12})$/'],
            'whatsapp_tampil' => ['nullable', 'string', 'max:30'],
            'email_resmi' => ['required', 'email:rfc', 'max:120'],
            'maps_lat' => ['required', 'numeric', 'between:-90,90'],
            'maps_lng' => ['required', 'numeric', 'between:-180,180'],
            'maps_url' => ['required', 'url', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi.',
            'tagline.required' => 'Tagline usaha wajib diisi.',
            'nama_pemilik.required' => 'Nama pemilik usaha wajib diisi.',
            'deskripsi_singkat.required' => 'Deskripsi singkat untuk website publik wajib diisi.',
            'judul_alamat.required' => 'Judul lokasi workshop wajib diisi.',
            'alamat_singkat.required' => 'Alamat singkat wajib diisi.',
            'alamat_lengkap.required' => 'Alamat lengkap workshop wajib diisi.',
            'jam_senin_jumat.required' => 'Jam operasional Senin – Jumat wajib diisi.',
            'jam_sabtu.required' => 'Jam operasional Sabtu wajib diisi.',
            'jam_ringkas.required' => 'Ringkasan jam operasional footer wajib diisi.',
            'no_whatsapp.required' => 'Nomor WhatsApp resmi wajib diisi.',
            'no_whatsapp.regex' => 'Nomor WhatsApp harus format Indonesia 11–13 digit (08...) atau 12–14 digit (628...).',
            'email_resmi.required' => 'Email resmi perusahaan wajib diisi.',
            'email_resmi.email' => 'Format email resmi tidak valid.',
            'maps_lat.required' => 'Koordinat Latitude peta wajib diisi.',
            'maps_lat.between' => 'Nilai Latitude harus di antara -90 hingga 90.',
            'maps_lng.required' => 'Koordinat Longitude peta wajib diisi.',
            'maps_lng.between' => 'Nilai Longitude harus di antara -180 hingga 180.',
            'maps_url.required' => 'Tautan Google Maps wajib diisi.',
            'maps_url.url' => 'Tautan Google Maps harus berupa URL lengkap (diawali https://).',
        ];
    }
}
