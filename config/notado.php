<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Allowed e-mail domains
    |--------------------------------------------------------------------------
    |
    | Only people with an address on one of these domains may sign up, e.g.
    | "acme.com,acme.com.br". Leave empty to allow any domain.
    |
    */

    'allowed_email_domains' => array_values(array_filter(array_map(
        fn (string $domain) => strtolower(trim($domain)),
        explode(',', (string) env('NOTADO_ALLOWED_EMAIL_DOMAINS', '')),
    ))),

];
