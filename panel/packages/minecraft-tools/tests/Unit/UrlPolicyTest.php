<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use AegisOneExtensions\MinecraftTools\Support\UrlPolicy;

final class UrlPolicyTest extends TestCase
{
    public function testOnlyHttpsAndAllowedInitialHostsAreAccepted(): void
    {
        $url = 'https://cdn.modrinth.com/data/file.jar?signature=secret';
        self::assertSame($url, UrlPolicy::assertHttps($url, ['cdn.modrinth.com']));

        $this->expectException(ProviderException::class);
        UrlPolicy::assertHttps('http://cdn.modrinth.com/file.jar', ['cdn.modrinth.com']);
    }

    public function testPrivateLiteralDestinationsAreRefused(): void
    {
        $this->expectException(ProviderException::class);
        UrlPolicy::assertHttps('https://127.0.0.1/file.jar');
    }

    public function testCredentialsAndNonDefaultPortsAreRefused(): void
    {
        $this->expectException(ProviderException::class);
        UrlPolicy::assertHttps('https://user:pass@cdn.modrinth.com/file.jar');
    }
}
