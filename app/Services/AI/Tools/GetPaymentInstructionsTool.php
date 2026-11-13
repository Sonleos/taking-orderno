<?php

namespace App\Services\AI\Tools;

use App\Enums\PaymentMethod;
use App\Models\ChatSession;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Validation\Rule;

class GetPaymentInstructionsTool extends AbstractChatTool
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
    ) {}

    public function name(): string
    {
        return 'get_payment_instructions';
    }

    public function description(): string
    {
        return 'Devuelve las instrucciones de pago para un pedido verificado (número + teléfono). '
            .'Nunca marca un pago como confirmado.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'order_number' => [
                    'type' => 'string',
                    'description' => 'Número de orden del cliente.',
                ],
                'phone' => [
                    'type' => 'string',
                    'description' => 'Teléfono con el que se registró el pedido.',
                ],
                'payment_method' => [
                    'type' => 'string',
                    'description' => 'Método de pago deseado; opcional si ya existe uno asociado.',
                    'enum' => array_map(fn (PaymentMethod $method): string => $method->value, PaymentMethod::available()),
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
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
        ]);

        $order = $this->orders->findForTracking($data['order_number'], $data['phone']);

        if ($order === null) {
            return [
                'found' => false,
                'message' => 'No encontramos un pedido con ese número y teléfono.',
            ];
        }

        $payment = isset($data['payment_method'])
            ? $this->payments->createForOrder($order, PaymentMethod::from($data['payment_method']))
            : $order->payments->sortByDesc('id')->first();

        if ($payment === null) {
            return [
                'found' => true,
                'message' => 'El pedido no tiene un pago asociado. Contacta al local por WhatsApp.',
            ];
        }

        return [
            'found' => true,
            'order_number' => $order->order_number,
            'payment' => [
                'method' => $payment->method->value,
                'label' => $payment->method->label(),
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'amount' => (float) $payment->amount,
                'currency' => config('payments.currency', 'USD'),
                'reference_required' => $payment->method->requiresReference(),
                'instructions' => $this->payments->instructionsText($payment),
            ],
            'warning' => 'No confirmes el pago. Solo el personal puede validar el comprobante.',
        ];
    }
}
