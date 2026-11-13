<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::AwaitingConfirmation => 'Por confirmar',
            self::Confirmed => 'Confirmado',
            self::Failed => 'Fallido',
            self::Refunded => 'Reembolsado',
        };
    }
}
