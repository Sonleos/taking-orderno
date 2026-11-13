<?php

namespace App\Services\AI\Tools;

use App\Models\ChatSession;
use App\Services\Orders\OrderService;

class GetOrderStatusTool extends AbstractChatTool
{
    public function __construct(private readonly OrderService $orders) {}

    public function name(): string
    {
        return 'get_order_status';
    }

    public function description(): string
    {
        return 'Consulta el estado de un pedido. Requiere número de orden y teléfono del cliente '
            .'para proteger la privacidad.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'order_number' => [
                    'type' => 'string',
                    'description' => 'Número de orden, por ejemplo ORD-261113-ABC123.',
                ],
                'phone' => [
                    'type' => 'string',
                    'description' => 'Teléfono con el que se registró el pedido.',
                ],
            ],
            'required' => ['order_number', 'phone'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $arguments, ChatSession $session): array
    {
        $data = $this->validate($arguments, [
            'order_number' => ['required', 'string', 'max:24'],
            'phone' => ['required', 'string', 'min:7', 'max:20'],
        ]);

        $order = $this->orders->findForTracking($data['order_number'], $data['phone']);

        if ($order === null) {
            return [
                'found' => false,
                'message' => 'No encontramos un pedido con ese número y teléfono. Verifica los datos.',
            ];
        }

        $payment = $order->payments->sortByDesc('id')->first();

        return [
            'found' => true,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'fulfillment_type' => $order->fulfillment_type->label(),
            'total' => (float) $order->total,
            'currency' => config('payments.currency', 'USD'),
            'estimated_ready_at' => $order->estimated_ready_at?->toIso8601String(),
            'estimated_ready_human' => $order->estimated_ready_at
                ?->locale('es')
                ->translatedFormat('g:i a'),
            'items' => $order->items->map(fn ($item): array => [
                'name' => $item->item_name,
                'quantity' => $item->quantity,
            ])->values()->all(),
            'payment' => $payment === null ? null : [
                'method' => $payment->method->label(),
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'amount' => (float) $payment->amount,
            ],
            'is_final' => $order->status->isFinal(),
        ];
    }
}
