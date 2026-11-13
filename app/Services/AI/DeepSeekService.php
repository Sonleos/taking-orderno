<?php

namespace App\Services\AI;

use App\Exceptions\AiServiceException;
use App\Services\AI\Contracts\AiChatService;
use App\Services\AI\Data\AiCompletion;
use App\Services\AI\Data\AiToolCall;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cliente para la API de DeepSeek (compatible con Chat Completions de OpenAI).
 *
 * Responsabilidades:
 *  - Construir y enviar el payload.
 *  - Aplicar timeouts y reintentos seguros (GET-like, sin efectos locales).
 *  - Parsear texto y tool calls a DTOs.
 *  - No filtrar claves, prompts ni respuestas crudas en logs.
 */
class DeepSeekService implements AiChatService
{
    public function complete(array $messages, array $tools = []): AiCompletion
    {
        $apiKey = (string) config('services.deepseek.key');

        if ($apiKey === '') {
            throw new AiServiceException('El servicio de IA no está configurado.');
        }

        $payload = [
            'model' => (string) config('services.deepseek.model', 'deepseek-chat'),
            'messages' => $messages,
            'temperature' => (float) config('chatbot.chat.temperature', 0.3),
            'max_tokens' => (int) config('chatbot.chat.max_tokens', 900),
            'stream' => false,
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        $baseUrl = rtrim((string) config('services.deepseek.base_url', 'https://api.deepseek.com'), '/');
        $url = $baseUrl.'/chat/completions';

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->connectTimeout((int) config('services.deepseek.connect_timeout', 5))
                ->timeout((int) config('services.deepseek.timeout', 45))
                ->retry(
                    (int) config('services.deepseek.retries', 2),
                    400,
                    function (Throwable $exception): bool {
                        return $exception instanceof ConnectionException
                            || ($exception instanceof RequestException
                                && ($exception->response->serverError() || $exception->response->status() === 429));
                    },
                    throw: false,
                )
                ->post($url, $payload);
        } catch (Throwable $exception) {
            Log::warning('deepseek.request_failed', [
                'error' => $exception::class,
            ]);

            throw new AiServiceException('No pudimos contactar al proveedor de IA.', previous: $exception);
        }

        if ($response->failed()) {
            Log::warning('deepseek.http_error', [
                'status' => $response->status(),
                'request_id' => $response->header('x-request-id'),
            ]);

            throw new AiServiceException('El proveedor de IA respondió con un error.');
        }

        $data = $response->json();

        if (! is_array($data) || ! isset($data['choices'][0]['message']) || ! is_array($data['choices'][0]['message'])) {
            Log::warning('deepseek.invalid_payload', ['status' => $response->status()]);

            throw new AiServiceException('El proveedor de IA devolvió una respuesta inválida.');
        }

        $message = $data['choices'][0]['message'];
        $toolCalls = [];

        foreach ((array) ($message['tool_calls'] ?? []) as $toolCall) {
            if (! is_array($toolCall)
                || ! isset($toolCall['id'], $toolCall['function']['name'])
                || ! is_string($toolCall['id'])
                || ! is_string($toolCall['function']['name'])) {
                continue;
            }

            $rawArguments = is_string($toolCall['function']['arguments'] ?? null)
                ? $toolCall['function']['arguments']
                : '{}';

            $decoded = json_decode($rawArguments, true);
            $arguments = is_array($decoded) ? $decoded : [];

            $toolCalls[] = new AiToolCall(
                id: $toolCall['id'],
                name: $toolCall['function']['name'],
                arguments: $arguments,
                rawArguments: $rawArguments,
            );
        }

        return new AiCompletion(
            content: is_string($message['content'] ?? null) ? $message['content'] : null,
            toolCalls: $toolCalls,
            finishReason: is_string($data['choices'][0]['finish_reason'] ?? null)
                ? $data['choices'][0]['finish_reason']
                : null,
            usage: is_array($data['usage'] ?? null) ? $data['usage'] : [],
        );
    }
}
