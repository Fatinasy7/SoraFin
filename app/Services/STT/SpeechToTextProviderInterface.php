<?php

namespace App\Services\STT;

interface SpeechToTextProviderInterface
{
    public function providerName(): string;

    /**
     * @throws SttProviderException
     */
    public function transcribe(string $absoluteAudioPath, string $mimeType, string $language = 'id'): SttResult;
}
