<?php

namespace App\Services\STT\Providers;

final class OpenAiWhisperProvider extends OpenAiCompatibleWhisperProvider
{
    public function __construct(array $cfg)
    {
        parent::__construct(
            name: 'openai',
            baseUrl: $cfg['base_url'],
            apiKey: $cfg['api_key'],
            model: $cfg['model'],
            timeoutSeconds: $cfg['timeout_seconds'],
        );
    }
}
