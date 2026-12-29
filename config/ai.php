<?php

return [
    'driver' => env('AI_DRIVER', 'ollama'),

    // Batasi riwayat percakapan agar konsumsi RAM/waktu prefill tetap ringan di laptop standar
    'max_history_messages' => (int) env('AI_MAX_HISTORY_MESSAGES', 6),

    'ollama' => [
        'base_url' => rtrim((string) env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'), '/'),
        'model' => env('OLLAMA_MODEL', 'llama3.2:3b'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 120),
        'connect_timeout' => (int) env('OLLAMA_CONNECT_TIMEOUT', 5),
        'temperature' => (float) env('OLLAMA_TEMPERATURE', 0.2),
        'num_ctx' => (int) env('OLLAMA_NUM_CTX', 4096),
        'num_predict' => (int) env('OLLAMA_NUM_PREDICT', 512),
        'keep_alive' => env('OLLAMA_KEEP_ALIVE', '10m'),
    ],
];