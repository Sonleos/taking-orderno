<?php

namespace App\Services\Orders;

use App\Models\DeliveryZone;
use App\Models\Order;
use Carbon\CarbonInterface;

class PreparationTimeService
{
    /**
     * Calcula la cola real de cocina y el ETA. No usa datos del cliente.
     *
     * @return array{
     *     min_minutes: int,
     *     max_minutes: int,
     *     ready_at: CarbonInterface,
     *     queue_orders: int,
     *     queue_items: int,
     *     delivery_extra_minutes: int
     * }
     */
    public function estimate(
        ?DeliveryZone $zone = null,
        int $additionalItems = 0,
        int $additionalPrepMinutes = 0,
    ): array {
        $row = Order::query()
            ->inKitchenQueue()
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->selectRaw('COUNT(DISTINCT orders.id) as orders_count, COALESCE(SUM(order_items.quantity), 0) as items_count')
            ->first();

        $queueOrders = (int) ($row->orders_count ?? 0);
        $queueItems = (int) ($row->items_count ?? 0);

        $prep = config('chatbot.prep');
        $queueExtra = min(
            (int) $prep['max_extra_minutes'],
            ($queueOrders * (int) $prep['minutes_per_order'])
                + ($queueItems * (int) $prep['minutes_per_item']),
        );

        $deliveryExtra = 0;
        if ($zone !== null) {
            $deliveryExtra = $zone->estimated_minutes + (int) $prep['delivery_buffer_minutes'];
        }

        $rawMinutes = (int) $prep['base_minutes']
            + $queueExtra
            + max(0, $additionalPrepMinutes)
            + $deliveryExtra;

        $roundTo = max(1, (int) $prep['round_to_minutes']);
        $minMinutes = (int) (ceil($rawMinutes / $roundTo) * $roundTo);
        $maxMinutes = $minMinutes + (int) $prep['range_minutes'];

        return [
            'min_minutes' => $minMinutes,
            'max_minutes' => $maxMinutes,
            'ready_at' => now()->addMinutes($minMinutes),
            'queue_orders' => $queueOrders,
            'queue_items' => $queueItems,
            'delivery_extra_minutes' => $deliveryExtra,
        ];
    }
}
