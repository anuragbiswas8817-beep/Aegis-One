<?php

declare(strict_types=1);

use AegisOne\Models\Server;

function resellerBillingCreateServer(array $attributes = []): Server
{
    return Server::factory()->withRelationships()->create($attributes);
}
