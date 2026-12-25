<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Backups;

use AegisOne\Enum\Permissions;

class DownloadBackupRequest extends ViewBackupRequest
{
    public function permission(): string
    {
        return Permissions::BackupDownload->value;
    }
}
