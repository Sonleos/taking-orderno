<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy
    |--------------------------------------------------------------------------
    | La interfaz carga CSS y JS desde /public, por lo que no se requiere
    | 'unsafe-inline'. Si agrega recursos externos, actualice esta política.
    */
    'csp' => env(
        'SECURITY_CSP',
        "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; "
        ."img-src 'self' data:; font-src 'self'; style-src 'self'; script-src 'self'; "
        ."connect-src 'self'; object-src 'none'"
    ),

    'hsts' => (bool) env('SECURITY_HSTS', false),

];
