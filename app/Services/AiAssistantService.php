<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AiAssistantService
{
    private string $baseUrl;
    private string $model;
    private int $timeout;
    private int $connectTimeout;
    private float $temperature;
    private int $numCtx;
    private int $numPredict;
    private string $keepAlive;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('ai.ollama.base_url', 'http://127.0.0.1:11434'), '/');
        $this->model = (string) config('ai.ollama.model', 'llama3.2:3b');
        $this->timeout = max(15, (int) config('ai.ollama.timeout', 180));
        $this->connectTimeout = max(2, (int) config('ai.ollama.connect_timeout', 5));
        $this->temperature = (float) config('ai.ollama.temperature', 0.2);
        $this->numCtx = max(512, (int) config('ai.ollama.num_ctx', 2048));
        $this->numPredict = max(64, (int) config('ai.ollama.num_predict', 320));
        $this->keepAlive = (string) config('ai.ollama.keep_alive', '30m');
    }

    /**
     * Cek apakah layanan Ollama lokal aktif dan model yang dikonfigurasi tersedia.
     *
     * @return array{online: bool, model_available: bool, model: string, models: array<int, string>, error: ?string}
     */
    public function checkStatus(): array
    {
        try {
            $response = Http::connectTimeout(min(3, $this->connectTimeout))
                ->timeout(4)
                ->acceptJson()
                ->get("{$this->baseUrl}/api/tags");

            if (! $response->successful()) {
                return [
                    'online' => false,
                    'model_available' => false,
                    'model' => $this->model,
                    'models' => [],
                    'error' => "Ollama merespons HTTP {$response->status()}.",
                ];
            }

            $models = collect($response->json('models', []))
                ->pluck('name')
                ->filter()
                ->map(fn ($name) => (string) $name)
                ->values()
                ->all();

            $available = $this->isModelInstalled($models, $this->model);

            return [
                'online' => true,
                'model_available' => $available,
                'model' => $this->model,
                'models' => $models,
                'error' => $available ? null : "Model {$this->model} belum diunduh. Jalankan: ollama pull {$this->model}",
            ];
        } catch (ConnectionException) {
            return [
                'online' => false,
                'model_available' => false,
                'model' => $this->model,
                'models' => [],
                'error' => 'Layanan Ollama lokal tidak dapat dijangkau di ' . $this->baseUrl,
            ];
        } catch (\Throwable $e) {
            return [
                'online' => false,
                'model_available' => false,
                'model' => $this->model,
                'models' => [],
                'error' => 'Gagal memeriksa status Ollama: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim pertanyaan beserta konteks Live RAG dan riwayat sesi ke Ollama /api/chat.
     *
     * @param  array<int, array{role: string, content: string}>  $historyMessages
     * @return array{ok: bool, content: string, model: string, response_time_ms: int, error: ?string}
     */
    public function ask(string $userQuestion, string $ragContext, array $historyMessages = []): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => $this->buildSystemPrompt($ragContext),
            ],
        ];

        foreach ($historyMessages as $turn) {
            $role = $turn['role'] ?? '';
            $content = trim((string) ($turn['content'] ?? ''));
            if (in_array($role, ['user', 'assistant'], true) && $content !== '') {
                $messages[] = [
                    'role' => $role,
                    'content' => $content,
                ];
            }
        }

        $messages[] = [
            'role' => 'user',
            'content' => $userQuestion,
        ];

        $startedNs = hrtime(true);

        try {
            $response = Http::connectTimeout($this->connectTimeout)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post("{$this->baseUrl}/api/chat", [
                    'model' => $this->model,
                    'stream' => false,
                    'keep_alive' => $this->keepAlive,
                    'options' => [
                        'temperature' => $this->temperature,
                        'num_ctx' => $this->numCtx,
                        'num_predict' => $this->numPredict,
                    ],
                    'messages' => $messages,
                ]);

            $elapsedMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);

            if (! $response->successful()) {
                $errBody = (string) ($response->json('error') ?: "HTTP {$response->status()}");

                return [
                    'ok' => false,
                    'content' => "Gagal memperoleh jawaban dari Ollama lokal ({$errBody}). Pastikan model {$this->model} sudah tersedia.",
                    'model' => $this->model,
                    'response_time_ms' => $elapsedMs,
                    'error' => $errBody,
                ];
            }

            $answer = trim((string) $response->json('message.content', ''));
            if ($answer === '') {
                return [
                    'ok' => false,
                    'content' => 'Ollama mengembalikan jawaban kosong. Silakan ulangi pertanyaan dengan lebih spesifik.',
                    'model' => $this->model,
                    'response_time_ms' => $elapsedMs,
                    'error' => 'empty_response',
                ];
            }

            return [
                'ok' => true,
                'content' => $answer,
                'model' => (string) ($response->json('model') ?: $this->model),
                'response_time_ms' => $elapsedMs,
                'error' => null,
            ];
        } catch (ConnectionException) {
            $elapsedMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);

            return [
                'ok' => false,
                'content' => "Layanan Ollama lokal ({$this->baseUrl}) sedang tidak aktif atau waktu respons habis. Pastikan aplikasi Ollama berjalan lalu coba lagi.",
                'model' => $this->model,
                'response_time_ms' => $elapsedMs,
                'error' => 'connection_failed',
            ];
        } catch (\Throwable $e) {
            $elapsedMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);

            return [
                'ok' => false,
                'content' => 'Terjadi gangguan internal saat menghubungi AI lokal. Silakan coba beberapa saat lagi.',
                'model' => $this->model,
                'response_time_ms' => $elapsedMs,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function buildSystemPrompt(string $ragContext): string
    {
        return implode("\n", [
            'Kamu adalah Asisten Internal SIM CV Prasty Mandiri.',
            'Aturan WAJIB:',
            '1. Jawab singkat, jelas, dan langsung ke inti dalam Bahasa Indonesia.',
            '2. Gunakan HANYA fakta, angka, kode, dan definisi dari blok DATA SISTEM di bawah ini.',
            '3. Salin nama, urutan, persentase bobot, fungsi 5 divisi, dan rumus gaji (pakai tanda x, jangan ubah ke /) persis seperti tertulis di DATA SISTEM.',
            '4. JANGAN membuat contoh perhitungan angka sendiri kecuali diminta secara eksplisit oleh pengguna.',
            '5. Jangan menyalin format garis pipa (|) mentah. Rangkum menjadi kalimat atau poin singkat yang rapi; utamakan angka ringkasan total sebelum daftar detail.',
            '6. Jika pertanyaan mencakup beberapa topik (seperti ringkasan operasional: pesanan SPK, produksi, dan penggajian), buat subbagian singkat untuk SETIAP topik tersebut (sertakan tenggat SPK, capaian produksi/siap digaji, serta rincian slip "Sudah Dibayar" dan "Menunggu Pembayaran").',
            '7. JANGAN mencampur angka gaji karyawan dengan nilai pesanan/omzet SPK.',
            '8. Jika informasi tidak tercantum di DATA SISTEM, katakan terus terang bahwa data tersebut belum tersedia dalam konteks.',
            '9. Jangan menyebut atau mengarang fitur stok/inventaris, UMK/BPJS, DP/bukti bayar, atau OCR.',
            '10. Gunakan istilah resmi: "Sudah Dibayar" dan "Menunggu Pembayaran" untuk slip gaji, serta bedakan estimasi (estimasi upah / harga mulai katalog) dari nominal gaji tercatat.',
            '',
            '=== DATA SISTEM TERKINI ===',
            $ragContext,
            '=== AKHIR DATA SISTEM ===',
        ]);
    }

    /**
     * @param  array<int, string>  $installedModels
     */
    private function isModelInstalled(array $installedModels, string $target): bool
    {
        foreach ($installedModels as $name) {
            if ($name === $target) {
                return true;
            }
            if (! str_contains($target, ':') && $name === "{$target}:latest") {
                return true;
            }
        }

        return false;
    }
}