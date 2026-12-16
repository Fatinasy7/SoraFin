<?php

namespace App\Services\STT;

final readonly class SttResult
{
    public function __construct(
        public string $transcript,
        public string $provider,
        public string $model,
        public bool $usedFallback = false,
        public ?int $durationSeconds = null,
    ) {}
}
