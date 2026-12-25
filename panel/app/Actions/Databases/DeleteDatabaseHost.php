<?php

declare(strict_types=1);

namespace AegisOne\Actions\Databases;

use AegisOne\Contracts\Databases\DeletesDatabaseHosts;
use AegisOne\Exceptions\Service\HasActiveServersException;
use AegisOne\Models\DatabaseHost;

final readonly class DeleteDatabaseHost implements DeletesDatabaseHosts
{
    public function delete(DatabaseHost $host): void
    {
        if ($host->databases()->exists()) {
            throw new HasActiveServersException(trans('exceptions.databases.delete_has_databases'));
        }

        $host->delete();
    }
}
