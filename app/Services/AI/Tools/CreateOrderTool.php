<?php

namespace App\Services\AI\Tools;

use App\Enums\PaymentMethod;
use App\Models\ChatSession;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Validation\Rule;

class CreateOrderTool extends AbstractChatTool
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
    ) {}

    public function name(): string
    {
        return 'create_order';
    }

    public function description(): string
    {
        return 'Crea el pedido después de que el cliente confirmó explícitamente el resumen. '
            .'Verifica stock, calcula precios en el servidor y genera la orden y el pago pendiente. '
            .'No la uses sin un "sí" del cliente ni sin nombre, teléfono y modalidad.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'customer_name' => [
                    'type' => 'string',
                    'description' => 'Nombre del cliente.',
                ],
                'customer_phone' => [
                    'type' => 'string',
                    'description' => 'Teléfono de contacto del cliente.',
                ],
                'fulfillment_type' => [
                    'type' => 'string',
                    'description' => 'Modalidad del pedido.',
                    'enum' => ['delivery', 'pickup'],
                ],
                'delivery_zone_id' => [
                    'type' => 'integer',
                    'description' => 'ID de la zona de delivery (obligatorio si es delivery).',
                ],
                'delivery_address' => [
                    'type' => 'string',
                    'description' => 'Dirección exacta (obligatoria si es delivery).',
                ],
                'items' => [
                    'type' => 'array',
                    'description' => 'Productos elegidos por el cliente.',
                    'minItems' => 1,
                    'maxItems' => 20,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'menu_item_id' => ['type' => 'integer'],
                            'quantity' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 20],
                        ],
                        'required' => ['menu_item_id', 'quantity'],
                        'additionalProperties' => false,
                    ],
                ],
                'payment_method' => [
                    'type' => 'string',
                    'description' => 'Método de pago elegido.',
                    'enum' => array_map(fn (PaymentMethod $method): string => $method->value, PaymentMethod::available()),
                ],
                'notes' => [
                    'type' => 'string',
                    'description' => 'Indicaciones opcionales (sin datos sensibles).',
                ],
                'customer_confirmed' => [
                    'type' => 'boolean',
                    'description' => 'Debe ser true únicamente si el cliente confirmó el resumen.',
                ],
            ],
            'required' => [
                'customer_name',
                'customer_phone',
                'fulfillment_type',
                'items',
                'payment_method',
                'customer_confirmed',
            ],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $arguments, ChatSession $session): array
    {
        $data = $this->validate($arguments, [
            'customer_name' => ['required', 'string', 'min:2', 'max:80'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:20', 'regex:/^[0-9+\-().\s]+$/'],
            'fulfillment_type' => ['required', Rule::in(['delivery', 'pickup'])],
            'delivery_zone_id' => ['nullable', 'integer', 'min:1'],
            'delivery_address' => ['nullable', 'string', 'max:240', 'required_if:fulfillment_type,delivery'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:300'],
            'customer_confirmed' => ['required', 'boolean', 'accepted'],
        ], [
            'customer_confirmed.accepted' => 'El cliente debe confirmar explícitamente el pedido antes de crearlo.',
            'delivery_address.required_if' => 'Para delivery necesito una dirección exacta.',
            'items.required' => 'El pedido debe incluir al menos un producto.',
            'payment_method.*' => 'El método de pago no es válido.',
        ]);

        $order = $this->orders->createFromChat($session, $data);
        $payment = $order->payments->sortByDesc('id')->first();

        return [
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'total' => (float) $order->total,
            'subtotal' => (float) $order->subtotal,
            'delivery_fee' => (float) $order->delivery_fee,
            'currency' => config('payments.currency', 'USD'),
            'fulfillment_type' => $order->fulfillment_type->value,
            'fulfillment_label' => $order->fulfillment_type->label(),
            'delivery_address' => $order->delivery_address,
            'estimated_ready_at' => $order->estimated_ready_at?->toIso8601String(),
            'estimated_ready_human' => $order->estimated_ready_at
                ?->locale('es')
                ->translatedFormat('g:i a'),
            'items' => $order->items->map(fn ($item): array => [
                'name' => $item->item_name,
                'quantity' => $item->quantity,
                'line_total' => (float) $item->line_total,
            ])->values()->all(),
            'payment' => $payment === null ? null : [
                'method' => $payment->method->value,
                'label' => $payment->method->label(),
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'amount' => (float) $payment->amount,
                'instructions' => $this->payments->instructionsText($payment),
            ],
            'message' => 'Pedido registrado correctamente. No confirmes el pago: el equipo lo valida.',
        ];
    }
}
