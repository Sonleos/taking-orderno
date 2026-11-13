<?php

namespace App\Http\Requests;

use App\Services\Security\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sanitizer = app(InputSanitizer::class);

        $this->merge([
            'message' => $sanitizer->text(
                $this->input('message'),
                (int) config('chatbot.chat.max_message_length', 1500),
            ),
        ]);
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:'.(int) config('chatbot.chat.max_message_length', 1500)],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Escribe un mensaje para continuar.',
            'message.max' => 'El mensaje es demasiado largo. Intenta con uno más corto.',
        ];
    }
}
