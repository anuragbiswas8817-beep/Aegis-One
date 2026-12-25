<?php

declare(strict_types=1);

namespace AegisOne\Tests\Integration\Http;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use AegisOne\Tests\Integration\IntegrationTestCase;

abstract class HttpTestCase extends IntegrationTestCase
{
    use DatabaseTransactions;
}
