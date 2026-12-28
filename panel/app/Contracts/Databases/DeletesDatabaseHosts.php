<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Databases;

use AegisOne\Exceptions\Service\HasActiveServersException;
use AegisOne\Models\DatabaseHost;

interface DeletesDatabaseHosts
{
    /**
     * A host with databases on it is not deleted.
     *
     * @throws HasActiveServersException
     */
    public function delete(DatabaseHost $host): void;
}
