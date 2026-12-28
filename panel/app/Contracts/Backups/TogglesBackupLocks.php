<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Backups;

use AegisOne\Models\Backup;

interface TogglesBackupLocks
{
    public function toggle(Backup $backup): Backup;
}
