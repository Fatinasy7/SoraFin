<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use App\Services\Auth\ConsentManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireActiveConsent
{
    public function __construct(private readonly ConsentManager $consent) {}

    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof Pengguna || ! $this->consent->hasActiveConsent($pengguna)) {
            return response()->json([
                'message' => 'Persetujuan pemrosesan data aktif diperlukan.',
                'code' => 'consent_required',
                'consent' => [
                    'version' => $this->consent->version(),
                    'text' => $this->consent->text(),
                ],
            ], 403);
        }

        return $next($request);
    }
}
