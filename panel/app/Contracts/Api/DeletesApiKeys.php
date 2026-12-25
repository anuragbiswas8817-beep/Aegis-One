<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Api;

use AegisOne\Models\ApiKey;

interface DeletesApiKeys
{
    public function delete(ApiKey $key): void;
}
