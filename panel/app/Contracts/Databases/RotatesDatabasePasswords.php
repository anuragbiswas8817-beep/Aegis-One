<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Databases;

use AegisOne\Models\Database;
use Throwable;

interface RotatesDatabasePasswords
{
    /** @throws Throwable */
    public function rotate(Database $database): string;
}
