<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 MythicalSystems Studios
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

namespace App\Services\AegisOneNest;

/**
 * Error returned by a AegisOneNest agent (or raised when it cannot be reached).
 */
class AegisOneNestException extends \RuntimeException
{
    public function __construct(string $message, private readonly int $status = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $status, $previous);
    }

    /**
     * HTTP status returned by the agent, or 0 when it could not be reached.
     */
    public function getStatus(): int
    {
        return $this->status;
    }

    /**
     * Status to answer the panel request with: agent validation and conflict
     * errors are passed through, anything else is a bad gateway.
     */
    public function httpStatus(): int
    {
        return match ($this->status) {
            404, 409, 422 => $this->status,
            507 => 409,
            default => 502,
        };
    }
}
