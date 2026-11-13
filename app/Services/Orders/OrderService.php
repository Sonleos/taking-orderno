<?php

namespace App\Services\Orders;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ChatSession;
use App\Models\DeliveryZone;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\Payments\PaymentService;
use App\Services\Security\InputSanitizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class OrderService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PreparationTimeService $preparationTime,
        private readonly InputSanitizer $sanitizer,
    ) {}

    /**
     * Crea un pedido desde el chatbot. Los precios SIEMPRE se recalculan en
     * el servidor; el modelo solo puede enviar IDs y cantidades.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFromChat(ChatSession $session, array $data): Order
    {
        $items = $this->normalizeItems($data['items'] ?? []);
        $customerName = $this->sanitizer->name($data['customer_name'] ?? '');
        $customerPhone = $this->sanitizer->phone($data['customer_phone'] ?? '');
        $notes = $this->sanitizer->text($data['notes'] ?? null, 300);

        if ($customerName === '' || mb_strlen($customerPhone) < 7) {
            throw new BusinessRuleException('Necesito el nombre y un teléfono válido para registrar el pedido.');
        }

        try {
            $fulfillment = FulfillmentType::from((string) ($data['fulfillment_type'] ?? ''));
            $paymentMethod = PaymentMethod::from((string) ($data['payment_method'] ?? ''));
        } catch (Throwable) {
            throw new BusinessRuleException('La modalidad o el método de pago no son válidos.');
        }

        $zone = null;
        $address = null;

        if ($fulfillment === FulfillmentType::Delivery) {
            $zoneId = (int) ($data['delivery_zone_id'] ?? 0);
            $zone = DeliveryZone::query()->active()->find($zoneId);

            if ($zone === null) {
                throw new BusinessRuleException('La zona de delivery seleccionada no está disponible.');
            }

            $address = $this->sanitizer->address($data['delivery_address'] ?? '');

            if ($address === '') {
                throw new BusinessRuleException('Para delivery necesito una dirección exacta.');
            }
        }

        // Idempotencia básica: evita duplicados si el modelo reintenta el tool.
        $recentOrder = Order::query()
            ->whereBelongsTo($session, 'chatSession')
            ->open()
            ->latest('id')
            ->first();

        if ($recentOrder !== null && $recentOrder->created_at->gt(now()->subMinutes(10))) {
            return $recentOrder->load(['items', 'payments', 'deliveryZone']);
        }

        try {
            return DB::transaction(function () use (
                $session,
                $items,
                $customerName,
                $customerPhone,
                $notes,
                $fulfillment,
                $paymentMethod,
                $zone,
                $address,
            ): Order {
                $menuItems = MenuItem::query()
                    ->whereIn('id', $items->keys())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0.0;
                $lines = [];
                $maxPrepMinutes = 0;

                foreach ($items as $menuItemId => $quantity) {
                    /** @var MenuItem|null $menuItem */
                    $menuItem = $menuItems->get($menuItemId);

                    if ($menuItem === null) {
                        throw new BusinessRuleException('Uno de los productos seleccionados ya no existe.');
                    }

                    if (! $menuItem->isAvailableFor($quantity)) {
                        throw new BusinessRuleException(sprintf(
                            'Solo quedan %d unidades de %s.',
                            $menuItem->stock,
                            $menuItem->name,
                        ));
                    }

                    $unitPrice = (float) $menuItem->price;
                    $lineTotal = round($unitPrice * $quantity, 2);
                    $subtotal += $lineTotal;
                    $maxPrepMinutes = max($maxPrepMinutes, $menuItem->prep_minutes);

                    $lines[] = [
                        'menu_item_id' => $menuItem->id,
                        'item_name' => $menuItem->name,
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'line_total' => $lineTotal,
                    ];
                }

                $deliveryFee = $zone !== null ? (float) $zone->fee : 0.0;
                $total = round($subtotal + $deliveryFee, 2);

                $status = $paymentMethod->requiresManualConfirmation()
                    ? OrderStatus::PendingPayment
                    : OrderStatus::Confirmed;

                $estimate = $this->preparationTime->estimate($zone, $items->sum(), $maxPrepMinutes);

                $order = Order::query()->create([
                    'order_number' => $this->generateOrderNumber(),
                    'chat_session_id' => $session->id,
                    'delivery_zone_id' => $zone?->id,
                    'customer_name' => $customerName,
                    'customer_phone' => $customerPhone,
                    'fulfillment_type' => $fulfillment,
                    'status' => $status,
                    'delivery_address' => $address,
                    'notes' => $notes !== '' ? $notes : null,
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'total' => $total,
                    'estimated_ready_at' => $estimate['ready_at'],
                    'confirmed_at' => $status === OrderStatus::Confirmed ? now() : null,
                ]);

                foreach ($lines as $line) {
                    $order->items()->create($line);

                    // El stock se descuenta bajo lock dentro de la transacción.
                    MenuItem::query()->whereKey($line['menu_item_id'])->decrement('stock', $line['quantity']);
                }

                $this->payments->createForOrder($order, $paymentMethod);

                $order->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => $status,
                    'changed_by' => 'chatbot',
                    'note' => 'Pedido creado desde el asistente virtual.',
                    'created_at' => now(),
                ]);

                $session->update([
                    'customer_name' => $customerName,
                    'customer_phone' => $customerPhone,
                    'context' => array_merge($session->context ?? [], [
                        'last_order_id' => $order->id,
                        'last_order_number' => $order->order_number,
                    ]),
                    'last_activity_at' => now(),
                ]);

                return $order->load(['items', 'payments', 'deliveryZone']);
            });
        } catch (BusinessRuleException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new BusinessRuleException(
                'No pudimos registrar el pedido. Intenta de nuevo o contáctanos por WhatsApp.',
                previous: $exception,
            );
        }
    }

    public function findForTracking(string $orderNumber, string $phone): ?Order
    {
        $orderNumber = $this->sanitizer->orderNumber($orderNumber);
        $phoneDigits = $this->sanitizer->digits($phone);

        if ($orderNumber === '' || strlen($phoneDigits) < 7) {
            return null;
        }

        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items', 'payments', 'deliveryZone'])
            ->first();

        if ($order === null) {
            return null;
        }

        $storedDigits = $this->sanitizer->digits($order->customer_phone);

        return hash_equals($storedDigits, $phoneDigits) ? $order : null;
    }

    public function cancel(Order $order, string $reason = 'Cancelado por el local.', string $changedBy = 'system'): Order
    {
        return DB::transaction(function () use ($order, $reason, $changedBy): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status->isFinal()) {
                return $lockedOrder;
            }

            foreach ($lockedOrder->items as $item) {
                if ($item->menu_item_id !== null) {
                    MenuItem::query()->whereKey($item->menu_item_id)->increment('stock', $item->quantity);
                }
            }

            $from = $lockedOrder->status;

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
            ]);

            $lockedOrder->payments()
                ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::AwaitingConfirmation])
                ->update(['status' => PaymentStatus::Failed]);

            $lockedOrder->statusHistories()->create([
                'from_status' => $from,
                'to_status' => OrderStatus::Cancelled,
                'changed_by' => $changedBy,
                'note' => $this->sanitizer->singleLine($reason, 255),
                'created_at' => now(),
            ]);

            return $lockedOrder->fresh(['items', 'payments']);
        });
    }

    /**
     * Agrupa líneas repetidas y valida rangos básicos antes de tocar la BD.
     *
     * @param  array<int, mixed>  $items
     * @return Collection<int, int>
     */
    private function normalizeItems(array $items): Collection
    {
        $normalized = collect($items)
            ->filter(fn ($item): bool => is_array($item)
                && isset($item['menu_item_id'], $item['quantity'])
                && is_numeric($item['menu_item_id'])
                && is_numeric($item['quantity']))
            ->groupBy(fn (array $item): int => (int) $item['menu_item_id'])
            ->map(fn (Collection $group): int => (int) $group->sum('quantity'));

        if ($normalized->isEmpty()) {
            throw new BusinessRuleException('El pedido no tiene productos válidos.');
        }

        if ($normalized->count() > 20) {
            throw new BusinessRuleException('El pedido supera el máximo de 20 productos diferentes.');
        }

        if ($normalized->contains(fn (int $quantity): bool => $quantity < 1 || $quantity > 20)) {
            throw new BusinessRuleException('Cada producto debe tener entre 1 y 20 unidades.');
        }

        return $normalized;
    }

    private function generateOrderNumber(): string
    {
        return 'ORD-'.now()->format('ymd').'-'.Str::upper(substr((string) Str::ulid(), -6));
    }
}
