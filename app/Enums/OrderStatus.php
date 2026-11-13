<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::PendingPayment => 'Pendiente de pago',
            self::Confirmed => 'Confirmado',
            self::Preparing => 'En preparación',
            self::Ready => 'Listo',
            self::OutForDelivery => 'En camino',
            self::Completed => 'Completado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    public function occupiesKitchen(): bool
    {
        return in_array($this, [self::Confirmed, self::Preparing], true);
    }

    /**
     * Estados visibles para el cliente en el seguimiento público.
     *
     * @return list<self>
     */
    public static function trackable(): array
    {
        return [
            self::PendingPayment,
            self::Confirmed,
            self::Preparing,
            self::Ready,
            self::OutForDelivery,
            self::Completed,
            self::Cancelled,
        ];
    }
}
