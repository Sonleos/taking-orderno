<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Moneda
    |--------------------------------------------------------------------------
    */
    'currency' => env('PAYMENT_CURRENCY', 'USD'),
    'currency_symbol' => env('PAYMENT_CURRENCY_SYMBOL', '$'),
    'locale' => env('PAYMENT_LOCALE', 'es_VE'),

    /*
    |--------------------------------------------------------------------------
    | Datos del comercio (públicos para el cliente)
    |--------------------------------------------------------------------------
    | Se usan para construir las instrucciones de pago. No almacene aquí
    | claves API, contraseñas ni datos de tarjetas.
    */
    'business' => [
        'legal_name' => env('BUSINESS_LEGAL_NAME', 'Orderno C.A.'),
        'rif' => env('BUSINESS_RIF', 'J-00000000-0'),
        'email' => env('BUSINESS_EMAIL', 'pagos@example.com'),
    ],

    'methods' => [

        'pago_movil' => [
            'enabled' => (bool) env('PAYMENT_PAGO_MOVIL_ENABLED', true),
            'bank' => env('PAGO_MOVIL_BANK', 'Banco de Venezuela'),
            'phone' => env('PAGO_MOVIL_PHONE', '0412-0000000'),
            'id_number' => env('PAGO_MOVIL_ID', 'V-00000000'),
            'holder' => env('PAGO_MOVIL_HOLDER', 'Orderno C.A.'),
        ],

        'transferencia' => [
            'enabled' => (bool) env('PAYMENT_TRANSFER_ENABLED', true),
            'bank' => env('TRANSFER_BANK', 'Banesco'),
            'account_number' => env('TRANSFER_ACCOUNT', '0134-0000-00-0000000000'),
            'id_number' => env('TRANSFER_ID', 'J-00000000-0'),
            'holder' => env('TRANSFER_HOLDER', 'Orderno C.A.'),
        ],

        'efectivo' => [
            'enabled' => (bool) env('PAYMENT_CASH_ENABLED', true),
            'note' => env('PAYMENT_CASH_NOTE', 'Paga al recibir tu pedido. Indica si necesitas vuelto.'),
        ],

        'punto_venta' => [
            'enabled' => (bool) env('PAYMENT_CARD_ENABLED', true),
            'note' => env('PAYMENT_CARD_NOTE', 'El repartidor lleva punto de venta. El pago se realiza al recibir.'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Reglas operativas
    |--------------------------------------------------------------------------
    */
    'payment_ttl_minutes' => (int) env('PAYMENT_TTL_MINUTES', 30),

];
