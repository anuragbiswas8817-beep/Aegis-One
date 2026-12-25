<?php

declare(strict_types=1);

namespace AegisOne\Exceptions\Service\Backup;

use AegisOne\Exceptions\DisplayException;

class BackupLockedException extends DisplayException
{
    public function __construct()
    {
        parent::__construct('Cannot delete a backup that is marked as locked.');
    }
}
