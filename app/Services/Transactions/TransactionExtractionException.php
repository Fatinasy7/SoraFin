<?php

namespace App\Services\Transactions;

use RuntimeException;

final class TransactionExtractionException extends RuntimeException
{
    public static function unavailable(): self
    {
        return new self('Layanan ekstraksi transaksi tidak tersedia.');
    }
}
