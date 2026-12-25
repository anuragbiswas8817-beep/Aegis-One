<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Client;

use AegisOne\Http\Concerns\ResolvesRequestContext;
use AegisOne\Http\Controllers\Api\Application\ApplicationApiController;

abstract class ClientApiController extends ApplicationApiController
{
    use ResolvesRequestContext;
}
