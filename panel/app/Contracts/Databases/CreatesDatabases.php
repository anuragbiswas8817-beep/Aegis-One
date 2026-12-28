<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Databases;

use AegisOne\Exceptions\Service\Database\DatabaseClientFeatureNotEnabledException;
use AegisOne\Exceptions\Service\Database\TooManyDatabasesException;
use AegisOne\Models\Database;
use AegisOne\Models\Server;
use Throwable;

interface CreatesDatabases
{
    public function setValidateDatabaseLimit(bool $validate): self;

    /**
     * The input is validated here. The name must already carry the server's "s{server_id}_"
     * prefix (see DatabaseName::generateUnique()), and a database given no max_connections takes
     * the column default.
     *
     * @param  array<string, mixed>  $input  database, remote and database_host_id, and optionally max_connections
     *
     * @throws Throwable
     * @throws TooManyDatabasesException
     * @throws DatabaseClientFeatureNotEnabledException
     */
    public function create(Server $server, array $input): Database;
}
