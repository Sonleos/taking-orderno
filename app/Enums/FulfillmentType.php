<?php

namespace App\Enums;

enum FulfillmentType: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Delivery',
            self::Pickup => 'Retiro en local',
        };
    }

    public function requiresAddress(): bool
    {
        return $this === self::Delivery;
    }
}
