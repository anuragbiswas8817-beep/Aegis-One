<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Backups;

use AegisOne\Models\Backup;
use AegisOne\Models\Node;

interface RestoresBackupStatuses
{
    /**
     * Return a server to a normal state once Wings reports how restoring one of its
     * backups ended. A restore that failed is recoverable by retrying it or reinstalling.
     */
    public function restoreStatus(string $backupUuid, Node $node, bool $successful): Backup;
}
