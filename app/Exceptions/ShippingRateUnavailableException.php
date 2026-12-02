<?php

namespace App\Exceptions;

use RuntimeException;

class ShippingRateUnavailableException extends RuntimeException
{
    public function __construct(
        string $message = 'Layanan cek ongkos kirim sedang tidak tersedia. Silakan coba beberapa saat lagi atau hubungi admin.',
        int $code = 503,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}

