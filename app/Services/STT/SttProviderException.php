<?php

namespace App\Services\STT;

use RuntimeException;
use Throwable;

final class SttProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $provider,
        public readonly int $statusCode,
        string $message,
        public readonly bool $retryable = true,
        ?Throwable $previous = null,
        public readonly ?string $model = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
