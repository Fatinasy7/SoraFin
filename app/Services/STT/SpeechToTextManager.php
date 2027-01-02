<?php

namespace App\Services\STT;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class SpeechToTextManager
{
    public function __construct(
        private readonly SpeechToTextProviderInterface $primary,
        private readonly SpeechToTextProviderInterface $fallback,
        private readonly bool $fallbackEnabled = true,
        private readonly string $language = 'id',
    ) {}

    public function transcribeAndCleanup(string $absoluteAudioPath, string $mimeType): SttResult
    {
        try {
            try {
                $result = $this->primary->transcribe($absoluteAudioPath, $mimeType, $this->language);
                $this->recordUsageMetric($result, false);

                return $result;
            } catch (SttProviderException $primaryError) {
                $canFallback = $this->fallbackEnabled && $primaryError->retryable;

                $this->logProviderFailure($primaryError, 'primary', $canFallback);

                if (! $canFallback) {
                    throw $primaryError;
                }

                try {
                    $fallbackResult = $this->fallback->transcribe($absoluteAudioPath, $mimeType, $this->language);
                } catch (SttProviderException $fallbackError) {
                    $this->logProviderFailure($fallbackError, 'fallback', false);

                    throw $fallbackError;
                }

                $this->recordUsageMetric($fallbackResult, true);

                return new SttResult(
                    transcript: $fallbackResult->transcript,
                    provider: $fallbackResult->provider,
                    model: $fallbackResult->model,
                    usedFallback: true,
                    durationSeconds: $fallbackResult->durationSeconds,
                );
            }
        } finally {
            if ((file_exists($absoluteAudioPath) || is_link($absoluteAudioPath)) && ! @unlink($absoluteAudioPath)) {
                throw new RuntimeException('Gagal menghapus berkas audio sementara.');
            }
        }
    }

    private function logProviderFailure(SttProviderException $exception, string $stage, bool $fallbackTriggered): void
    {
        Log::warning('STT provider failed', [
            'stage' => $stage,
            'provider' => $exception->provider,
            'model' => $exception->model,
            'http_status' => $exception->statusCode,
            'error_code' => $this->errorCode($exception),
            'fallback_triggered' => $fallbackTriggered,
        ]);
    }

    private function errorCode(SttProviderException $exception): string
    {
        if ($exception->getPrevious() instanceof ConnectionException) {
            $message = mb_strtolower($exception->getPrevious()->getMessage());

            return str_contains($message, 'timeout') || str_contains($message, 'timed out')
                ? 'timeout'
                : 'connection_error';
        }

        return match ($exception->statusCode) {
            404 => 'model_not_found',
            408, 504 => 'timeout',
            429 => 'rate_limited',
            default => 'provider_error',
        };
    }

    private function recordUsageMetric(SttResult $result, bool $usedFallback): void
    {
        Log::info('STT usage recorded', [
            'provider' => $result->provider,
            'model' => $result->model,
            'used_fallback' => $usedFallback,
            'duration_seconds' => $result->durationSeconds,
        ]);
    }
}
