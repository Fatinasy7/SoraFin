<?php

namespace Tests\Unit;

use App\Services\STT\SpeechToTextManager;
use App\Services\STT\SpeechToTextProviderInterface;
use App\Services\STT\SttProviderException;
use App\Services\STT\SttResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class SpeechToTextManagerTest extends TestCase
{
    public function test_default_groq_provider_falls_back_to_openai_on_rate_limit(): void
    {
        $groqUrl = 'https://api.groq.com/openai/v1/audio/transcriptions';
        $openAiUrl = 'https://api.openai.com/v1/audio/transcriptions';
        Http::fake([
            $groqUrl => Http::response(['error' => 'Rate limited.'], 429),
            $openAiUrl => Http::response(['text' => 'fallback transcript']),
        ]);
        config([
            'sorafin_stt.default_provider' => 'groq',
            'sorafin_stt.fallback_enabled' => true,
            'sorafin_stt.groq.api_key' => 'test-groq-key',
            'sorafin_stt.openai.api_key' => 'test-openai-key',
        ]);
        Log::spy();
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        $result = app(SpeechToTextManager::class)
            ->transcribeAndCleanup($path, 'audio/webm');

        $this->assertSame('fallback transcript', $result->transcript);
        $this->assertSame('openai', $result->provider);
        $this->assertTrue($result->usedFallback);
        $this->assertFileDoesNotExist($path);
        Http::assertSent(fn (Request $request): bool => $request->url() === $groqUrl);
        Http::assertSent(fn (Request $request): bool => $request->url() === $openAiUrl);
        Log::shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'STT provider failed'
                && ($context['stage'] ?? null) === 'primary'
                && ($context['provider'] ?? null) === 'groq'
                && ($context['model'] ?? null) === 'whisper-large-v3-turbo'
                && ($context['http_status'] ?? null) === 429
                && ($context['error_code'] ?? null) === 'rate_limited'
                && ($context['fallback_triggered'] ?? null) === true
                && ! array_key_exists('id_klien', $context)
                && ! array_key_exists('user_id', $context)
                && ! array_key_exists('transcript', $context),
        );
    }

    public function test_successful_primary_transcription_deletes_the_temporary_file(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'synthetic audio content');

        $primary = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'groq';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                return new SttResult('transkrip sintetis', 'groq', 'whisper-test');
            }
        };
        $fallback = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'openai';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                throw new RuntimeException('Fallback should not run.');
            }
        };

        try {
            $result = (new SpeechToTextManager($primary, $fallback))
                ->transcribeAndCleanup($path, 'audio/webm');

            $this->assertSame('transkrip sintetis', $result->transcript);
            $this->assertFalse($result->usedFallback);
            $this->assertFileDoesNotExist($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_timeout_from_primary_uses_fallback_and_logs_safe_context(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        $primary = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'groq';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                throw new SttProviderException(
                    'groq',
                    503,
                    'Synthetic network timeout.',
                    true,
                    new ConnectionException('Operation timed out.'),
                    'whisper-large-v3-turbo',
                );
            }
        };
        $fallback = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'openai';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                return new SttResult('transkrip', 'openai', 'gpt-4o-mini-transcribe');
            }
        };

        Log::spy();
        $result = (new SpeechToTextManager($primary, $fallback))
            ->transcribeAndCleanup($path, 'audio/webm');

        $this->assertSame('transkrip', $result->transcript);
        $this->assertSame('openai', $result->provider);
        $this->assertTrue($result->usedFallback);
        $this->assertFileDoesNotExist($path);
        Log::shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'STT provider failed'
                && ($context['provider'] ?? null) === 'groq'
                && ($context['model'] ?? null) === 'whisper-large-v3-turbo'
                && ($context['http_status'] ?? null) === 503
                && ($context['error_code'] ?? null) === 'timeout'
                && ($context['fallback_triggered'] ?? null) === true
                && ! array_key_exists('id_klien', $context)
                && ! array_key_exists('user_id', $context)
                && ! array_key_exists('transcript', $context),
        );
    }

    public function test_fallback_failure_still_deletes_the_temporary_file(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'synthetic audio content');

        $primary = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'groq';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                throw new SttProviderException('groq', 429, 'Synthetic rate limit.');
            }
        };
        $fallback = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'openai';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                throw new SttProviderException('openai', 503, 'Synthetic provider failure.');
            }
        };

        try {
            (new SpeechToTextManager($primary, $fallback))
                ->transcribeAndCleanup($path, 'audio/webm');
            $this->fail('Expected the fallback provider exception.');
        } catch (SttProviderException $exception) {
            $this->assertSame('openai', $exception->provider);
        } finally {
            $this->assertFileDoesNotExist($path);
        }
    }

    public function test_non_retryable_primary_failure_does_not_use_fallback_and_deletes_audio(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        $primary = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'groq';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                throw new SttProviderException('groq', 422, 'Invalid audio.', false);
            }
        };
        $fallback = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'openai';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                throw new SttProviderException('openai', 503, 'Fallback should not run.');
            }
        };

        try {
            (new SpeechToTextManager($primary, $fallback))
                ->transcribeAndCleanup($path, 'audio/webm');
            $this->fail('Expected a non-retryable provider exception.');
        } catch (SttProviderException $exception) {
            $this->assertSame(422, $exception->statusCode);
        }

        $this->assertFileDoesNotExist($path);
    }

    public function test_audio_is_deleted_when_provider_throws_an_unexpected_exception(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sorafin-stt-');
        file_put_contents($path, 'audio fixture');

        $provider = new class implements SpeechToTextProviderInterface
        {
            public function providerName(): string
            {
                return 'groq';
            }

            public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
            {
                throw new RuntimeException('Unexpected failure.');
            }
        };

        try {
            (new SpeechToTextManager($provider, $provider))
                ->transcribeAndCleanup($path, 'audio/webm');
            $this->fail('Expected the provider exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Unexpected failure.', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($path);
    }
}
