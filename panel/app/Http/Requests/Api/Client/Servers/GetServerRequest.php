<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers;

use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class GetServerRequest extends ClientApiRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
