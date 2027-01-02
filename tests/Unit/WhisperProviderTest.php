<?php

namespace Tests\Unit;

use App\Services\STT\Providers\GroqWhisperProvider;
use App\Services\STT\SttProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhisperProviderTest extends TestCase
{
    public function test_it_sends_audio_to_groq_and_returns_the_transcript(): void
    {
        $url = 'https://api.groq.com/openai/v1/audio/transcriptions';
        Http::fake([
            $url => Http::response(['text' => '  Halo, SoraFin.  ']),
        ]);
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        try {
            $result = (new GroqWhisperProvider([
                'base_url' => 'https://api.groq.com/openai/v1',
                'api_key' => 'test-api-key',
                'model' => 'whisper-large-v3-turbo',
                'timeout_seconds' => 25,
            ]))->transcribe($path, 'audio/webm', 'id');

            $this->assertSame('Halo, SoraFin.', $result->transcript);
            $this->assertSame('groq', $result->provider);
            $this->assertSame('whisper-large-v3-turbo', $result->model);
            Http::assertSent(fn (Request $request): bool => $request->url() === $url
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer test-api-key')
                && $request->hasHeader('Content-Type')
                && $request->hasFile('file')
            );
        } finally {
            @unlink($path);
        }
    }

    public function test_rate_limit_response_is_retryable(): void
    {
        $url = 'https://api.groq.com/openai/v1/audio/transcriptions';
        Http::fake([
            $url => Http::response(['error' => 'Rate limited.'], 429),
        ]);
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        try {
            try {
                (new GroqWhisperProvider([
                    'base_url' => 'https://api.groq.com/openai/v1',
                    'api_key' => 'test-api-key',
                    'model' => 'whisper-large-v3-turbo',
                    'timeout_seconds' => 25,
                ]))->transcribe($path, 'audio/webm');

                $this->fail('Expected a rate-limit exception.');
            } catch (SttProviderException $exception) {
                $this->assertSame(429, $exception->statusCode);
                $this->assertTrue($exception->retryable);
                $this->assertSame('whisper-large-v3-turbo', $exception->model);
            }
        } finally {
            @unlink($path);
        }
    }

    public function test_model_not_found_is_not_retryable(): void
    {
        $url = 'https://api.groq.com/openai/v1/audio/transcriptions';
        Http::fake([
            $url => Http::response(['error' => 'Model not found.'], 404),
        ]);
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        try {
            try {
                (new GroqWhisperProvider([
                    'base_url' => 'https://api.groq.com/openai/v1',
                    'api_key' => 'test-api-key',
                    'model' => 'whisper-invalid',
                    'timeout_seconds' => 25,
                ]))->transcribe($path, 'audio/webm');

                $this->fail('Expected a model-not-found exception.');
            } catch (SttProviderException $exception) {
                $this->assertSame(404, $exception->statusCode);
                $this->assertFalse($exception->retryable);
                $this->assertSame('whisper-invalid', $exception->model);
            }
        } finally {
            @unlink($path);
        }
    }

    public function test_timeout_is_retryable_and_preserves_provider_model_context(): void
    {
        $url = 'https://api.groq.com/openai/v1/audio/transcriptions';
        Http::fake([
            $url => static function (): never {
                throw new ConnectionException('Operation timed out.');
            },
        ]);
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        try {
            try {
                (new GroqWhisperProvider([
                    'base_url' => 'https://api.groq.com/openai/v1',
                    'api_key' => 'test-api-key',
                    'model' => 'whisper-large-v3-turbo',
                    'timeout_seconds' => 25,
                ]))->transcribe($path, 'audio/webm');

                $this->fail('Expected a timeout exception.');
            } catch (SttProviderException $exception) {
                $this->assertSame(503, $exception->statusCode);
                $this->assertTrue($exception->retryable);
                $this->assertSame('whisper-large-v3-turbo', $exception->model);
                $this->assertInstanceOf(ConnectionException::class, $exception->getPrevious());
            }
        } finally {
            @unlink($path);
        }
    }
}
