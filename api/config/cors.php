<?php

$rawOrigins = array_values(array_filter(array_map('trim', explode(
    ',',
    env('FRONTEND_URLS', env('FRONTEND_URL', 'http://localhost:3000'))
))));

$expandedOrigins = [];
foreach ($rawOrigins as $origin) {
    $expandedOrigins[] = $origin;
    if (preg_match('#^(https?://)www\.(.+)$#i', $origin, $m)) {
        $expandedOrigins[] = $m[1].$m[2];
    } elseif (preg_match('#^(https?://)(?!localhost|127\.0\.0\.1)(.+)$#i', $origin, $m)) {
        $expandedOrigins[] = $m[1].'www.'.$m[2];
    }
}

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique($expandedOrigins)),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => false,

];
