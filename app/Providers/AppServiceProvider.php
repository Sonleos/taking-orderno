<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Observers\ActivityLogObserver;
use App\Services\AI\Contracts\AiChatService;
use App\Services\AI\DeepSeekService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiChatService::class, DeepSeekService::class);
    }

    public function boot(): void
    {
        Order::observe(ActivityLogObserver::class);
        MenuItem::observe(ActivityLogObserver::class);
        MenuCategory::observe(ActivityLogObserver::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            return Limit::perMinute(5)->by('login:'.$email.'|'.$request->ip());
        });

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
