<?php

namespace App\Providers;

use App\Services\AI\Contracts\AiChatService;
use App\Services\AI\DeepSeekService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiChatService::class, DeepSeekService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('chatbot', function (Request $request): array {
            $chatKey = $request->hasSession() ? $request->session()->getId() : $request->ip();

            return [
                Limit::perMinute((int) config('chatbot.rate_limits.chat_per_minute', 12))
                    ->by('chat:'.$chatKey),
                Limit::perDay((int) config('chatbot.rate_limits.chat_per_day', 300))
                    ->by('chat-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('tracking', function (Request $request): Limit {
            return Limit::perMinute((int) config('chatbot.rate_limits.tracking_per_minute', 10))
                ->by('tracking:'.$request->ip());
        });
    }
}
