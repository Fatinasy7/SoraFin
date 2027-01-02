<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Persetujuan;
use App\Models\PreferensiKlasifikasi;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\Usaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransactionExtractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_extracts_transaction_json_with_today_preference_and_uncertainty_markers(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 15)->setTime(8, 0));
        [$pengguna, $token] = $this->authenticatePengguna();
        PreferensiKlasifikasi::query()->create([
            'id_usaha' => $pengguna->id_usaha,
            'kata_kunci_item' => 'kopi',
            'klasifikasi' => 'usaha',
            'jumlah_koreksi' => 3,
        ]);
        config([
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-llm-secret',
            'sorafin_llm.model' => 'gpt-test',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => json_encode([
                        'tanggal' => null,
                        'item' => 'Kopi',
                        'jumlah' => 1,
                        'satuan' => 'gelas',
                        'harga_total' => 5000,
                        'jenis' => 'pemasukan',
                        'klasifikasi' => 'pribadi',
                        'field_kosong' => [],
                        'field_ragu' => ['harga_total'],
                    ], JSON_THROW_ON_ERROR)]],
                ],
            ]),
        ]);

        $response = $this->withToken($token)->postJson('/api/v1/input', [
            'id_klien' => 'extract-slanga-001',
            'text' => 'Tadi jual kopi satu gelas goceng.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('transaksi.ekstraksi.tanggal', '2026-12-15')
            ->assertJsonPath('transaksi.ekstraksi.item', 'Kopi')
            ->assertJsonPath('transaksi.ekstraksi.harga_total', 5000)
            ->assertJsonPath('transaksi.ekstraksi.klasifikasi', 'usaha')
            ->assertJsonPath('transaksi.ekstraksi.field_ragu', ['harga_total'])
            ->assertJsonPath('transaksi.ekstraksi.field_kosong', []);

        $transactionId = $response->json('transaksi.id_transaksi');
        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transactionId,
            'tanggal' => '2026-12-15 00:00:00',
            'harga_total' => 5000,
            'klasifikasi' => 'usaha',
        ]);
        $this->assertSame(['harga_total'], Transaksi::query()
            ->findOrFail($transactionId)
            ->field_ragu);

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();
            $messages = $data['messages'] ?? [];
            $schema = $data['response_format']['json_schema']['schema'] ?? [];

            return $request->url() === 'https://api.openai.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-llm-secret')
                && ($data['model'] ?? null) === 'gpt-test'
                && str_contains($messages[0]['content'] ?? '', 'Tanggal hari ini: 2026-12-15')
                && str_contains($messages[0]['content'] ?? '', 'goceng=5000')
                && str_contains($messages[0]['content'] ?? '', 'ceban=10000')
                && str_contains($messages[0]['content'] ?? '', 'rb/ribu=1000')
                && str_contains($messages[0]['content'] ?? '', 'k=1000')
                && str_contains($messages[0]['content'] ?? '', '"item":"kopi"')
                && ($schema['properties']['field_ragu']['type'] ?? null) === 'array';
        });

        $this->withToken($token)->postJson('/api/v1/input', [
            'id_klien' => 'extract-slanga-001',
            'text' => 'Tadi jual kopi satu gelas goceng.',
        ])->assertOk()
            ->assertJsonPath('transaksi.ekstraksi.field_ragu', ['harga_total']);

        Http::assertSentCount(1);
    }

    public function test_incomplete_extraction_stays_a_draft_and_cannot_be_saved(): void
    {
        [, $token] = $this->authenticatePengguna();
        config([
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-llm-secret',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => json_encode([
                        'tanggal' => null,
                        'item' => null,
                        'jumlah' => null,
                        'satuan' => null,
                        'harga_total' => null,
                        'jenis' => null,
                        'klasifikasi' => null,
                        'field_kosong' => ['item', 'jumlah', 'satuan', 'harga_total', 'jenis', 'klasifikasi'],
                        'field_ragu' => ['harga_total'],
                    ], JSON_THROW_ON_ERROR)]],
                ],
            ]),
        ]);

        $response = $this->withToken($token)->postJson('/api/v1/input', [
            'id_klien' => 'extract-incomplete-001',
            'text' => 'Ada transaksi tapi nominalnya tidak terdengar jelas',
        ]);
        $response->assertCreated()
            ->assertJsonPath('transaksi.ekstraksi.tanggal', now('Asia/Jakarta')->toDateString())
            ->assertJsonPath('transaksi.ekstraksi.field_ragu', [
                'item',
                'jumlah',
                'satuan',
                'harga_total',
                'jenis',
                'klasifikasi',
            ]);

        $this->withToken($token)
            ->postJson('/api/v1/transaksi/'.$response->json('transaksi.id_transaksi').'/simpan')
            ->assertUnprocessable()
            ->assertJsonPath('missing_fields', ['item', 'jumlah', 'satuan', 'harga_total', 'jenis', 'klasifikasi']);
    }

    #[DataProvider('llmHttpFailureCases')]
    public function test_llm_http_failure_returns_a_safe_error_and_logs_provider_context(
        int $upstreamStatus,
        string $expectedErrorCode,
    ): void {
        [, $token] = $this->authenticatePengguna();
        config([
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-llm-secret',
            'sorafin_llm.model' => 'gpt-test',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'error' => 'private failure: test-llm-secret',
            ], $upstreamStatus),
        ]);
        Log::spy();

        $response = $this->withToken($token)->postJson('/api/v1/input', [
            'id_klien' => 'extract-failure-001',
            'text' => 'SENSITIVE_TRANSCRIPT_SHOULD_NOT_LEAK',
        ]);

        $response->assertStatus(503)
            ->assertJsonPath('code', 'extraction_unavailable')
            ->assertDontSee('SENSITIVE_TRANSCRIPT_SHOULD_NOT_LEAK')
            ->assertDontSee('test-llm-secret');
        Log::shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'LLM extraction provider failed'
                && ($context['provider'] ?? null) === 'openai'
                && ($context['model'] ?? null) === 'gpt-test'
                && ($context['http_status'] ?? null) === $upstreamStatus
                && ($context['error_code'] ?? null) === $expectedErrorCode
                && is_int($context['duration_ms'] ?? null)
                && ! array_key_exists('api_key', $context)
                && ! array_key_exists('transcript', $context)
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'test-llm-secret')
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'SENSITIVE_TRANSCRIPT_SHOULD_NOT_LEAK'),
        );
        $this->assertDatabaseCount('pesan', 0);
    }

    public function test_llm_timeout_returns_a_safe_error_and_logs_timeout_context(): void
    {
        [, $token] = $this->authenticatePengguna();
        config([
            'sorafin_llm.base_url' => 'https://api.groq.com/openai/v1',
            'sorafin_llm.api_key' => 'test-groq-secret',
            'sorafin_llm.model' => 'openai/gpt-oss-20b',
        ]);
        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => static function (): never {
                throw new ConnectionException('Operation timed out.');
            },
        ]);
        Log::spy();

        $response = $this->withToken($token)->postJson('/api/v1/input', [
            'id_klien' => 'extract-timeout-001',
            'text' => 'SENSITIVE_TIMEOUT_TRANSCRIPT',
        ]);

        $response->assertStatus(503)
            ->assertJsonPath('code', 'extraction_unavailable')
            ->assertDontSee('SENSITIVE_TIMEOUT_TRANSCRIPT')
            ->assertDontSee('test-groq-secret');
        Log::shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'LLM extraction provider failed'
                && ($context['provider'] ?? null) === 'groq'
                && ($context['model'] ?? null) === 'openai/gpt-oss-20b'
                && ($context['http_status'] ?? null) === null
                && ($context['error_code'] ?? null) === 'timeout'
                && is_int($context['duration_ms'] ?? null)
                && ! array_key_exists('api_key', $context)
                && ! array_key_exists('transcript', $context)
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'test-groq-secret')
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'SENSITIVE_TIMEOUT_TRANSCRIPT'),
        );
        $this->assertDatabaseCount('pesan', 0);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function llmHttpFailureCases(): array
    {
        return [
            'model not found' => [404, 'model_not_found'],
            'rate limited' => [429, 'rate_limited'],
            'other provider failure' => [503, 'provider_error'],
        ];
    }

    public function test_malformed_llm_json_is_rejected_without_creating_a_draft(): void
    {
        [, $token] = $this->authenticatePengguna();
        config([
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-llm-secret',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'not-json']],
                ],
            ]),
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/input', [
                'id_klien' => 'extract-invalid-json-001',
                'text' => 'Catatan sintetis',
            ])
            ->assertStatus(503)
            ->assertJsonPath('code', 'extraction_unavailable');

        $this->assertDatabaseCount('pesan', 0);
        $this->assertDatabaseCount('transaksi', 0);
    }

    /**
     * @return array{Pengguna, string}
     */
    private function authenticatePengguna(): array
    {
        $usaha = Usaha::query()->create([
            'nama_usaha' => 'Warung Ekstraksi',
            'jenis_usaha' => 'Kuliner',
            'zona_waktu' => 'Asia/Jakarta',
        ]);
        $pengguna = Pengguna::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'email_terenkripsi' => 'encrypted-test-email',
            'email_hash' => hash('sha256', 'extract@example.test'),
            'nama' => 'Pemilik Uji',
        ]);
        Persetujuan::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'versi_pemberitahuan' => 'mvp-v1.0',
            'waktu_persetujuan' => now(),
            'status' => 'setuju',
        ]);
        $token = bin2hex(random_bytes(32));

        Sesi::query()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'token_hash' => hash('sha256', $token),
            'dibuat_pada' => now()->subMinute(),
            'kedaluwarsa_pada' => now()->addHour(),
        ]);

        return [$pengguna, $token];
    }
}
