<?php

namespace App\Http\Requests;

use App\Services\Security\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class SearchOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sanitizer = app(InputSanitizer::class);

        $this->merge([
            'order_number' => $sanitizer->orderNumber($this->input('order_number')),
            'phone' => $sanitizer->phone($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'order_number' => ['required', 'string', 'max:24', 'regex:/^[A-Z0-9\-]+$/'],
            'phone' => ['required', 'string', 'min:7', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_number.required' => 'Ingresa tu número de orden.',
            'order_number.regex' => 'El número de orden no tiene un formato válido.',
            'phone.required' => 'Ingresa el teléfono con el que hiciste el pedido.',
            'phone.min' => 'El teléfono debe tener al menos 7 dígitos.',
        ];
    }
}
