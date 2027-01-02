<?php

namespace App\Http\Middleware;

use App\Models\Sesi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePenggunaSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! \is_string($token) || $token === '') {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $session = Sesi::query()
            ->with('pengguna')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('dicabut_pada')
            ->where('dibuat_pada', '<=', now())
            ->where('kedaluwarsa_pada', '>', now())
            ->first();

        if ($session === null || $session->pengguna === null || ! $session->pengguna->status_aktif) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $session->forceFill([
            'kedaluwarsa_pada' => now()->addDays((int) config('sorafin_auth.session_lifetime_days', 30)),
        ])->saveQuietly();

        $pengguna = $session->pengguna;
        $request->setUserResolver(static fn () => $pengguna);
        $request->attributes->set('pengguna_session', $session);

        return $next($request);
    }
}
