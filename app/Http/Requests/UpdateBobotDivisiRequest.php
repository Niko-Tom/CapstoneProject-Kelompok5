<?php

namespace App\Http\Requests;

use App\Models\Karyawan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBobotDivisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'bobot' => ['required', 'array'],
        ];

        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
            $rules["bobot.{$bagian}"] = ['required', 'numeric', 'min:1', 'max:96'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [
            'bobot.required' => 'Data bobot divisi wajib diisi.',
            'bobot.array' => 'Format data bobot divisi tidak valid.',
        ];

        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
            $messages["bobot.{$bagian}.required"] = "Persentase bobot untuk divisi {$bagian} wajib diisi.";
            $messages["bobot.{$bagian}.numeric"] = "Persentase bobot {$bagian} harus berupa angka.";
            $messages["bobot.{$bagian}.min"] = "Persentase bobot {$bagian} minimal 1%.";
            $messages["bobot.{$bagian}.max"] = "Persentase bobot {$bagian} maksimal 96%.";
        }

        return $messages;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $bobotInput = $this->input('bobot', []);
            $total = 0.0;

            foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
                $total += (float) ($bobotInput[$bagian] ?? 0);
            }

            $totalRounded = round($total, 2);

            if (abs($totalRounded - 100.0) > 0.01) {
                $formatted = rtrim(rtrim(number_format($totalRounded, 2, ',', '.'), '0'), ',');
                $v->errors()->add(
                    'bobot_total',
                    "Total bobot seluruh divisi wajib tepat 100% (saat ini {$formatted}%)."
                );
            }
        });
    }
}
