<?php

namespace App\Services\Delivery;

use App\Models\DeliveryZone;
use Illuminate\Support\Collection;

class DeliveryService
{
    /**
     * @return Collection<int, DeliveryZone>
     */
    public function activeZones(): Collection
    {
        return DeliveryZone::query()->active()->orderBy('fee')->orderBy('name')->get();
    }

    public function findActiveZone(int $id): ?DeliveryZone
    {
        return DeliveryZone::query()->active()->find($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function toolPayload(): array
    {
        return [
            'zones' => $this->activeZones()->map(fn (DeliveryZone $zone): array => [
                'id' => $zone->id,
                'name' => $zone->name,
                'fee' => (float) $zone->fee,
                'estimated_delivery_minutes' => $zone->estimated_minutes,
            ])->values()->all(),
            'currency' => config('payments.currency', 'USD'),
            'pickup' => [
                'address' => config('chatbot.business.address'),
                'instructions' => config('chatbot.business.pickup_instructions'),
            ],
        ];
    }
}
