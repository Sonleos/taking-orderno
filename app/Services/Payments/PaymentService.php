<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\PreparationTimeService;
use App\Services\Security\InputSanitizer;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly PreparationTimeService $preparationTime,
        private readonly InputSanitizer $sanitizer,
    ) {}

    public function createForOrder(Order $order, PaymentMethod $method): Payment
    {
        $this->ensureMethodEnabled($method);

        $existing = $order->payments()
            ->where('method', $method->value)
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::AwaitingConfirmation])
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $instructions = $this->buildInstructions($order, $method);

        return $order->payments()->create([
            'method' => $method,
            'status' => $method->requiresManualConfirmation()
                ? PaymentStatus::AwaitingConfirmation
                : PaymentStatus::Pending,
            'amount' => $order->total,
            'instructions' => $this->asText($instructions),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildInstructions(Order $order, PaymentMethod $method): array
    {
        $this->ensureMethodEnabled($method);

        $methodConfig = (array) config("payments.methods.{$method->value}", []);
        $amount = $this->formatMoney($order->total);
        $businessPhone = config('chatbot.business.phone');
        $currency = config('payments.currency', 'USD');

        $steps = match ($method) {
            PaymentMethod::PagoMovil => [
                'Abre tu aplicación bancaria y selecciona «Pago Móvil».',
                'Banco: '.($methodConfig['bank'] ?? 'No configurado'),
                'Teléfono: '.($methodConfig['phone'] ?? 'No configurado'),
                'Cédula/RIF: '.($methodConfig['id_number'] ?? 'No configurado'),
                'Titular: '.($methodConfig['holder'] ?? 'No configurado'),
                "Monto: {$amount}",
                "Envía el comprobante por WhatsApp al {$businessPhone} indicando la orden {$order->order_number}.",
                'El pedido se confirma cuando el equipo valide el pago.',
            ],
            PaymentMethod::Transferencia => [
                'Realiza una transferencia bancaria a la cuenta del local.',
                'Banco: '.($methodConfig['bank'] ?? 'No configurado'),
                'Cuenta: '.($methodConfig['account_number'] ?? 'No configurado'),
                'RIF: '.($methodConfig['id_number'] ?? 'No configurado'),
                'Titular: '.($methodConfig['holder'] ?? 'No configurado'),
                "Monto: {$amount}",
                "Concepto: Orden {$order->order_number}",
                "Envía el comprobante por WhatsApp al {$businessPhone}.",
                'El pedido se confirma cuando el equipo valide el pago.',
            ],
            PaymentMethod::Efectivo => [
                "Paga {$amount} al recibir tu pedido.",
                $methodConfig['note'] ?? 'Ten el monto listo; si necesitas vuelto, indícalo al repartidor.',
            ],
            PaymentMethod::PuntoVenta => [
                "Paga {$amount} al recibir tu pedido.",
                $methodConfig['note'] ?? 'El repartidor lleva punto de venta.',
            ],
        };

        if ($currency !== 'VES') {
            $steps[] = 'Si pagas en bolívares, confirma la tasa del día con el local antes de transferir.';
        }

        return [
            'method' => $method->value,
            'label' => $method->label(),
            'amount' => $amount,
            'amount_raw' => (float) $order->total,
            'currency' => $currency,
            'order_number' => $order->order_number,
            'reference_required' => $method->requiresReference(),
            'manual_confirmation' => $method->requiresManualConfirmation(),
            'steps' => $steps,
            'expires_in_minutes' => (int) config('payments.payment_ttl_minutes', 30),
        ];
    }

    /**
     * @param  array<string, mixed>  $instructions
     */
    public function asText(array $instructions): string
    {
        return $instructions['label'].' — '.$instructions['amount']."\n"
            .implode("\n", array_map(
                fn (string $step, int $index): string => ($index + 1).'. '.$step,
                $instructions['steps'],
                array_keys($instructions['steps']),
            ));
    }

    public function instructionsText(Payment $payment): string
    {
        if (is_string($payment->instructions) && $payment->instructions !== '') {
            return $payment->instructions;
        }

        $payment->loadMissing('order');

        return $this->asText($this->buildInstructions($payment->order, $payment->method));
    }

    /**
     * Confirmación manual del pago por parte del personal. Esta operación
     * NUNCA se expone al chatbot ni al cliente.
     */
    public function confirm(Payment $payment, ?string $reference = null, string $changedBy = 'staff'): Payment
    {
        return DB::transaction(function () use ($payment, $reference, $changedBy): Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->status === PaymentStatus::Confirmed) {
                return $lockedPayment->fresh(['order']);
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Confirmed,
                'reference' => $reference !== null
                    ? $this->sanitizer->singleLine($reference, 60)
                    : $lockedPayment->reference,
                'confirmed_at' => now(),
            ]);

            $order = Order::query()->lockForUpdate()->findOrFail($lockedPayment->order_id);

            if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Draft], true)) {
                $from = $order->status;
                $estimate = $this->preparationTime->estimate($order->deliveryZone);

                $order->update([
                    'status' => OrderStatus::Confirmed,
                    'confirmed_at' => now(),
                    'estimated_ready_at' => $estimate['ready_at'],
                ]);

                $order->statusHistories()->create([
                    'from_status' => $from,
                    'to_status' => OrderStatus::Confirmed,
                    'changed_by' => $changedBy,
                    'note' => 'Pago validado manualmente.',
                    'created_at' => now(),
                ]);
            }

            return $lockedPayment->fresh(['order']);
        });
    }

    public function markFailed(Payment $payment, string $changedBy = 'system'): Payment
    {
        $payment->update([
            'status' => PaymentStatus::Failed,
        ]);

        return $payment->fresh();
    }

    private function ensureMethodEnabled(PaymentMethod $method): void
    {
        if (! (bool) config("payments.methods.{$method->value}.enabled", false)) {
            throw new BusinessRuleException('Ese método de pago no está disponible en este momento.');
        }
    }

    private function formatMoney(float|int|string $amount): string
    {
        $symbol = (string) config('payments.currency_symbol', '$');
        $currency = (string) config('payments.currency', 'USD');

        return $symbol.' '.number_format((float) $amount, 2, ',', '.').' '.$currency;
    }
}
