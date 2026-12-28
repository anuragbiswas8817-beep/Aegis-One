<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Servers\Databases;

use AegisOne\Services\Acl\Api\AdminAcl;

class ServerDatabaseWriteRequest extends GetServerDatabasesRequest
{
    protected int $permission = AdminAcl::WRITE;
}
