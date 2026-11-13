<?php

namespace App\Services\AI\Tools;

use App\Exceptions\BusinessRuleException;
use App\Models\ChatSession;
use App\Services\Delivery\DeliveryService;
use App\Services\Orders\PreparationTimeService;
use Illuminate\Validation\Rule;

class EstimatePreparationTimeTool extends AbstractChatTool
{
    public function __construct(
        private readonly PreparationTimeService $preparationTime,
        private readonly DeliveryService $delivery,
    ) {}

    public function name(): string
    {
        return 'estimate_preparation_time';
    }

    public function description(): string
    {
        return 'Calcula el tiempo estimado de preparación/entrega según la cola real de pedidos. '
            .'Úsalo cuando el cliente pregunte cuánto tarda.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'fulfillment_type' => [
                    'type' => 'string',
                    'description' => 'delivery o pickup.',
                    'enum' => ['delivery', 'pickup'],
                ],
                'delivery_zone_id' => [
                    'type' => 'integer',
                    'description' => 'ID de la zona si es delivery, obtenido de list_delivery_zones.',
                ],
            ],
            'required' => [],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $arguments, ChatSession $session): array
    {
        $data = $this->validate($arguments, [
            'fulfillment_type' => ['nullable', Rule::in(['delivery', 'pickup'])],
            'delivery_zone_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $fulfillment = $data['fulfillment_type'] ?? 'pickup';
        $zone = null;

        if ($fulfillment === 'delivery' && isset($data['delivery_zone_id'])) {
            $zone = $this->delivery->findActiveZone((int) $data['delivery_zone_id']);

            if ($zone === null) {
                throw new BusinessRuleException('Esa zona de delivery no está disponible.');
            }
        }

        $estimate = $this->preparationTime->estimate($zone);

        return [
            'fulfillment_type' => $fulfillment,
            'min_minutes' => $estimate['min_minutes'],
            'max_minutes' => $estimate['max_minutes'],
            'ready_at' => $estimate['ready_at']->toIso8601String(),
            'ready_at_human' => $estimate['ready_at']->locale('es')->translatedFormat('g:i a'),
            'queue_orders' => $estimate['queue_orders'],
            'queue_items' => $estimate['queue_items'],
            'message' => "Tiempo estimado: {$estimate['min_minutes']} a {$estimate['max_minutes']} minutos.",
        ];
    }
}
