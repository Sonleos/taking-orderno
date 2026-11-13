<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error de negocio mostrable al cliente (stock, zona, pedido no encontrado).
 * El mensaje debe ser seguro para devolver al modelo/chat.
 */
class BusinessRuleException extends RuntimeException {}
