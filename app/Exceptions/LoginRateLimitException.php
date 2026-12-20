<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Dilempar saat batas percobaan login dalam satu menit terlampaui.
 */
class LoginRateLimitException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $retryAfter,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
