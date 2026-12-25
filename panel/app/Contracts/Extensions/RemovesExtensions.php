<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Extensions;

interface RemovesExtensions
{
    public function remove(string $identifier): void;
}
