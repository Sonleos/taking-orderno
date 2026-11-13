<?php

namespace App\Services\AI;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidToolArguments;
use App\Models\ChatSession;
use App\Models\ChatToolInvocation;
use App\Services\AI\Tools\ChatTool;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Log;
use Throwable;

class ToolRegistry
{
    /** @var array<string, ChatTool>|null */
    private ?array $tools = null;

    public function __construct(private readonly Container $container) {}

    /**
     * Definiciones enviadas a DeepSeek. Solo se exponen las clases listadas
     * en config/chatbot.php (allow-list).
     *
     * @return list<array<string, mixed>>
     */
    public function definitions(): array
    {
        return array_values(array_map(
            fn (ChatTool $tool): array => [
                'type' => 'function',
                'function' => [
                    'name' => $tool->name(),
                    'description' => $tool->description(),
                    'parameters' => $tool->parameters(),
                ],
            ],
            $this->tools(),
        ));
    }

    /**
     * Ejecuta una herramienta por nombre. Nunca se resuelve una clase a
     * partir de texto libre enviado por el usuario.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function run(ChatSession $session, string $name, array $arguments): array
    {
        $startedAt = hrtime(true);
        $tool = $this->tools()[$name] ?? null;
        $succeeded = false;
        $error = null;

        if ($tool === null) {
            return ['ok' => false, 'error' => 'La herramienta solicitada no está disponible.'];
        }

        try {
            $result = $tool->handle($arguments, $session);

            if (! is_array($result)) {
                throw new BusinessRuleException('La herramienta devolvió un resultado inválido.');
            }

            $response = ['ok' => true, 'data' => $result];
            $succeeded = true;
        } catch (InvalidToolArguments|BusinessRuleException $exception) {
            $error = $exception->getMessage();
            $response = ['ok' => false, 'error' => $error];
        } catch (Throwable $exception) {
            Log::error('chat.tool_failed', [
                'tool' => $name,
                'session' => $session->uuid,
                'error' => $exception::class,
            ]);

            $error = 'No se pudo completar la consulta.';
            $response = ['ok' => false, 'error' => $error];
        } finally {
            $this->recordInvocation(
                session: $session,
                toolName: $name,
                arguments: $arguments,
                succeeded: $succeeded,
                error: $error,
                durationMs: (int) ((hrtime(true) - $startedAt) / 1_000_000),
            );
        }

        return $response;
    }

    /**
     * @return array<string, ChatTool>
     */
    private function tools(): array
    {
        if ($this->tools !== null) {
            return $this->tools;
        }

        $this->tools = [];

        foreach ((array) config('chatbot.tools', []) as $toolClass) {
            if (! is_string($toolClass) || ! is_a($toolClass, ChatTool::class, true)) {
                continue;
            }

            /** @var ChatTool $tool */
            $tool = $this->container->make($toolClass);
            $this->tools[$tool->name()] = $tool;
        }

        return $this->tools;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function recordInvocation(
        ChatSession $session,
        string $toolName,
        array $arguments,
        bool $succeeded,
        ?string $error,
        int $durationMs,
    ): void {
        try {
            ChatToolInvocation::query()->create([
                'chat_session_id' => $session->id,
                'tool_name' => $toolName,
                'arguments_hash' => hash(
                    'sha256',
                    $session->uuid.'|'.$toolName.'|'.json_encode($arguments, JSON_UNESCAPED_UNICODE),
                ),
                'succeeded' => $succeeded,
                'error' => $error !== null ? mb_substr($error, 0, 255) : null,
                'duration_ms' => $durationMs,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('chat.tool_audit_failed', ['error' => $exception::class]);
        }
    }
}
