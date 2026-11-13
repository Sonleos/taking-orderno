<?php

namespace App\Services\AI\Tools;

use App\Exceptions\InvalidToolArguments;
use Illuminate\Support\Facades\Validator;

abstract class AbstractChatTool implements ChatTool
{
    /**
     * Valida los argumentos y devuelve solo los campos permitidos.
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @return array<string, mixed>
     */
    protected function validate(array $arguments, array $rules, array $messages = []): array
    {
        $validator = Validator::make($arguments, $rules, $messages);

        if ($validator->fails()) {
            throw new InvalidToolArguments(
                'Datos incompletos o inválidos: '.$validator->errors()->first(),
            );
        }

        return $validator->validated();
    }
}
