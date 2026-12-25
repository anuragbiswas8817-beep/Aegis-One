<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Backups;

use AegisOne\Models\Backup;
use AegisOne\Models\User;

interface GeneratesBackupDownloadLinks
{
    /**
     * A short-lived link the user can download the backup from: a presigned S3 URL, or a signed
     * link to the backup on its node.
     */
    public function generate(Backup $backup, User $user): string;
}
