<?php

namespace App\Http\Requests;

use App\Models\Pelanggan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nama = preg_replace('/\s+/', ' ', trim((string) $this->input('nama_instansi', '')));
        $noHp = trim((string) $this->input('no_hp_wa', ''));
        if ($noHp !== '' && ! str_starts_with($noHp, '0') && ! str_starts_with($noHp, '+') && ! str_starts_with($noHp, '(') && str_starts_with($noHp, '8')) {
            $noHp = '0' . $noHp;
        }

        $this->merge([
            'nama_instansi' => $nama,
            'nama_kontak_person' => trim((string) $this->input('nama_kontak_person', '')),
            'jabatan_pic' => trim((string) $this->input('jabatan_pic', '')) ?: null,
            'no_hp_wa' => $noHp,
            'email' => trim((string) $this->input('email', '')) ?: null,
            'wilayah' => trim((string) $this->input('wilayah', '')) ?: null,
            'npwp' => trim((string) $this->input('npwp', '')) ?: null,
            'alamat' => trim((string) $this->input('alamat', '')),
            'status_aktif' => $this->input('status_aktif', 'aktif'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_instansi' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(Pelanggan::KATEGORI_OPTIONS))],
            'npwp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9.\-]+$/'],
            'wilayah' => ['nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:1000'],
            'nama_kontak_person' => ['required', 'string', 'max:100'],
            'jabatan_pic' => ['nullable', 'string', 'max:100'],
            'no_hp_wa' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'estimasi_anggota' => ['required', 'integer', 'min:12', 'max:100000'],
            'status_aktif' => ['required', Rule::in(['aktif', 'non-aktif'])],
            'catatan_khusus' => ['nullable', 'string', 'max:1500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $nama = (string) $this->input('nama_instansi', '');
                $pelanggan = $this->route('pelanggan');
                $ignoreId = $pelanggan instanceof Pelanggan ? $pelanggan->id : (is_numeric($pelanggan) ? (int) $pelanggan : null);

                if ($nama !== '' && Pelanggan::existsDuplicateName($nama, $ignoreId)) {
                    $validator->errors()->add(
                        'nama_instansi',
                        "Instansi \"{$nama}\" sudah terdaftar pada data mitra lain. Pastikan tidak terjadi duplikasi instansi."
                    );
                }

                $npwp = (string) $this->input('npwp', '');
                if ($npwp !== '' && ! $validator->errors()->has('npwp')) {
                    $npwpDigits = strlen((string) preg_replace('/\D/', '', $npwp));
                    if ($npwpDigits < 15 || $npwpDigits > 16) {
                        $validator->errors()->add(
                            'npwp',
                            'NPWP harus terdiri dari 15 hingga 16 digit angka (contoh: 01.345.678.9-541.000).'
                        );
                    }
                }

                $noHp = (string) $this->input('no_hp_wa', '');
                if ($noHp !== '' && ! $validator->errors()->has('no_hp_wa')) {
                    $hpDigits = strlen((string) preg_replace('/\D/', '', $noHp));
                    if ($hpDigits < 11 || $hpDigits >= 14) {
                        $validator->errors()->add(
                            'no_hp_wa',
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
            'nama_instansi.required' => 'Nama resmi instansi / perusahaan wajib diisi.',
            'nama_instansi.max' => 'Nama instansi maksimal 150 karakter.',
            'kategori.required' => 'Kategori instansi wajib dipilih.',
            'kategori.in' => 'Kategori instansi yang dipilih tidak valid.',
            'npwp.regex' => 'NPWP hanya boleh berisi angka (boleh menggunakan pemisah titik atau tanda hubung).',
            'alamat.required' => 'Alamat lengkap kantor wajib diisi.',
            'nama_kontak_person.required' => 'Nama lengkap penanggung jawab (PIC) wajib diisi.',
            'no_hp_wa.required' => 'Nomor telepon / WhatsApp PIC wajib diisi.',
            'no_hp_wa.regex' => 'Nomor telepon hanya boleh berisi angka (boleh disertai +, -, spasi, atau kurung).',
            'email.email' => 'Format alamat email resmi tidak valid.',
            'estimasi_anggota.required' => 'Estimasi jumlah anggota / pesanan wajib diisi (minimal 12).',
            'estimasi_anggota.integer' => 'Estimasi jumlah anggota / pesanan harus berupa angka.',
            'estimasi_anggota.min' => 'Estimasi jumlah anggota / pesanan minimal 12 pcs/orang.',
        ];
    }
}
