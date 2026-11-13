<?php

namespace App\Services\AI\Tools;

use App\Models\ChatSession;
use App\Services\Delivery\DeliveryService;

class ListDeliveryZonesTool extends AbstractChatTool
{
    public function __construct(private readonly DeliveryService $delivery) {}

    public function name(): string
    {
        return 'list_delivery_zones';
    }

    public function description(): string
    {
        return 'Lista las zonas de delivery disponibles, su costo y tiempo estimado, '
            .'además de los datos para retirar en el local.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => (object) [],
            'required' => [],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $arguments, ChatSession $session): array
    {
        return $this->delivery->toolPayload();
    }
}
