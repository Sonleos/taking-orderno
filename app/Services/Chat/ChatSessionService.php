<?php

namespace App\Services\Chat;

use App\Models\ChatSession;
use Illuminate\Http\Request;

class ChatSessionService
{
    public const SESSION_KEY = 'chat_session_id';

    public function current(Request $request): ChatSession
    {
        $sessionId = $request->session()->get(self::SESSION_KEY);

        if (is_int($sessionId) || (is_string($sessionId) && ctype_digit($sessionId))) {
            $chatSession = ChatSession::query()->find((int) $sessionId);

            if ($chatSession !== null) {
                return $chatSession;
            }
        }

        $chatSession = ChatSession::query()->create([
            'context' => [],
            'last_activity_at' => now(),
        ]);

        $request->session()->put(self::SESSION_KEY, $chatSession->id);

        return $chatSession;
    }

    public function reset(Request $request): void
    {
        $sessionId = $request->session()->get(self::SESSION_KEY);

        if (is_int($sessionId) || (is_string($sessionId) && ctype_digit($sessionId))) {
            ChatSession::query()->whereKey((int) $sessionId)->delete();
        }

        $request->session()->forget(self::SESSION_KEY);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
