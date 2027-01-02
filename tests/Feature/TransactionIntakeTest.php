<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Persetujuan;
use App\Models\Sesi;
use App\Models\Usaha;
use App\Services\STT\AudioDurationInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransactionIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_audio_intake_falls_back_to_openai_and_deletes_the_temporary_file(): void
    {
        $this->authenticatePengguna();
        $this->mock(AudioDurationInspector::class)
            ->shouldReceive('durationSeconds')
            ->once()
            ->andReturn(12.5);

        config([
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_stt.default_provider' => 'groq',
            'sorafin_stt.fallback_enabled' => true,
            'sorafin_stt.groq.api_key' => 'test-groq-key',
            'sorafin_stt.openai.api_key' => 'test-openai-key',
            'sorafin_llm.api_key' => 'test-llm-key',
        ]);

        $groqUrl = 'https://api.groq.com/openai/v1/audio/transcriptions';
        $openAiUrl = 'https://api.openai.com/v1/audio/transcriptions';
        $llmUrl = 'https://api.openai.com/v1/chat/completions';
        Http::fake([
            $groqUrl => Http::response(['error' => 'Rate limited.'], 429),
            $openAiUrl => Http::response(['text' => 'Transkrip sintetis.']),
            $llmUrl => $this->llmResponse([
                'tanggal' => '2026-12-15',
                'item' => 'kopi',
                'jumlah' => 1,
                'satuan' => 'gelas',
                'harga_total' => 5000,
                'jenis' => 'pemasukan',
                'klasifikasi' => 'usaha',
                'field_kosong' => [],
                'field_ragu' => ['harga_total'],
            ]),
        ]);

        $path = tempnam(sys_get_temp_dir(), 'sorafin-intake-');
        file_put_contents($path, 'synthetic audio content');
        $audio = new class($path, 'voice.webm', 'audio/webm', UPLOAD_ERR_OK, true) extends UploadedFile
        {
            public function getMimeType(): ?string
            {
                return 'audio/webm';
            }
        };

        $response = $this->withToken($this->token)
            ->post('/api/v1/input', [
                'id_klien' => 'client-audio-001',
                'audio' => $audio,
            ]);

        $response->assertCreated()
            ->assertJsonPath('pesan.transkrip', 'Transkrip sintetis.')
            ->assertJsonPath('transaksi.status', 'Menunggu Konfirmasi')
            ->assertJsonPath('transaksi.ekstraksi.harga_total', 5000)
            ->assertJsonPath('transaksi.ekstraksi.field_ragu', ['harga_total'])
            ->assertJsonPath('transkripsi_dilakukan', true);

        $this->assertFileDoesNotExist($path);
        $this->assertDatabaseHas('pesan', [
            'id_pengguna' => $this->pengguna->id_pengguna,
            'id_klien' => 'client-audio-001',
            'isi_teks_transkrip' => 'Transkrip sintetis.',
        ]);
        $this->assertDatabaseCount('transaksi', 1);
        Http::assertSent(fn (Request $request): bool => $request->url() === $groqUrl);
        Http::assertSent(fn (Request $request): bool => $request->url() === $openAiUrl);
    }

    public function test_repeated_client_id_is_idempotent_and_does_not_create_another_draft(): void
    {
        $this->authenticatePengguna();
        config([
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-llm-key',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => $this->llmResponse([
                'tanggal' => '2026-12-15',
                'item' => 'sayur',
                'jumlah' => 1,
                'satuan' => 'ikat',
                'harga_total' => 25000,
                'jenis' => 'pemasukan',
                'klasifikasi' => 'usaha',
                'field_kosong' => [],
                'field_ragu' => [],
            ]),
        ]);

        $first = $this->withToken($this->token)->postJson('/api/v1/input', [
            'id_klien' => 'client-text-001',
            'text' => 'Penjualan sayur Rp 25.000',
        ]);
        $first->assertCreated()
            ->assertJsonPath('transaksi.ekstraksi.item', 'sayur')
            ->assertJsonPath('transaksi.ekstraksi.harga_total', 25000)
            ->assertJsonPath('ekstraksi_schema.properties.field_ragu.type', 'array');

        $second = $this->withToken($this->token)->postJson('/api/v1/input', [
            'id_klien' => 'client-text-001',
            'text' => 'Penjualan sayur Rp 25.000',
        ]);
        $second->assertOk()
            ->assertJsonPath('pesan.transkrip', 'Penjualan sayur Rp 25.000');

        $this->assertDatabaseCount('pesan', 1);
        $this->assertDatabaseCount('transaksi', 1);
        Http::assertSentCount(1);
    }

    public function test_reusing_client_id_with_a_different_payload_returns_409(): void
    {
        $this->authenticatePengguna();
        Http::preventStrayRequests();
        $this->fakeSuccessfulLlm();

        $this->withToken($this->token)
            ->postJson('/api/v1/input', [
                'id_klien' => 'client-conflict-001',
                'text' => 'Penjualan sayur Rp 25.000',
            ])
            ->assertCreated();

        $this->withToken($this->token)
            ->postJson('/api/v1/input', [
                'id_klien' => 'client-conflict-001',
                'text' => 'Penjualan kopi Rp 12.000',
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'id_klien_conflict')
            ->assertJsonPath('message', 'ID klien ini sudah digunakan untuk payload yang berbeda.');

        $this->assertDatabaseCount('pesan', 1);
        $this->assertDatabaseCount('transaksi', 1);
        Http::assertSentCount(1);
    }

    public function test_text_at_the_character_limit_is_accepted(): void
    {
        $this->authenticatePengguna();
        $this->fakeSuccessfulLlm();

        $this->withToken($this->token)
            ->postJson('/api/v1/input', [
                'id_klien' => 'client-text-limit-001',
                'text' => str_repeat('a', 10_000),
            ])
            ->assertCreated();

        $this->assertDatabaseCount('pesan', 1);
        $this->assertDatabaseCount('transaksi', 1);
    }

    public function test_text_over_the_character_limit_is_rejected_before_persistence(): void
    {
        $this->authenticatePengguna();
        Http::preventStrayRequests();

        $this->withToken($this->token)
            ->postJson('/api/v1/input', [
                'id_klien' => 'client-text-over-limit-001',
                'text' => str_repeat('a', 10_001),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('text');

        $this->assertDatabaseCount('pesan', 0);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_audio_just_below_the_decimal_size_limit_is_accepted(): void
    {
        $this->assertAudioSizeIsAccepted(24_999_999, 'client-audio-size-below-001');
    }

    public function test_audio_at_the_decimal_size_limit_is_accepted(): void
    {
        $this->assertAudioSizeIsAccepted(25_000_000, 'client-audio-size-limit-001');
    }

    public function test_audio_just_below_the_duration_limit_is_accepted(): void
    {
        $this->assertAudioDurationIsAccepted(179.99, 'client-duration-below-001');
    }

    public function test_audio_at_the_duration_limit_is_accepted(): void
    {
        $this->assertAudioDurationIsAccepted(180.0, 'client-duration-limit-001');
    }

    public function test_audio_mimes_not_in_the_current_allowlist_are_rejected(): void
    {
        $this->authenticatePengguna();
        Http::preventStrayRequests();
        $this->mock(AudioDurationInspector::class)
            ->shouldNotReceive('durationSeconds');

        foreach (['audio/aac', 'audio/ogg'] as $index => $mimeType) {
            [$path, $audio] = $this->makeAudioUpload($mimeType);

            try {
                $this->withToken($this->token)
                    ->post('/api/v1/input', [
                        'id_klien' => "client-unsupported-mime-{$index}",
                        'audio' => $audio,
                    ])
                    ->assertUnprocessable()
                    ->assertJsonValidationErrors('audio');

            } finally {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        $this->assertDatabaseCount('pesan', 0);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_audio_is_rejected_when_ffprobe_cannot_start(): void
    {
        $this->authenticatePengguna();
        Http::preventStrayRequests();
        config([
            'sorafin_stt.ffprobe_binary' => sys_get_temp_dir()
                .DIRECTORY_SEPARATOR
                .'sorafin-ffprobe-missing-'.bin2hex(random_bytes(8)).'.exe',
        ]);
        [$path, $audio] = $this->makeAudioUpload();

        try {
            $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => 'client-ffprobe-start-failure-001',
                    'audio' => $audio,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('audio');

            $this->assertDatabaseCount('pesan', 0);
            $this->assertDatabaseCount('transaksi', 0);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_input_requires_authentication_before_processing(): void
    {
        Http::preventStrayRequests();

        $this->postJson('/api/v1/input', [
            'id_klien' => 'client-no-session-001',
            'text' => 'Catatan sintetis',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('pesan', 0);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_input_requires_active_consent_before_processing(): void
    {
        $this->authenticatePengguna(false);
        Http::preventStrayRequests();

        $this->withToken($this->token)
            ->postJson('/api/v1/input', [
                'id_klien' => 'client-no-consent-001',
                'text' => 'Catatan sintetis',
            ])
            ->assertForbidden()
            ->assertJsonPath('code', 'consent_required');

        $this->assertDatabaseCount('pesan', 0);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_audio_is_cleaned_up_when_extraction_fails_after_transcription(): void
    {
        $this->authenticatePengguna();
        $this->mock(AudioDurationInspector::class)
            ->shouldReceive('durationSeconds')
            ->once()
            ->andReturn(12.5);

        config([
            'sorafin_stt.default_provider' => 'groq',
            'sorafin_stt.fallback_enabled' => false,
            'sorafin_stt.groq.api_key' => 'test-only-placeholder',
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-only-placeholder',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.groq.com/openai/v1/audio/transcriptions' => Http::response([
                'text' => 'Transkrip sintetis.',
            ]),
            'https://api.openai.com/v1/chat/completions' => Http::response([], 503),
        ]);
        [$path, $audio] = $this->makeAudioUpload();

        try {
            $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => 'client-cleanup-extraction-failure-001',
                    'audio' => $audio,
                ])
                ->assertStatus(503)
                ->assertJsonPath('code', 'extraction_unavailable');

            $this->assertFileDoesNotExist($path);
            $this->assertDatabaseCount('pesan', 0);
            $this->assertDatabaseCount('transaksi', 0);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_audio_larger_than_decimal_25_mb_is_rejected(): void
    {
        $this->authenticatePengguna();
        $path = tempnam(sys_get_temp_dir(), 'sorafin-oversize-');
        $handle = fopen($path, 'wb');
        ftruncate($handle, 25_000_001);
        fclose($handle);

        $audio = new class($path, 'voice.webm', 'audio/webm', UPLOAD_ERR_OK, true) extends UploadedFile
        {
            public function getMimeType(): ?string
            {
                return 'audio/webm';
            }
        };

        try {
            $response = $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => 'client-large-001',
                    'audio' => $audio,
                ]);

            $response->assertUnprocessable()
                ->assertJsonValidationErrors('audio');
            $this->assertDatabaseCount('pesan', 0);
            $this->assertDatabaseCount('transaksi', 0);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_audio_longer_than_180_seconds_is_rejected(): void
    {
        $this->authenticatePengguna();
        $this->mock(AudioDurationInspector::class)
            ->shouldReceive('durationSeconds')
            ->once()
            ->andReturn(180.01);

        [$path, $audio] = $this->makeAudioUpload();

        try {
            $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => 'client-duration-001',
                    'audio' => $audio,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('audio');

            $this->assertDatabaseCount('pesan', 0);
            $this->assertDatabaseCount('transaksi', 0);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_missing_ffprobe_is_reported_without_processing_the_audio(): void
    {
        $this->authenticatePengguna();
        $this->mock(AudioDurationInspector::class)
            ->shouldReceive('durationSeconds')
            ->once()
            ->andReturn(null);

        [$path, $audio] = $this->makeAudioUpload();

        try {
            $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => 'client-no-ffprobe-001',
                    'audio' => $audio,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('audio')
                ->assertJsonPath('errors.audio.0', 'Pemeriksaan durasi audio tidak tersedia; coba lagi setelah layanan validasi aktif.');

            $this->assertDatabaseCount('pesan', 0);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_unsupported_mime_is_rejected_before_duration_inspection(): void
    {
        $this->authenticatePengguna();
        $this->mock(AudioDurationInspector::class)
            ->shouldNotReceive('durationSeconds');

        [$path, $audio] = $this->makeAudioUpload('audio/mpeg');

        try {
            $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => 'client-mime-001',
                    'audio' => $audio,
                ])
                ->assertUnprocessable()
                ->assertJsonPath('errors.audio.0', 'Format audio harus WebM Opus atau MP4/AAC.');

            $this->assertDatabaseCount('pesan', 0);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /**
     * @return array{string, UploadedFile}
     */
    private function makeAudioUpload(string $mimeType = 'audio/webm', ?int $reportedSize = null): array
    {
        $path = tempnam(sys_get_temp_dir(), 'sorafin-audio-test-');
        file_put_contents($path, 'synthetic audio content');
        $audio = new class($path, 'voice.webm', 'audio/webm', UPLOAD_ERR_OK, true, $mimeType, $reportedSize) extends UploadedFile
        {
            public function __construct(
                string $path,
                string $originalName,
                ?string $mimeType,
                int $error,
                bool $test,
                private readonly string $serverMimeType,
                private readonly ?int $reportedSize,
            ) {
                parent::__construct($path, $originalName, $mimeType, $error, $test);
            }

            public function getMimeType(): ?string
            {
                return $this->serverMimeType;
            }

            public function getSize(): int|false
            {
                return $this->reportedSize ?? parent::getSize();
            }
        };

        return [$path, $audio];
    }

    private function assertAudioSizeIsAccepted(int $size, string $clientId): void
    {
        $this->authenticatePengguna();
        $this->mock(AudioDurationInspector::class)
            ->shouldReceive('durationSeconds')
            ->once()
            ->andReturn(12.5);
        $this->fakeSuccessfulAudioPipeline();
        [$path, $audio] = $this->makeAudioUpload('audio/webm', $size);

        try {
            $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => $clientId,
                    'audio' => $audio,
                ])
                ->assertCreated();

            $this->assertFileDoesNotExist($path);
            $this->assertDatabaseCount('pesan', 1);
            $this->assertDatabaseCount('transaksi', 1);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function assertAudioDurationIsAccepted(float $duration, string $clientId): void
    {
        $this->authenticatePengguna();
        $this->mock(AudioDurationInspector::class)
            ->shouldReceive('durationSeconds')
            ->once()
            ->andReturn($duration);
        $this->fakeSuccessfulAudioPipeline();
        [$path, $audio] = $this->makeAudioUpload();

        try {
            $this->withToken($this->token)
                ->post('/api/v1/input', [
                    'id_klien' => $clientId,
                    'audio' => $audio,
                ])
                ->assertCreated();

            $this->assertFileDoesNotExist($path);
            $this->assertDatabaseCount('pesan', 1);
            $this->assertDatabaseCount('transaksi', 1);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function fakeSuccessfulLlm(): void
    {
        config([
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-only-placeholder',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => $this->llmResponse([
                'tanggal' => '2026-12-15',
                'item' => 'catatan sintetis',
                'jumlah' => 1,
                'satuan' => 'unit',
                'harga_total' => 1000,
                'jenis' => 'pemasukan',
                'klasifikasi' => 'usaha',
                'field_kosong' => [],
                'field_ragu' => [],
            ]),
        ]);
    }

    private function fakeSuccessfulAudioPipeline(): void
    {
        config([
            'sorafin_stt.default_provider' => 'groq',
            'sorafin_stt.fallback_enabled' => false,
            'sorafin_stt.groq.api_key' => 'test-only-placeholder',
            'sorafin_llm.base_url' => 'https://api.openai.com/v1',
            'sorafin_llm.api_key' => 'test-only-placeholder',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.groq.com/openai/v1/audio/transcriptions' => Http::response([
                'text' => 'Transkrip sintetis.',
            ]),
            'https://api.openai.com/v1/chat/completions' => $this->llmResponse([
                'tanggal' => '2026-12-15',
                'item' => 'catatan sintetis',
                'jumlah' => 1,
                'satuan' => 'unit',
                'harga_total' => 1000,
                'jenis' => 'pemasukan',
                'klasifikasi' => 'usaha',
                'field_kosong' => [],
                'field_ragu' => [],
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $extraction
     */
    private function llmResponse(array $extraction): mixed
    {
        return Http::response([
            'choices' => [
                ['message' => ['content' => json_encode($extraction, JSON_THROW_ON_ERROR)]],
            ],
        ]);
    }

    private function authenticatePengguna(bool $withConsent = true): void
    {
        $usaha = Usaha::query()->create([
            'nama_usaha' => 'Warung Uji',
            'jenis_usaha' => 'Kuliner',
            'zona_waktu' => 'Asia/Jakarta',
        ]);
        $this->pengguna = Pengguna::query()->create([
            'id_usaha' => $usaha->id_usaha,
            'email_terenkripsi' => 'encrypted-test-email',
            'email_hash' => hash('sha256', 'owner@example.test'),
            'nama' => 'Pemilik Uji',
        ]);

        if ($withConsent) {
            Persetujuan::query()->create([
                'id_pengguna' => $this->pengguna->id_pengguna,
                'versi_pemberitahuan' => 'mvp-v1.0',
                'waktu_persetujuan' => now(),
                'status' => 'setuju',
            ]);
        }

        $this->token = bin2hex(random_bytes(32));

        Sesi::query()->create([
            'id_pengguna' => $this->pengguna->id_pengguna,
            'token_hash' => hash('sha256', $this->token),
            'dibuat_pada' => now()->subMinute(),
            'kedaluwarsa_pada' => now()->addHour(),
        ]);
    }

    private Pengguna $pengguna;

    private string $token;
}
