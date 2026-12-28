<?php

declare(strict_types=1);

namespace AegisOne\Exceptions\Service\Database;

use AegisOne\Exceptions\DisplayException;

class TooManyDatabasesException extends DisplayException
{
    public function __construct()
    {
        parent::__construct('Operation aborted: creating a new database would put this server over the defined limit.');
    }
}
