<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client;

use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Http\Requests\Api\Application\ApplicationApiRequest;
use AegisOne\Models\Server;
use AegisOne\Models\User;

/**
 * @method User user($guard = null)
 */
class ClientApiRequest extends ApplicationApiRequest
{
    /**
     * Determine if the current user is authorized to perform the requested action against the API.
     */
    public function authorize(): bool
    {
        if ($this instanceof ClientPermissionsRequest) {
            $server = $this->parameter('server', Server::class);

            return $this->user()->can($this->permission(), $server);
        }

        return true;
    }
}
