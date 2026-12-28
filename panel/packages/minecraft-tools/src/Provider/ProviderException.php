<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use RuntimeException;

/** A safe, user-presentable provider failure; upstream response bodies are never exposed. */
final class ProviderException extends RuntimeException
{
    public function __construct(string $message, public readonly int $statusCode = 502)
    {
        parent::__construct($message);
    }
}
