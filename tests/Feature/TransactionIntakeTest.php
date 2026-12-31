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
            'text' => 'Isi berbeda pada retry',
        ]);
        $second->assertOk()
            ->assertJsonPath('pesan.transkrip', 'Penjualan sayur Rp 25.000');

        $this->assertDatabaseCount('pesan', 1);
        $this->assertDatabaseCount('transaksi', 1);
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
    private function makeAudioUpload(string $mimeType = 'audio/webm'): array
    {
        $path = tempnam(sys_get_temp_dir(), 'sorafin-audio-test-');
        file_put_contents($path, 'synthetic audio content');
        $audio = new class($path, 'voice.webm', 'audio/webm', UPLOAD_ERR_OK, true, $mimeType) extends UploadedFile
        {
            public function __construct(
                string $path,
                string $originalName,
                ?string $mimeType,
                int $error,
                bool $test,
                private readonly string $serverMimeType,
            ) {
                parent::__construct($path, $originalName, $mimeType, $error, $test);
            }

            public function getMimeType(): ?string
            {
                return $this->serverMimeType;
            }
        };

        return [$path, $audio];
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

    private function authenticatePengguna(): void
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
        Persetujuan::query()->create([
            'id_pengguna' => $this->pengguna->id_pengguna,
            'versi_pemberitahuan' => 'mvp-v1.0',
            'waktu_persetujuan' => now(),
            'status' => 'setuju',
        ]);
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
