<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Sesi;
use App\Models\Usaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BusinessProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_returns_the_authenticated_users_business_profile(): void
    {
        [$pengguna, $token] = $this->createSession();

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('pengguna.id_pengguna', $pengguna->id_pengguna)
            ->assertJsonPath('profil.id_usaha', $pengguna->id_usaha)
            ->assertJsonPath('profil.nama_usaha', 'Warung Uji')
            ->assertJsonPath('profil.jenis_usaha', 'Kuliner');
    }

    public function test_profile_update_changes_only_the_business_owned_by_the_authenticated_user(): void
    {
        [$pengguna, $token] = $this->createSession();
        $otherUsaha = Usaha::query()->create([
            'nama_usaha' => 'Toko Lain',
            'jenis_usaha' => 'Ritel',
        ]);

        $this->withToken($token)
            ->patchJson('/api/v1/me', [
                'nama_usaha' => '  Warung Baru  ',
                'jenis_usaha' => '  Kuliner  ',
            ])
            ->assertOk()
            ->assertJsonPath('profil.id_usaha', $pengguna->id_usaha)
            ->assertJsonPath('profil.nama_usaha', 'Warung Baru')
            ->assertJsonPath('profil.jenis_usaha', 'Kuliner');

        $this->assertDatabaseHas('usaha', [
            'id_usaha' => $pengguna->id_usaha,
            'nama_usaha' => 'Warung Baru',
            'jenis_usaha' => 'Kuliner',
        ]);
        $this->assertDatabaseHas('usaha', [
            'id_usaha' => $otherUsaha->id_usaha,
            'nama_usaha' => 'Toko Lain',
            'jenis_usaha' => 'Ritel',
        ]);
    }

    /**
     * @param  array{nama_usaha: mixed, jenis_usaha: mixed}  $payload
     */
    #[DataProvider('invalidProfilePayloads')]
    public function test_profile_update_returns_422_with_a_field_error_for_invalid_values(
        array $payload,
        string $field,
        string $message,
    ): void {
        [$pengguna, $token] = $this->createSession();

        $this->withToken($token)
            ->patchJson('/api/v1/me', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('errors.'.$field.'.0', $message);

        $this->assertDatabaseHas('usaha', [
            'id_usaha' => $pengguna->id_usaha,
            'nama_usaha' => 'Warung Uji',
            'jenis_usaha' => 'Kuliner',
        ]);
    }

    public static function invalidProfilePayloads(): array
    {
        return [
            'blank name' => [
                ['nama_usaha' => '   ', 'jenis_usaha' => 'Kuliner'],
                'nama_usaha',
                'Nama usaha wajib diisi.',
            ],
            'name is not a string' => [
                ['nama_usaha' => ['Warung'], 'jenis_usaha' => 'Kuliner'],
                'nama_usaha',
                'Nama usaha harus berupa teks.',
            ],
            'name exceeds maximum length' => [
                ['nama_usaha' => str_repeat('a', 256), 'jenis_usaha' => 'Kuliner'],
                'nama_usaha',
                'Nama usaha maksimal 255 karakter.',
            ],
            'blank business type' => [
                ['nama_usaha' => 'Warung Uji', 'jenis_usaha' => '   '],
                'jenis_usaha',
                'Jenis usaha wajib diisi.',
            ],
            'business type is not a string' => [
                ['nama_usaha' => 'Warung Uji', 'jenis_usaha' => ['Kuliner']],
                'jenis_usaha',
                'Jenis usaha harus berupa teks.',
            ],
            'business type exceeds maximum length' => [
                ['nama_usaha' => 'Warung Uji', 'jenis_usaha' => str_repeat('a', 256)],
                'jenis_usaha',
                'Jenis usaha maksimal 255 karakter.',
            ],
        ];
    }

    public function test_profile_update_returns_422_when_client_selects_another_business(): void
    {
        [$pengguna, $token] = $this->createSession();
        $otherUsaha = Usaha::query()->create([
            'nama_usaha' => 'Toko Lain',
            'jenis_usaha' => 'Ritel',
        ]);

        $this->withToken($token)
            ->patchJson('/api/v1/me', [
                'nama_usaha' => 'Warung Tidak Sah',
                'jenis_usaha' => 'Kuliner',
                'id_usaha' => $otherUsaha->id_usaha,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('errors.id_usaha.0', 'ID usaha ditentukan dari sesi pengguna.');

        $this->assertDatabaseHas('usaha', [
            'id_usaha' => $pengguna->id_usaha,
            'nama_usaha' => 'Warung Uji',
            'jenis_usaha' => 'Kuliner',
        ]);
        $this->assertDatabaseHas('usaha', [
            'id_usaha' => $otherUsaha->id_usaha,
            'nama_usaha' => 'Toko Lain',
            'jenis_usaha' => 'Ritel',
        ]);
    }

    public function test_me_endpoints_return_401_without_a_session(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();

        $this->patchJson('/api/v1/me', [
            'nama_usaha' => 'Warung Baru',
            'jenis_usaha' => 'Kuliner',
        ])->assertUnauthorized();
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
            'kedaluwarsa_pada' => now()->addDays(30),
        ]);

        return [$pengguna, $token];
    }
}
