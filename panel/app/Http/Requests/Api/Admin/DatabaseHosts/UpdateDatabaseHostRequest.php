<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\DatabaseHosts;

use AegisOne\Enum\Permissions;
use AegisOne\Models\DatabaseHost;

class UpdateDatabaseHostRequest extends StoreDatabaseHostRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminDatabaseHostsUpdate];
    }

    /**
     * {@inheritdoc}
     */
    protected function extensionFieldsModel(): DatabaseHost
    {
        return $this->parameter('databaseHost', DatabaseHost::class);
    }
}
