<?php

namespace App\Domain\TravelOrders\Exceptions;

use RuntimeException;

class TravelOrderDomainException extends RuntimeException
{
    public function __construct(string $message, private readonly int $statusCode)
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public static function forbidden(string $message): self
    {
        return new self($message, 403);
    }

    public static function notFound(string $message): self
    {
        return new self($message, 404);
    }

    public static function unprocessable(string $message): self
    {
        return new self($message, 422);
    }
}
