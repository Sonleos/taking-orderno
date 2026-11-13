<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.deepseek.key' => 'test-key',
            'services.deepseek.retries' => 0,
        ]);
    }

    public function test_it_runs_the_tool_loop_and_returns_a_reply(): void
    {
        $category = MenuCategory::query()->create([
            'name' => 'Bebidas',
            'slug' => 'bebidas',
            'is_active' => true,
        ]);

        MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'Jugo natural',
            'slug' => 'jugo-natural',
            'price' => 2.50,
            'stock' => 10,
            'is_available' => true,
            'prep_minutes' => 4,
        ]);

        Http::fake([
            'api.deepseek.com/*' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [[
                                'id' => 'call_menu',
                                'type' => 'function',
                                'function' => ['name' => 'get_menu', 'arguments' => '{}'],
                            ]],
                        ],
                        'finish_reason' => 'tool_calls',
                    ]],
                    'usage' => ['total_tokens' => 20],
                ])
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Tenemos jugo natural a $2,50. ¿Te preparo uno?',
                        ],
                        'finish_reason' => 'stop',
                    ]],
                    'usage' => ['total_tokens' => 30],
                ]),
        ]);

        $response = $this->postJson(route('chat.message'), ['message' => '¿Qué bebidas tienen?']);

        $response->assertOk()
            ->assertJsonPath('reply', 'Tenemos jugo natural a $2,50. ¿Te preparo uno?');

        $this->assertDatabaseHas('chat_messages', [
            'role' => 'user',
            'content' => '¿Qué bebidas tienen?',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'role' => 'assistant',
        ]);

        $this->assertDatabaseHas('chat_tool_invocations', [
            'tool_name' => 'get_menu',
            'succeeded' => true,
        ]);

        $assistant = ChatMessage::query()->where('role', 'assistant')->firstOrFail();
        $this->assertSame(30, $assistant->metadata['usage']['total_tokens'] ?? null);
    }

    public function test_it_returns_a_fallback_when_the_ai_is_unavailable(): void
    {
        config([
            'services.deepseek.key' => 'test-key',
            'services.deepseek.retries' => 0,
        ]);

        Http::fake([
            'api.deepseek.com/*' => Http::response(['error' => 'down'], 500),
        ]);

        $response = $this->postJson(route('chat.message'), ['message' => 'Hola']);

        $response->assertOk()
            ->assertJsonPath('reply', config('chatbot.chat.fallback_reply'));
    }

    public function test_it_sanitizes_html_before_storing_messages(): void
    {
        config([
            'services.deepseek.key' => 'test-key',
            'services.deepseek.retries' => 0,
        ]);

        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => ['role' => 'assistant', 'content' => 'Hola, ¿en qué te ayudo?'],
                    'finish_reason' => 'stop',
                ]],
            ]),
        ]);

        $this->postJson(route('chat.message'), [
            'message' => '<script>alert(1)</script>Hola',
        ])->assertOk();

        $message = ChatMessage::query()->where('role', 'user')->firstOrFail();

        $this->assertStringNotContainsString('<script>', $message->content);
        $this->assertStringContainsString('Hola', $message->content);
    }
}
