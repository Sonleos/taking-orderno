<?php

use App\Services\AI\Tools\CheckItemStockTool;
use App\Services\AI\Tools\CreateOrderTool;
use App\Services\AI\Tools\EstimatePreparationTimeTool;
use App\Services\AI\Tools\GetMenuTool;
use App\Services\AI\Tools\GetOrderStatusTool;
use App\Services\AI\Tools\GetPaymentInstructionsTool;
use App\Services\AI\Tools\ListDeliveryZonesTool;

return [

    /*
    |--------------------------------------------------------------------------
    | Datos públicos del negocio
    |--------------------------------------------------------------------------
    | Esta información se inyecta en el prompt del agente y se muestra al
    | cliente. No coloque aquí secretos, claves ni credenciales.
    */
    'business' => [
        'name' => env('BUSINESS_NAME', 'Orderno'),
        'phone' => env('BUSINESS_PHONE', '+58 412-000-0000'),
        'whatsapp' => env('BUSINESS_WHATSAPP', '+58 412-000-0000'),
        'address' => env('BUSINESS_ADDRESS', 'Av. Principal, Local 1, Caracas'),
        'hours' => env('BUSINESS_HOURS', 'Lunes a domingo, 11:00 a 21:00'),
        'pickup_instructions' => env(
            'BUSINESS_PICKUP_INSTRUCTIONS',
            'Retira tu pedido en el mostrador indicando tu número de orden.'
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Motor de estimación de tiempos
    |--------------------------------------------------------------------------
    */
    'prep' => [
        'base_minutes' => (int) env('KITCHEN_BASE_MINUTES', 15),
        'minutes_per_order' => (int) env('KITCHEN_MINUTES_PER_ORDER', 4),
        'minutes_per_item' => (int) env('KITCHEN_MINUTES_PER_ITEM', 2),
        'max_extra_minutes' => (int) env('KITCHEN_MAX_EXTRA_MINUTES', 45),
        'range_minutes' => 5,
        'round_to_minutes' => 5,
        'delivery_buffer_minutes' => (int) env('DELIVERY_BUFFER_MINUTES', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Conversación y orquestador
    |--------------------------------------------------------------------------
    */
    'chat' => [
        'max_message_length' => 1500,
        'max_history_messages' => 24,
        'max_tool_iterations' => 6,
        'temperature' => 0.3,
        'max_tokens' => 900,
        'log_message_content' => (bool) env('CHATBOT_LOG_MESSAGES', false),
        'fallback_reply' => 'Disculpa, no pude procesar tu mensaje en este momento. '
            .'¿Puedes intentarlo de nuevo o escribirnos por WhatsApp?',
        'handoff_reply' => 'Para casos especiales, escríbenos por WhatsApp y te atenderá una persona del equipo.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Límites de uso (antiabuso)
    |--------------------------------------------------------------------------
    */
    'rate_limits' => [
        'chat_per_minute' => (int) env('CHATBOT_RATE_PER_MINUTE', 12),
        'chat_per_day' => (int) env('CHATBOT_RATE_PER_DAY', 300),
        'tracking_per_minute' => (int) env('TRACKING_RATE_PER_MINUTE', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Herramientas expuestas al modelo (allow-list)
    |--------------------------------------------------------------------------
    | El modelo solo puede invocar las clases registradas aquí. Nunca se
    | ejecutan nombres de herramientas construidos a partir del texto del
    | usuario.
    */
    'tools' => [
        GetMenuTool::class,
        CheckItemStockTool::class,
        ListDeliveryZonesTool::class,
        EstimatePreparationTimeTool::class,
        CreateOrderTool::class,
        GetOrderStatusTool::class,
        GetPaymentInstructionsTool::class,
    ],

];
