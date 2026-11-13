<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Argumentos inválidos enviados por el modelo al invocar una herramienta.
 */
class InvalidToolArguments extends RuntimeException {}
