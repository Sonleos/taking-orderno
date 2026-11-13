<?php

namespace Tests\Feature;

use App\Exceptions\AiServiceException;
use App\Services\AI\DeepSeekService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeepSeekServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.deepseek.key' => 'test-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
            'services.deepseek.model' => 'deepseek-chat',
            'services.deepseek.retries' => 0,
        ]);
    }

    public function test_it_sends_the_token_and_parses_tool_calls(): void
    {
        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => null,
                        'tool_calls' => [[
                            'id' => 'call_123',
                            'type' => 'function',
                            'function' => [
                                'name' => 'get_menu',
                                'arguments' => '{"category":"bebidas"}',
                            ],
                        ]],
                    ],
                    'finish_reason' => 'tool_calls',
                ]],
                'usage' => ['total_tokens' => 42],
            ]),
        ]);

        $completion = (new DeepSeekService)->complete(
            [['role' => 'user', 'content' => 'Muéstrame las bebidas']],
            [['type' => 'function', 'function' => ['name' => 'get_menu', 'parameters' => []]]],
        );

        $this->assertTrue($completion->hasToolCalls());
        $this->assertSame('get_menu', $completion->toolCalls[0]->name);
        $this->assertSame('bebidas', $completion->toolCalls[0]->arguments['category']);
        $this->assertSame('call_123', $completion->toolCalls[0]->id);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.deepseek.com/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $request['model'] === 'deepseek-chat';
        });
    }

    public function test_it_returns_a_controlled_error_when_the_provider_fails(): void
    {
        Http::fake([
            'api.deepseek.com/*' => Http::response(['error' => 'boom'], 500),
        ]);

        $this->expectException(AiServiceException::class);

        (new DeepSeekService)->complete([['role' => 'user', 'content' => 'Hola']]);
    }

    public function test_it_requires_an_api_key(): void
    {
        config(['services.deepseek.key' => null]);

        $this->expectException(AiServiceException::class);

        (new DeepSeekService)->complete([['role' => 'user', 'content' => 'Hola']]);
    }
}
