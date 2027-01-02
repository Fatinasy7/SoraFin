<?php

namespace App\Services\STT\Providers;

use App\Services\STT\SpeechToTextProviderInterface;
use App\Services\STT\SttProviderException;
use App\Services\STT\SttResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

abstract class OpenAiCompatibleWhisperProvider implements SpeechToTextProviderInterface
{
    public function __construct(
        private readonly string $name,
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly int $timeoutSeconds,
    ) {}

    public function providerName(): string
    {
        return $this->name;
    }

    public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult
    {
        if (empty($this->apiKey)) {
            throw new SttProviderException(
                $this->name,
                500,
                "API key {$this->name} belum dikonfigurasi.",
                model: $this->model,
            );
        }

        if (! is_readable($absoluteAudioPath)) {
            throw new SttProviderException(
                $this->name,
                422,
                'Berkas audio sementara tidak dapat dibaca.',
                false,
                model: $this->model,
            );
        }

        $handle = fopen($absoluteAudioPath, 'rb');

        if ($handle === false) {
            throw new SttProviderException(
                $this->name,
                500,
                'Gagal membuka stream berkas audio.',
                model: $this->model,
            );
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->connectTimeout(min(5, $this->timeoutSeconds))
                ->timeout($this->timeoutSeconds)
                ->acceptJson()
                ->attach('file', $handle, basename($absoluteAudioPath), ['Content-Type' => $mimeType])
                ->post(rtrim($this->baseUrl, '/').'/audio/transcriptions', [
                    'model' => $this->model,
                    'language' => $language,
                    'response_format' => 'json',
                ]);
        } catch (ConnectionException $exception) {
            throw new SttProviderException(
                $this->name,
                503,
                "Gangguan jaringan ke STT {$this->name}.",
                true,
                $exception,
                $this->model,
            );
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        $status = $response->status();

        if ($response->failed()) {
            $retryable = $status === 408 || $status === 429 || $status >= 500;

            throw new SttProviderException(
                $this->name,
                $status,
                "Permintaan STT {$this->name} gagal dengan status HTTP {$status}.",
                $retryable,
                model: $this->model,
            );
        }

        $text = $response->json('text');

        if (! is_string($text)) {
            throw new SttProviderException(
                $this->name,
                502,
                "Respons STT {$this->name} tidak valid.",
                model: $this->model,
            );
        }

        return new SttResult(
            transcript: trim($text),
            provider: $this->name,
            model: $this->model,
        );
    }
}
