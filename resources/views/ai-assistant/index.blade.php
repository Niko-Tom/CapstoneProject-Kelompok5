@extends('layouts.admin')

@section('title', 'AI Assistant')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ai-assistant.css') }}">
@endpush

@section('content')
@php
    $sessions = $sessions ?? collect();
    $activeSession = $activeSession ?? null;
    $messages = $messages ?? collect();
    $ollamaModel = $ollamaStatus['model'] ?? config('ai.ollama.model', 'llama3.2:3b');
    $isOnline = (bool) ($ollamaStatus['online'] ?? false);
    $modelReady = (bool) ($ollamaStatus['model_available'] ?? false);
    $indexUrl = Route::has('ai-assistant.index') ? route('ai-assistant.index') : '#';
    $chatUrl = Route::has('ai-assistant.chat') ? route('ai-assistant.chat') : '';
    $statusUrl = Route::has('ai-assistant.status') ? route('ai-assistant.status') : '';

    $quickPrompts = [
        [
            'label' => 'Ringkasan Operasional',
            'prompt' => 'Berikan ringkasan operasional CV Prasty Mandiri hari ini: pesanan SPK aktif, progres produksi, dan kondisi penggajian.',
        ],
        [
            'label' => 'Deadline 7 Hari',
            'prompt' => 'Pesanan SPK mana saja yang deadline produksinya jatuh dalam 7 hari ke depan atau sudah melewati tenggat?',
        ],
        [
            'label' => 'Rekap Penggajian',
            'prompt' => 'Rekap total penggajian borongan saat ini: berapa slip yang sudah dibayar dan berapa yang masih menunggu pembayaran?',
        ],
        [
            'label' => 'Siap Digaji',
            'prompt' => 'Catatan produksi mana saja yang sudah ada realisasinya tetapi belum masuk slip gaji (siap digaji)?',
        ],
        [
            'label' => 'Output 5 Divisi',
            'prompt' => 'Bagaimana capaian output produksi dari 5 divisi (Cutting, Bordir, Penjahit, Finishing, Tukang Press) saat ini?',
        ],
        [
            'label' => 'Rumus Gaji & Alur',
            'prompt' => 'Jelaskan alur 5 divisi konveksi dan rumus pembagian upah borongan serta bobot divisi aktif di CV Prasty Mandiri.',
        ],
    ];
@endphp

<div
    class="ai-page"
    id="aiAssistantRoot"
    data-csrf="{{ csrf_token() }}"
    data-index-url="{{ $indexUrl }}"
    data-chat-url="{{ $chatUrl }}"
    data-status-url="{{ $statusUrl }}"
    data-session-id="{{ $activeSession?->id ?? '' }}"
    data-model-name="{{ $ollamaModel }}"
>
    <!-- Header Halaman -->
    <header class="page-header ai-page-header">
        <div>
            <div class="ai-title-row">
                <h1 class="page-title">AI Assistant</h1>
                <span class="ai-privacy-badge" title="Data diproses lokal melalui Ollama tanpa dikirim ke API eksternal">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>Lokal &bull; Privat</span>
                </span>
            </div>
            <p class="page-subtitle">Asisten internal berbasis LLM lokal (Ollama) yang membaca data langsung dari SIM CV Prasty Mandiri.</p>
        </div>

        <div class="ai-header-actions">
            <div
                class="ai-status-pill {{ $isOnline && $modelReady ? 'is-online' : ($isOnline ? 'is-warning' : 'is-offline') }}"
                id="aiStatusPill"
                role="status"
                aria-live="polite"
            >
                <span class="ai-status-dot"></span>
                <span id="aiStatusText">
                    @if($isOnline && $modelReady)
                        Ollama Aktif &bull; {{ $ollamaModel }}
                    @elseif($isOnline)
                        Model {{ $ollamaModel }} belum siap
                    @else
                        Ollama Offline &bull; {{ $ollamaModel }}
                    @endif
                </span>
            </div>

            <button type="button" class="ai-btn ai-btn--outline ai-mobile-history-btn" id="aiHistoryToggleBtn" aria-expanded="false">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h10M4 18h14" />
                </svg>
                <span>Riwayat</span>
            </button>

            <button type="button" class="ai-btn ai-btn--outline" id="aiCheckStatusBtn" title="Periksa ulang koneksi Ollama lokal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Cek Status</span>
            </button>

            <a href="{{ $indexUrl }}" class="ai-btn ai-btn--primary" id="aiNewChatTopBtn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Percakapan Baru</span>
            </a>
        </div>
    </header>

    <!-- Workspace Chat 2 Kolom -->
    <section class="ai-workspace" aria-label="Ruang Kerja AI Assistant">
        <!-- Panel Kiri: Riwayat Sesi -->
        <aside class="ai-sidebar" id="aiSessionPanel" aria-label="Riwayat percakapan">
            <div class="ai-sidebar-head">
                <div>
                    <h2 class="ai-sidebar-title">Riwayat Sesi</h2>
                    <p class="ai-sidebar-sub" id="aiSessionCount">{{ $sessions->count() }} percakapan tersimpan</p>
                </div>
                <button type="button" class="ai-icon-close" id="aiHistoryCloseBtn" aria-label="Tutup riwayat">&times;</button>
            </div>

            <div class="ai-session-list" id="aiSessionList">
                @forelse($sessions as $sessionItem)
                    @php
                        $isCurrent = $activeSession && $activeSession->id === $sessionItem->id;
                        $sessionUrl = Route::has('ai-assistant.index')
                            ? route('ai-assistant.index', ['session' => $sessionItem->id])
                            : '#';
                        $deleteUrl = Route::has('ai-assistant.sessions.destroy')
                            ? route('ai-assistant.sessions.destroy', $sessionItem->id)
                            : '#';
                    @endphp
                    <div
                        class="ai-session-item {{ $isCurrent ? 'is-active' : '' }}"
                        data-session-item="{{ $sessionItem->id }}"
                    >
                        <a href="{{ $sessionUrl }}" class="ai-session-link">
                            <span class="ai-session-name">{{ $sessionItem->title }}</span>
                            <span class="ai-session-meta">
                                {{ $sessionItem->last_message_at?->diffForHumans() ?? $sessionItem->created_at?->diffForHumans() ?? 'Baru dibuat' }}
                            </span>
                        </a>
                        <form
                            action="{{ $deleteUrl }}"
                            method="POST"
                            class="ai-session-delete-form"
                            data-session-delete="{{ $sessionItem->id }}"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="ai-session-del-btn"
                                title="Hapus percakapan"
                                aria-label="Hapus percakapan {{ $sessionItem->title }}"
                            >
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="ai-session-empty" id="aiSessionEmpty">
                        <p>Belum ada riwayat percakapan. Kirim pertanyaan pertama Anda untuk mulai menyimpan sesi.</p>
                    </div>
                @endforelse
            </div>

            <div class="ai-sidebar-foot">
                <div class="ai-model-card">
                    <span class="ai-model-label">Model Aktif</span>
                    <strong class="ai-model-value">{{ $ollamaModel }}</strong>
                    <span class="ai-model-note">Inferensi 100% lokal (127.0.0.1) &bull; Mode RAG Langsung</span>
                </div>
            </div>
        </aside>

        <div class="ai-session-backdrop" id="aiSessionBackdrop"></div>

        <!-- Panel Kanan: Area Chat -->
        <div class="ai-chat-card">
            <div class="ai-chat-head">
                <div class="ai-chat-head-info">
                    <div class="ai-assistant-avatar ai-assistant-avatar--sm" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="ai-chat-title" id="aiActiveTitle">
                            {{ $activeSession?->title ?? 'Percakapan Baru' }}
                        </h2>
                        <p class="ai-chat-sub">Tanya progres SPK, output 5 divisi, gaji borongan, atau data pelanggan.</p>
                    </div>
                </div>
                <span class="ai-rag-badge">Live RAG &bull; MySQL</span>
            </div>

            <!-- Feed Pesan -->
            <div class="ai-messages" id="aiMessageFeed" role="log" aria-live="polite">
                <!-- Empty / Welcome State -->
                <div class="ai-welcome {{ $messages->isNotEmpty() ? 'is-hidden' : '' }}" id="aiWelcomeState">
                    <div class="ai-welcome-icon" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                    </div>
                    <h3 class="ai-welcome-title">Halo, {{ Auth::user()->name ?? 'Admin' }}!</h3>
                    <p class="ai-welcome-text">
                        Saya asisten operasional internal <strong>CV Prasty Mandiri</strong>. Setiap pertanyaan akan mengambil
                        ringkasan data terbaru langsung dari database lokal Anda sebelum dijawab oleh <strong>{{ $ollamaModel }}</strong>.
                    </p>

                    <div class="ai-prompt-grid">
                        @foreach($quickPrompts as $qp)
                            <button
                                type="button"
                                class="ai-prompt-chip"
                                data-quick-prompt="{{ $qp['prompt'] }}"
                            >
                                <span class="ai-prompt-chip-title">{{ $qp['label'] }}</span>
                                <span class="ai-prompt-chip-desc">{{ \Illuminate\Support\Str::limit($qp['prompt'], 74) }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach($messages as $msg)
                    @php
                        $isAssistant = $msg->role === 'assistant';
                        $isFailed = $msg->status === 'failed';
                        $sources = is_array($msg->context_sources) ? $msg->context_sources : [];
                    @endphp
                    <article class="ai-msg {{ $isAssistant ? 'ai-msg--assistant' : 'ai-msg--user' }} {{ $isFailed ? 'is-failed' : '' }}">
                        @if($isAssistant)
                            <div class="ai-assistant-avatar" aria-hidden="true">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                                </svg>
                            </div>
                        @endif

                        <div class="ai-msg-body">
                            <div class="ai-msg-bubble">
                                <div class="ai-msg-text" @if($isAssistant) data-format-md="1" @endif>{{ $msg->content }}</div>
                            </div>

                            @if($isAssistant && ! empty($sources))
                                <div class="ai-source-row">
                                    <span class="ai-source-label">Sumber Data:</span>
                                    @foreach($sources as $src)
                                        <span class="ai-source-chip">{{ $src }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="ai-msg-meta">
                                <span>{{ $msg->created_at?->format('H:i') ?? '' }} WIB</span>
                                @if($isAssistant && $msg->model_name)
                                    <span>&bull;</span>
                                    <span>{{ $msg->model_name }}</span>
                                @endif
                                @if($isAssistant && $msg->response_time_ms !== null)
                                    <span>&bull;</span>
                                    <span>{{ number_format($msg->response_time_ms / 1000, 1, ',', '.') }} dtk</span>
                                @endif
                                @if($isAssistant && ! $isFailed)
                                    <button type="button" class="ai-copy-btn" data-copy-msg>Salin</button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Baris error inline -->
            <div class="ai-inline-alert is-hidden" id="aiInlineAlert" role="alert">
                <span id="aiInlineAlertText"></span>
                <button type="button" class="ai-inline-alert-close" id="aiInlineAlertClose" aria-label="Tutup pesan">&times;</button>
            </div>

            <!-- Form Composer -->
            <form class="ai-composer" id="aiChatForm" action="{{ $chatUrl ?: '#' }}" method="POST">
                @csrf
                <div class="ai-composer-quickbar">
                    @foreach(array_slice($quickPrompts, 0, 4) as $qp)
                        <button type="button" class="ai-mini-chip" data-quick-prompt="{{ $qp['prompt'] }}">
                            {{ $qp['label'] }}
                        </button>
                    @endforeach
                </div>

                <div class="ai-composer-row">
                    <textarea
                        id="aiMessageInput"
                        name="message"
                        class="ai-input"
                        rows="1"
                        maxlength="1500"
                        placeholder="Tanyakan progres SPK, output harian, rekap gaji borongan, atau pelanggan..."
                        aria-label="Tulis pesan untuk AI Assistant"
                        required
                    ></textarea>

                    <button type="submit" class="ai-send-btn" id="aiSendBtn" aria-label="Kirim pesan">
                        <svg class="ai-send-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <span class="ai-send-spinner is-hidden" aria-hidden="true"></span>
                        <span>Kirim</span>
                    </button>
                </div>

                <div class="ai-composer-foot">
                    <span>Tekan <strong>Enter</strong> untuk kirim &bull; <strong>Shift + Enter</strong> untuk baris baru</span>
                    <span id="aiCharCount">0 / 1500</span>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/ai-assistant.js') }}"></script>
@endpush