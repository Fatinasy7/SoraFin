<?php

namespace Tests\Unit;

use App\Services\Auth\GoogleIdTokenVerifier;
use App\Services\Auth\InvalidGoogleCredential;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use Tests\TestCase;

class GoogleIdTokenVerifierTest extends TestCase
{
    use RefreshDatabase;

    private OpenSSLAsymmetricKey $privateKey;

    /**
     * @var array{keys: list<array<string, string>>}
     */
    private array $jwks;

    protected function setUp(): void
    {
        parent::setUp();

        $options = [
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048,
        ];
        $configPath = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';

        if (is_file($configPath)) {
            $options['config'] = $configPath;
        }

        $privateKey = openssl_pkey_new($options);
        $this->assertInstanceOf(OpenSSLAsymmetricKey::class, $privateKey);
        $this->privateKey = $privateKey;
        $details = openssl_pkey_get_details($this->privateKey);

        $this->jwks = [
            'keys' => [[
                'kty' => 'RSA',
                'use' => 'sig',
                'alg' => 'RS256',
                'kid' => 'test-key',
                'n' => $this->base64UrlEncode($details['rsa']['n']),
                'e' => $this->base64UrlEncode($details['rsa']['e']),
            ]],
        ];

        config(['sorafin_auth.google.client_id' => 'sorafin-client']);
        Http::fake([
            'https://www.googleapis.com/oauth2/v3/certs' => Http::response($this->jwks),
        ]);
    }

    public function test_it_verifies_google_signature_and_oidc_claims(): void
    {
        $identity = app(GoogleIdTokenVerifier::class)->verify($this->token([
            'iss' => 'https://accounts.google.com',
            'aud' => 'sorafin-client',
            'sub' => 'google-subject',
            'email' => 'OWNER@example.test',
            'email_verified' => true,
            'iat' => time(),
            'exp' => time() + 300,
            'name' => 'Pemilik Uji',
        ]));

        $this->assertSame('google-subject', $identity->subject);
        $this->assertSame('owner@example.test', $identity->email);
        $this->assertSame('Pemilik Uji', $identity->name);
    }

    public function test_it_rejects_a_credential_for_a_different_audience(): void
    {
        $this->expectException(InvalidGoogleCredential::class);

        app(GoogleIdTokenVerifier::class)->verify($this->token([
            'iss' => 'https://accounts.google.com',
            'aud' => 'different-client',
            'sub' => 'google-subject',
            'email' => 'owner@example.test',
            'email_verified' => true,
            'iat' => time(),
            'exp' => time() + 300,
        ]));
    }

    public function test_it_rejects_a_mismatched_authorized_party(): void
    {
        $this->expectException(InvalidGoogleCredential::class);

        app(GoogleIdTokenVerifier::class)->verify($this->token([
            'iss' => 'https://accounts.google.com',
            'aud' => ['sorafin-client', 'another-client'],
            'azp' => 'another-client',
            'sub' => 'google-subject',
            'email' => 'owner@example.test',
            'email_verified' => true,
            'iat' => time(),
            'exp' => time() + 300,
        ]));
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function token(array $claims): string
    {
        return JWT::encode($claims, $this->privateKey, 'RS256', 'test-key');
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
