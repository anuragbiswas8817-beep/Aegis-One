<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Api;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Extensions\Laravel\Sanctum\NewAccessToken;
use AegisOne\Models\User;

interface CreatesAccountApiKeys
{
    /**
     * A user holds at most 25 account keys. The description and the allowed IPs are validated
     * here: the description is required, and each allowed IP must be an IP address or a CIDR
     * range. A key given no allowed IPs can be used from any address.
     *
     * @param  list<string>|null  $allowedIps
     *
     * @throws DisplayException
     */
    public function create(User $user, ?string $description, ?array $allowedIps): NewAccessToken;
}
