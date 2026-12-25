<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Backups;

use AegisOne\Actions\Backups\RestoreBackup;
use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class RestoreBackupRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permissions::BackupRestore->value;
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return RestoreBackup::rules();
    }
}
