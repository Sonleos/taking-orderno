<?php

namespace App\Services\Security;

use Illuminate\Support\Str;

/**
 * Normaliza entradas no confiables antes de validarlas o almacenarlas.
 *
 * Importante: NO aplicamos htmlspecialchars() al guardar. El escape se hace
 * en la vista con {{ }} para evitar doble escape y conservar el texto plano.
 */
class InputSanitizer
{
    public function text(?string $value, int $maxLength = 1500): string
    {
        if ($value === null) {
            return '';
        }

        $value = str_replace("\0", '', $value);
        $value = strip_tags($value);
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        // Elimina caracteres de control, conservando saltos de línea y tabuladores.
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? '';
        $value = trim($value);

        return Str::limit($value, $maxLength, '');
    }

    public function singleLine(?string $value, int $maxLength = 255): string
    {
        $value = $this->text($value, $maxLength);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    public function name(?string $value): string
    {
        return $this->singleLine($value, 80);
    }

    public function address(?string $value): string
    {
        return $this->singleLine($value, 240);
    }

    /**
     * Conserva únicamente caracteres válidos de teléfono.
     */
    public function phone(?string $value): string
    {
        $value = $this->singleLine($value, 20);

        return trim(preg_replace('/[^0-9+\-().\s]/', '', $value) ?? '');
    }

    public function orderNumber(?string $value): string
    {
        return Str::upper($this->singleLine($value, 24));
    }

    public function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    public function maskPhone(?string $value): string
    {
        $digits = $this->digits($value);

        if ($digits === '') {
            return '***';
        }

        return str_repeat('*', max(0, strlen($digits) - 4)).substr($digits, -4);
    }
}
