<?php

namespace App\Providers;

use App\Services\Auth\GoogleIdentityVerifierInterface;
use App\Services\Auth\GoogleIdTokenVerifier;
use App\Services\STT\Providers\GroqWhisperProvider;
use App\Services\STT\Providers\OpenAiWhisperProvider;
use App\Services\STT\SpeechToTextManager;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GoogleIdentityVerifierInterface::class, GoogleIdTokenVerifier::class);

        $this->app->singleton(SpeechToTextManager::class, function ($app): SpeechToTextManager {
            $cfg = $app['config']->get('sorafin_stt');
            $providers = [
                'groq' => new GroqWhisperProvider($cfg['groq']),
                'openai' => new OpenAiWhisperProvider($cfg['openai']),
            ];
            $primaryName = $cfg['default_provider'];

            if (! isset($providers[$primaryName])) {
                throw new InvalidArgumentException('Provider STT default tidak dikenal.');
            }

            $fallbackName = $primaryName === 'groq' ? 'openai' : 'groq';

            return new SpeechToTextManager(
                primary: $providers[$primaryName],
                fallback: $providers[$fallbackName],
                fallbackEnabled: (bool) $cfg['fallback_enabled'],
                language: (string) $cfg['language'],
            );
        });
    }
}
