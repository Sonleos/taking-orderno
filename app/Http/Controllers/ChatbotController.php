<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendChatMessageRequest;
use App\Services\Chat\ChatOrchestrator;
use App\Services\Chat\ChatSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function __construct(
        private readonly ChatSessionService $sessions,
        private readonly ChatOrchestrator $orchestrator,
    ) {}

    public function index(Request $request): View
    {
        $chatSession = $this->sessions->current($request);

        $messages = $chatSession->messages()
            ->latest('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        return view('chat.index', [
            'messages' => $messages,
            'quickReplies' => [
                'Ver el menú',
                '¿Hacen delivery?',
                '¿Cuánto tarda?',
                'Formas de pago',
            ],
            'business' => config('chatbot.business'),
        ]);
    }

    public function send(SendChatMessageRequest $request): JsonResponse
    {
        $chatSession = $this->sessions->current($request);

        $reply = $this->orchestrator->reply(
            $chatSession,
            (string) $request->validated('message'),
        );

        return response()->json([
            'reply' => $reply->content,
            'created_at' => $reply->created_at?->toIso8601String(),
            'order' => $reply->metadata['order'] ?? null,
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $this->sessions->reset($request);

        return response()->json([
            'ok' => true,
            'csrf_token' => csrf_token(),
        ]);
    }
}
