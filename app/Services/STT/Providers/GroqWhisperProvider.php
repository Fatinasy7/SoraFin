<?php

namespace App\Services\STT\Providers;

final class GroqWhisperProvider extends OpenAiCompatibleWhisperProvider
{
    public function __construct(array $cfg)
    {
        parent::__construct(
            name: 'groq',
            baseUrl: $cfg['base_url'],
            apiKey: $cfg['api_key'],
            model: $cfg['model'],
            timeoutSeconds: $cfg['timeout_seconds'],
        );
    }
}
