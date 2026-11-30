<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class BookingException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        public readonly ?string $field = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
