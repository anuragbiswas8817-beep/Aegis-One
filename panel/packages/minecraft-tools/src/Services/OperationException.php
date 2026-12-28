<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use RuntimeException;

final class OperationException extends RuntimeException
{
    public function __construct(string $message, public readonly int $statusCode = 422)
    {
        parent::__construct($message);
    }
}
