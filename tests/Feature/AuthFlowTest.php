<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Sesi;
use App\Models\Usaha;
use App\Services\Auth\GoogleIdentity;
use App\Services\Auth\GoogleIdentityVerifierInterface;
use App\Services\Auth\InvalidGoogleCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_consent_text_is_available_before_login(): void
    {
        $this->getJson('/api/v1/consent/text')
            ->assertOk()
            ->assertJsonPath('version', 'mvp-v1.0')
            ->assertJsonPath('text', config('sorafin_auth.consent.text'));
    }

    public function test_google_login_creates_owner_and_returns_raw_token_once_while_only_hash_is_stored(): void
    {
        $this->verifyAs(new GoogleIdentity('google-sub-1', 'owner@example.test', 'Pemilik Uji'));
        Log::spy();

        $response = $this->postJson('/api/v1/auth/google', [
            'credential' => 'synthetic-google-credential',
            'nama_usaha' => 'Warung Uji',
            'jenis_usaha' => 'Kuliner',
            'consent_accepted' => true,
            'consent_version' => 'mvp-v1.0',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('pengguna.peran', 'pemilik')
            ->assertJsonPath('profil.nama_usaha', 'Warung Uji')
            ->assertJsonPath('profil.jenis_usaha', 'Kuliner')
            ->assertJsonPath('consent.version', 'mvp-v1.0')
            ->assertJsonPath('consent.accepted', true);

        $token = $response->json('access_token');
        $this->assertIsString($token);
        $this->assertSame(64, strlen($token));
        $this->assertDatabaseHas('pengguna', [
            'google_id' => 'google-sub-1',
            'email_hash' => hash('sha256', 'owner@example.test'),
            'peran' => 'pemilik',
        ]);
        $this->assertDatabaseHas('sesi', [
            'token_hash' => hash('sha256', $token),
        ]);
        $this->assertDatabaseMissing('sesi', ['token_hash' => $token]);
        $this->assertDatabaseHas('persetujuan', [
            'id_pengguna' => $response->json('pengguna.id_pengguna'),
            'versi_pemberitahuan' => 'mvp-v1.0',
            'status' => 'setuju',
        ]);
        Log::assertNothingLogged();

        $this->withToken($token)
            ->getJson('/api/v1/consent')
            ->assertOk()
            ->assertJsonPath('accepted', true)
            ->assertJsonMissingPath('access_token');

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('profil.nama_usaha', 'Warung Uji')
            ->assertJsonPath('profil.jenis_usaha', 'Kuliner');
    }

    public function test_invalid_google_credential_does_not_create_an_account_or_session(): void
    {
        $this->app->instance(
            GoogleIdentityVerifierInterface::class,
            new class implements GoogleIdentityVerifierInterface
            {
                public function verify(string $credential): GoogleIdentity
                {
                    throw new InvalidGoogleCredential('invalid');
                }
            },
        );

        $this->postJson('/api/v1/auth/google', ['credential' => 'invalid-credential'])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'invalid_google_credential');

        $this->assertDatabaseCount('pengguna', 0);
        $this->assertDatabaseCount('sesi', 0);
    }

    public function test_active_consent_is_required_for_transaction_routes_and_can_be_withdrawn(): void
    {
        [$pengguna, $token] = $this->createSession();

        $this->withToken($token)
            ->postJson('/api/v1/input', ['id_klien' => 'without-consent', 'text' => 'Catatan sintetis'])
            ->assertForbidden()
            ->assertJsonPath('code', 'consent_required');

        $this->withToken($token)
            ->postJson('/api/v1/consent', [
                'accepted' => true,
                'version' => 'mvp-v0.9',
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'consent_version_mismatch');

        $this->assertDatabaseCount('persetujuan', 0);

        $this->withToken($token)
            ->postJson('/api/v1/consent', [
                'accepted' => true,
                'version' => 'mvp-v1.0',
            ])
            ->assertOk()
            ->assertJsonPath('version', 'mvp-v1.0')
            ->assertJsonPath('accepted', true);

        $this->assertDatabaseHas('persetujuan', [
            'id_pengguna' => $pengguna->id_pengguna,
            'versi_pemberitahuan' => 'mvp-v1.0',
            'status' => 'setuju',
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/consent/withdraw')
            ->assertOk()
            ->assertJsonPath('accepted', false);

        $this->withToken($token)
            ->postJson('/api/v1/input', ['id_klien' => 'withdrawn-consent', 'text' => 'Catatan sintetis'])
            ->assertForbidden()
            ->assertJsonPath('code', 'consent_required');

        $this->withToken($token)->getJson('/api/v1/consent')->assertOk();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/v1/consent')->assertUnauthorized();
    }

    public function test_session_expiry_slides_and_logout_all_revokes_every_session(): void
    {
        [$pengguna, $currentToken] = $this->createSession();
        $otherToken = $this->createAdditionalSession($pengguna);
        $this->travel(1)->days();

        $this->withToken($currentToken)->getJson('/api/v1/consent')->assertOk();

        $session = Sesi::query()
            ->where('token_hash', hash('sha256', $currentToken))
            ->firstOrFail();
        $this->assertTrue($session->kedaluwarsa_pada->isAfter(now()->addDays(29)));

        $this->withToken($currentToken)->postJson('/api/v1/auth/logout-all')->assertOk();

        $this->assertNotNull(Sesi::query()->where('token_hash', hash('sha256', $currentToken))->value('dicabut_pada'));
        $this->assertNotNull(Sesi::query()->where('token_hash', hash('sha256', $otherToken))->value('dicabut_pada'));
        $this->withToken($otherToken)->getJson('/api/v1/consent')->assertUnauthorized();
    }

    public function test_expired_session_is_rejected_without_refreshing_its_expiry(): void
    {
        [, $token] = $this->createSession();
        $session = Sesi::query()->where('token_hash', hash('sha256', $token))->firstOrFail();
        $session->kedaluwarsa_pada = now()->subSecond();
        $session->save();

        $this->withToken($token)->getJson('/api/v1/consent')->assertUnauthorized();
        $this->assertTrue($session->fresh()->kedaluwarsa_pada->isPast());
    }

    public function test_new_google_account_requires_business_details(): void
    {
        $this->verifyAs(new GoogleIdentity('google-sub-2', 'new@example.test', 'Pemilik Baru'));

        $this->postJson('/api/v1/auth/google', [
            'credential' => 'synthetic-google-credential',
            'consent_accepted' => true,
            'consent_version' => 'mvp-v1.0',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama_usaha');

        $this->assertDatabaseCount('usaha', 0);
        $this->assertDatabaseCount('pengguna', 0);
        $this->assertDatabaseCount('sesi', 0);
    }

    public function test_new_google_account_is_not_created_before_consent_is_accepted(): void
    {
        $this->verifyAs(new GoogleIdentity('google-sub-3', 'new@example.test', 'Pemilik Baru'));

        $this->postJson('/api/v1/auth/google', [
            'credential' => 'synthetic-google-credential',
            'nama_usaha' => 'Warung Baru',
            'jenis_usaha' => 'Kuliner',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('consent_accepted');

        $this->assertDatabaseCount('usaha', 0);
        $this->assertDatabaseCount('pengguna', 0);
        $this->assertDatabaseCount('persetujuan', 0);
        $this->assertDatabaseCount('sesi', 0);
    }

    public function test_new_google_account_rejects_a_stale_consent_version(): void
    {
        $this->verifyAs(new GoogleIdentity('google-sub-4', 'new@example.test', 'Pemilik Baru'));

        $this->postJson('/api/v1/auth/google', [
            'credential' => 'synthetic-google-credential',
            'nama_usaha' => 'Warung Baru',
            'jenis_usaha' => 'Kuliner',
            'consent_accepted' => true,
            'consent_version' => 'mvp-v0.9',
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'consent_version_mismatch');

        $this->assertDatabaseCount('usaha', 0);
        $this->assertDatabaseCount('pengguna', 0);
        $this->assertDatabaseCount('persetujuan', 0);
    }

    private function verifyAs(GoogleIdentity $identity): void
    {
        $this->app->instance(
            GoogleIdentityVerifierInterface::class,
            new class($identity) implements GoogleIdentityVerifierInterface
            {
                public function __construct(private readonly GoogleIdentity $identity) {}

                public function verify(string $credential): GoogleIdentity
                {
                    return $this->identity;
                }
            },
        );
    }

    /**
     * @return array{Pengguna, string}
     */
    private function createSession(): array
    {
        $usaha = Usaha::query()->create([
            'nama_usaha' => 'Warung Uji',
            'jenis_usaha' => 'Kuliner',
        ]);
        $pengguna = Pengguna::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'email_terenkripsi' => 'owner@example.test',
            'email_hash' => hash('sha256', 'owner@example.test'),
            'nama' => 'Pemilik Uji',
        ]);
        $token = bin2hex(random_bytes(32));

        Sesi::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'token_hash' => hash('sha256', $token),
            'dibuat_pada' => now()->subMinute(),
            'kedaluwarsa_pada' => now()->addDays(2),
        ]);

        return [$pengguna, $token];
    }

    private function createAdditionalSession(Pengguna $pengguna): string
    {
        $token = bin2hex(random_bytes(32));

        Sesi::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'token_hash' => hash('sha256', $token),
            'dibuat_pada' => now(),
            'kedaluwarsa_pada' => now()->addDays(30),
        ]);

        return $token;
    }
}
