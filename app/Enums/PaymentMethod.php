<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case PagoMovil = 'pago_movil';
    case Transferencia = 'transferencia';
    case Efectivo = 'efectivo';
    case PuntoVenta = 'punto_venta';

    public function label(): string
    {
        return match ($this) {
            self::PagoMovil => 'Pago Móvil',
            self::Transferencia => 'Transferencia bancaria',
            self::Efectivo => 'Efectivo',
            self::PuntoVenta => 'Punto de venta a domicilio',
        };
    }

    /**
     * ¿El cliente debe enviar un comprobante y esperar validación humana?
     */
    public function requiresManualConfirmation(): bool
    {
        return in_array($this, [self::PagoMovil, self::Transferencia], true);
    }

    public function requiresReference(): bool
    {
        return $this->requiresManualConfirmation();
    }

    /**
     * Métodos ofrecidos por el chatbot, en orden de presentación.
     *
     * @return list<self>
     */
    public static function available(): array
    {
        return [self::PagoMovil, self::Efectivo, self::Transferencia, self::PuntoVenta];
    }
}
