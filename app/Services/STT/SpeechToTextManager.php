<?php

namespace App\Services\STT;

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

    public function transcribeAndCleanup(string $absoluteAudioPath, string $mimeType, int $userId, string $idKlien): SttResult
    {
        try {
            try {
                $result = $this->primary->transcribe($absoluteAudioPath, $mimeType, $this->language);
                $this->recordUsageMetric($userId, $idKlien, $result->provider, false);

                return $result;
            } catch (SttProviderException $primaryError) {
                $canFallback = $this->fallbackEnabled && $primaryError->retryable;

                Log::warning('STT primary gagal', [
                    'provider' => $primaryError->provider,
                    'http_status' => $primaryError->statusCode,
                    'fallback_triggered' => $canFallback,
                ]);

                if (! $canFallback) {
                    throw $primaryError;
                }

                $fallbackResult = $this->fallback->transcribe($absoluteAudioPath, $mimeType, $this->language);
                $this->recordUsageMetric($userId, $idKlien, $fallbackResult->provider, true);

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

    private function recordUsageMetric(int $userId, string $idKlien, string $provider, bool $usedFallback): void
    {
        Log::info('STT usage recorded', [
            'user_id' => $userId,
            'id_klien' => $idKlien,
            'provider' => $provider,
            'used_fallback' => $usedFallback,
        ]);
    }
}
