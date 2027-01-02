<?php

namespace App\Services\Auth;

use DomainException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use UnexpectedValueException;

final class GoogleIdTokenVerifier implements GoogleIdentityVerifierInterface
{
    public function verify(string $credential): GoogleIdentity
    {
        $clientId = config('sorafin_auth.google.client_id');

        if (! \is_string($clientId) || $clientId === '') {
            throw new GoogleVerificationUnavailable('Google sign-in is not configured.');
        }

        $keys = $this->signingKeys();

        try {
            $claims = JWT::decode($credential, $keys);
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException) {
            throw new InvalidGoogleCredential('Google credential is invalid.');
        }

        $audiences = \is_array($claims->aud ?? null)
            ? $claims->aud
            : [$claims->aud ?? null];

        if (
            ! \in_array($clientId, $audiences, true)
            || (isset($claims->azp) && $claims->azp !== $clientId)
            || (\count($audiences) > 1 && ($claims->azp ?? null) !== $clientId)
            || ! \in_array($claims->iss ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
            || ! \is_string($claims->sub ?? null)
            || $claims->sub === ''
            || ! \is_string($claims->email ?? null)
            || filter_var($claims->email, FILTER_VALIDATE_EMAIL) === false
            || ($claims->email_verified ?? null) !== true
            || ! \is_numeric($claims->iat ?? null)
            || ! \is_numeric($claims->exp ?? null)
        ) {
            throw new InvalidGoogleCredential('Google credential is invalid.');
        }

        $name = $claims->name ?? '';

        return new GoogleIdentity(
            subject: $claims->sub,
            email: mb_strtolower(trim($claims->email)),
            name: \is_string($name) ? trim($name) : '',
        );
    }

    /**
     * @return array<string, Key>
     */
    private function signingKeys(): array
    {
        $cacheSeconds = max(60, (int) config('sorafin_auth.google.jwks_cache_seconds', 3600));

        try {
            $jwks = Cache::remember('sorafin.google.oidc.jwks', $cacheSeconds, function (): array {
                $response = Http::acceptJson()
                    ->timeout((int) config('sorafin_auth.google.timeout_seconds', 5))
                    ->get((string) config('sorafin_auth.google.jwks_url'));

                if (! $response->successful()) {
                    throw new GoogleVerificationUnavailable('Google signing keys are unavailable.');
                }

                $jwks = $response->json();

                if (! \is_array($jwks) || ! \is_array($jwks['keys'] ?? null)) {
                    throw new GoogleVerificationUnavailable('Google signing keys are unavailable.');
                }

                $jwks['keys'] = array_values(array_filter(
                    $jwks['keys'],
                    static fn (mixed $key): bool => \is_array($key)
                        && ($key['kty'] ?? null) === 'RSA'
                        && ($key['use'] ?? 'sig') === 'sig'
                        && ($key['alg'] ?? 'RS256') === 'RS256',
                ));

                if ($jwks['keys'] === []) {
                    throw new GoogleVerificationUnavailable('Google signing keys are unavailable.');
                }

                return $jwks;
            });
        } catch (ConnectionException) {
            throw new GoogleVerificationUnavailable('Google signing keys are unavailable.');
        }

        try {
            return JWK::parseKeySet($jwks, 'RS256');
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException) {
            throw new GoogleVerificationUnavailable('Google signing keys are unavailable.');
        }
    }
}
