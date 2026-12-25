<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Databases;

use Exception;
use AegisOne\Models\Database;

interface DeletesDatabases
{
    /** @throws Exception */
    public function delete(Database $database): ?bool;
}
