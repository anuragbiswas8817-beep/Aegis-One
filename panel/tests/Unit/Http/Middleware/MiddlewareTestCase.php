<?php

declare(strict_types=1);

namespace AegisOne\Tests\Unit\Http\Middleware;

use AegisOne\Tests\Assertions\MiddlewareAttributeAssertionsTrait;
use AegisOne\Tests\TestCase;
use AegisOne\Tests\Traits\Http\MocksMiddlewareClosure;
use AegisOne\Tests\Traits\Http\RequestMockHelpers;

abstract class MiddlewareTestCase extends TestCase
{
    use MiddlewareAttributeAssertionsTrait;
    use MocksMiddlewareClosure;
    use RequestMockHelpers;

    /**
     * Setup tests with a mocked request object and normal attributes.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->buildRequestMock();
    }
}
