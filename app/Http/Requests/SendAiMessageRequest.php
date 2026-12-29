<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendAiMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'session_id' => ['nullable', 'integer', 'min:1'],
            'message' => ['required', 'string', 'min:1', 'max:1500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Pesan pertanyaan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 1.500 karakter agar pemrosesan AI lokal tetap cepat.',
            'session_id.integer' => 'ID sesi percakapan tidak valid.',
        ];
    }
}