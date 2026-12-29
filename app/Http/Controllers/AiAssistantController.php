<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendAiMessageRequest;
use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Services\AiAssistantService;
use App\Services\AiContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AiAssistantController extends Controller
{
    public function __construct(
        private readonly AiAssistantService $assistant,
        private readonly AiContextService $contextService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) Auth::id();

        $sessions = AiChatSession::query()
            ->forUser($userId)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        $activeSession = null;
        $messages = collect();

        $rawSessionId = trim((string) $request->query('session', ''));
        if ($rawSessionId !== '' && ctype_digit($rawSessionId)) {
            $activeSession = AiChatSession::query()
                ->forUser($userId)
                ->whereKey((int) $rawSessionId)
                ->firstOrFail();

            $messages = $activeSession->messages()->ordered()->get();
        }

        return view('ai-assistant.index', [
            'sessions' => $sessions,
            'activeSession' => $activeSession,
            'messages' => $messages,
            'ollamaStatus' => $this->assistant->checkStatus(),
        ]);
    }

    public function status(): JsonResponse
    {
        return response()->json($this->assistant->checkStatus());
    }

    public function chat(SendAiMessageRequest $request): JsonResponse
    {
        $userId = (int) Auth::id();
        $validated = $request->validated();
        $prompt = trim((string) $validated['message']);
        $sessionId = $validated['session_id'] ?? null;

        if ($sessionId !== null) {
            $session = AiChatSession::query()
                ->forUser($userId)
                ->whereKey((int) $sessionId)
                ->firstOrFail();
        } else {
            $session = AiChatSession::create([
                'user_id' => $userId,
                'title' => AiChatSession::generateTitleFromPrompt($prompt),
                'model_used' => (string) config('ai.ollama.model', 'llama3.2:3b'),
                'last_message_at' => now(),
            ]);
        }

        // Ambil riwayat pesan selesai sebelumnya (terbaru sejumlah max_history_messages)
        $maxHistory = max(0, (int) config('ai.max_history_messages', 6));
        $historyMessages = [];
        if ($maxHistory > 0) {
            $historyMessages = $session->messages()
                ->completed()
                ->orderByDesc('id')
                ->limit($maxHistory)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (AiChatMessage $m) => [
                    'role' => $m->role,
                    'content' => $m->content,
                ])
                ->all();
        }

        // Simpan pertanyaan user terlebih dahulu
        $session->messages()->create([
            'role' => AiChatMessage::ROLE_USER,
            'content' => $prompt,
            'status' => AiChatMessage::STATUS_COMPLETED,
        ]);

        // Ambil konteks data terbaru dari database lokal (Live RAG)
        $rag = $this->contextService->build($prompt);

        // Panggil Ollama lokal
        $result = $this->assistant->ask($prompt, $rag['context'], $historyMessages);

        $assistantMessage = $session->messages()->create([
            'role' => AiChatMessage::ROLE_ASSISTANT,
            'content' => $result['content'],
            'context_sources' => $rag['sources'],
            'response_time_ms' => $result['response_time_ms'],
            'model_name' => $result['model'],
            'status' => $result['ok']
                ? AiChatMessage::STATUS_COMPLETED
                : AiChatMessage::STATUS_FAILED,
        ]);

        $session->update([
            'model_used' => $result['model'],
            'last_message_at' => now(),
        ]);

        $sessionPayload = [
            'id' => $session->id,
            'title' => $session->title,
            'url' => route('ai-assistant.index', ['session' => $session->id]),
            'delete_url' => route('ai-assistant.sessions.destroy', $session->id),
            'last_message_human' => $session->last_message_at?->diffForHumans() ?? 'Baru saja',
        ];

        $messagePayload = [
            'id' => $assistantMessage->id,
            'role' => $assistantMessage->role,
            'content' => $assistantMessage->content,
            'context_sources' => $assistantMessage->context_sources ?? [],
            'response_time_ms' => $assistantMessage->response_time_ms,
            'model_name' => $assistantMessage->model_name,
            'status' => $assistantMessage->status,
            'created_at_label' => ($assistantMessage->created_at?->format('H:i') ?? now()->format('H:i')) . ' WIB',
        ];

        if (! $result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['content'],
                'session' => $sessionPayload,
                'assistant_message' => $messagePayload,
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'session' => $sessionPayload,
            'assistant_message' => $messagePayload,
        ]);
    }

    public function destroySession(Request $request, AiChatSession $session): JsonResponse|RedirectResponse
    {
        abort_unless($session->user_id === (int) Auth::id(), 404);

        $title = $session->title;
        $session->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Percakapan \"{$title}\" berhasil dihapus.",
            ]);
        }

        return redirect()
            ->route('ai-assistant.index')
            ->with('success', "Percakapan \"{$title}\" berhasil dihapus.");
    }
}