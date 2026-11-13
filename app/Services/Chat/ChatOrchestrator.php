<?php

namespace App\Services\Chat;

use App\Enums\ChatRole;
use App\Exceptions\AiServiceException;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\AI\Contracts\AiChatService;
use App\Services\AI\Data\AiCompletion;
use App\Services\AI\Data\AiToolCall;
use App\Services\AI\PromptBuilder;
use App\Services\AI\ToolRegistry;
use App\Services\Security\InputSanitizer;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class ChatOrchestrator
{
    public function __construct(
        private readonly AiChatService $ai,
        private readonly PromptBuilder $prompts,
        private readonly ToolRegistry $tools,
        private readonly InputSanitizer $sanitizer,
    ) {}

    /**
     * Guarda el mensaje del usuario, ejecuta el ciclo de tool calling y guarda
     * la respuesta final del asistente.
     */
    public function reply(ChatSession $session, string $message): ChatMessage
    {
        $message = $this->sanitizer->text(
            $message,
            (int) config('chatbot.chat.max_message_length', 1500),
        );

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'Escribe un mensaje válido.',
            ]);
        }

        $session->messages()->create([
            'role' => ChatRole::User,
            'content' => $message,
        ]);

        $session->forceFill(['last_activity_at' => now()])->save();

        $history = $session->messages()
            ->whereIn('role', [ChatRole::User->value, ChatRole::Assistant->value])
            ->latest('id')
            ->limit((int) config('chatbot.chat.max_history_messages', 24))
            ->get()
            ->reverse()
            ->map(fn (ChatMessage $chatMessage): array => [
                'role' => $chatMessage->role->value,
                'content' => $chatMessage->content,
            ])
            ->values()
            ->all();

        $workingMessages = [
            ['role' => 'system', 'content' => $this->prompts->system($session)],
            ...$history,
        ];

        $definitions = $this->tools->definitions();
        $maxIterations = max(1, (int) config('chatbot.chat.max_tool_iterations', 6));
        $toolCallCount = 0;
        $createdOrder = null;

        for ($iteration = 0; $iteration < $maxIterations; $iteration++) {
            try {
                $completion = $this->ai->complete($workingMessages, $definitions);
            } catch (AiServiceException) {
                return $this->storeAssistant(
                    $session,
                    (string) config('chatbot.chat.fallback_reply'),
                    ['error' => 'ai_service_unavailable'],
                );
            } catch (Throwable $exception) {
                Log::error('chat.orchestrator_failed', ['error' => $exception::class]);

                return $this->storeAssistant(
                    $session,
                    (string) config('chatbot.chat.fallback_reply'),
                    ['error' => 'orchestrator_failed'],
                );
            }

            if (! $completion->hasToolCalls()) {
                $content = $this->sanitizer->text($completion->content, 4000);

                if ($content === '') {
                    $content = (string) config('chatbot.chat.fallback_reply');
                }

                $metadata = [
                    'finish_reason' => $completion->finishReason,
                    'usage' => $completion->usage,
                ];

                if (is_array($createdOrder) && isset($createdOrder['order_number'])) {
                    $metadata['order'] = [
                        'order_number' => $createdOrder['order_number'],
                        'status_label' => $createdOrder['status_label'] ?? null,
                        'total' => $createdOrder['total'] ?? null,
                        'currency' => $createdOrder['currency'] ?? config('payments.currency'),
                        'estimated_ready_human' => $createdOrder['estimated_ready_human'] ?? null,
                    ];
                }

                return $this->storeAssistant($session, $content, $metadata);
            }

            $workingMessages[] = $this->assistantToolCallMessage($completion);

            foreach ($completion->toolCalls as $toolCall) {
                $toolCallCount++;

                if ($toolCallCount > 12) {
                    return $this->storeAssistant(
                        $session,
                        (string) config('chatbot.chat.handoff_reply'),
                        ['error' => 'tool_call_limit_exceeded'],
                    );
                }

                $result = $this->tools->run($session, $toolCall->name, $toolCall->arguments);

                if ($toolCall->name === 'create_order' && ($result['ok'] ?? false) && is_array($result['data'] ?? null)) {
                    $createdOrder = $result['data'];
                }

                $workingMessages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $toolCall->id,
                    'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        ?: '{"ok":false,"error":"No se pudo serializar el resultado."}',
                ];
            }
        }

        return $this->storeAssistant(
            $session,
            (string) config('chatbot.chat.handoff_reply'),
            ['error' => 'max_iterations_reached'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function assistantToolCallMessage(AiCompletion $completion): array
    {
        return [
            'role' => 'assistant',
            'content' => $completion->content,
            'tool_calls' => array_map(
                fn (AiToolCall $call): array => [
                    'id' => $call->id,
                    'type' => 'function',
                    'function' => [
                        'name' => $call->name,
                        'arguments' => $call->rawArguments,
                    ],
                ],
                $completion->toolCalls,
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function storeAssistant(ChatSession $session, string $content, array $metadata = []): ChatMessage
    {
        $message = $session->messages()->create([
            'role' => ChatRole::Assistant,
            'content' => $content,
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);

        $session->forceFill(['last_activity_at' => now()])->save();

        return $message;
    }
}
