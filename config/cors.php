<?php

$allowedOrigins = array_values(array_filter(
    array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))),
    static fn (string $origin): bool => $origin !== '',
));

foreach ($allowedOrigins as $origin) {
    if (str_contains($origin, '*')) {
        throw new \InvalidArgumentException('CORS_ALLOWED_ORIGINS must contain explicit origins only; wildcards are not allowed.');
    }
}

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PATCH'],
    'allowed_origins' => $allowedOrigins,
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Requested-With'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
