<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Falla controlada del proveedor de IA. Nunca debe contener la API key
 * ni el prompt completo en su mensaje.
 */
class AiServiceException extends RuntimeException {}
