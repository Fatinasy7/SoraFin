<?php

use App\Http\Middleware\AuthenticatePenggunaSession;
use App\Http\Middleware\RequireActiveConsent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

$trustedProxySetting = $_SERVER['TRUSTED_PROXIES']
    ?? $_ENV['TRUSTED_PROXIES']
    ?? getenv('TRUSTED_PROXIES');
$trustedProxySetting = is_string($trustedProxySetting) ? $trustedProxySetting : '';
$trustedProxies = array_values(array_filter(
    array_map('trim', explode(',', $trustedProxySetting)),
    static fn (string $proxy): bool => $proxy !== '',
));

foreach ($trustedProxies as $proxy) {
    if (str_contains($proxy, '*')) {
        throw new InvalidArgumentException('TRUSTED_PROXIES must contain explicit IP addresses or CIDR ranges; wildcards are not allowed.');
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) use ($trustedProxies): void {
        $middleware->trustProxies(
            at: $trustedProxies,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->alias([
            'pengguna.session' => AuthenticatePenggunaSession::class,
            'pengguna.consent' => RequireActiveConsent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'code' => 'validation_failed',
                'message' => 'Data yang dikirim tidak valid.',
                'errors' => $exception->errors(),
            ], 422);
        });
    })->create();
