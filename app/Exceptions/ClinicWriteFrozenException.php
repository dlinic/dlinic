<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ClinicWriteFrozenException extends HttpException
{
    public function __construct(
        string $message = 'العيادة قيد الترقية والصيانة المؤقتة، يرجى المحاولة بعد قليل.',
        ?\Throwable $previous = null,
        array $headers = ['Retry-After' => '30'],
        int $code = 0,
    ) {
        parent::__construct(503, $message, $previous, $headers, $code);
    }
}
