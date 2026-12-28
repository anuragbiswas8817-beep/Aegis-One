<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use AegisOneExtensions\MinecraftTools\Services\WingsDownloadClient;

final class WingsDownloadClientTest extends TestCase
{
    public function testActiveDownloadsUseWingsGoFieldNamesAndNormalizeProgress(): void
    {
        $client = (new ReflectionClass(WingsDownloadClient::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod($client, 'normalizeActiveDownloads');
        $method->setAccessible(true);

        $downloads = $method->invoke($client, [
            ['Identifier' => '11111111-1111-4111-8111-111111111111', 'Progress' => 0.25],
            ['Identifier' => '22222222-2222-4222-8222-222222222222', 'Progress' => 4],
            ['identifier' => '33333333-3333-4333-8333-333333333333', 'progress' => 0.5],
            ['Identifier' => 'invalid', 'Progress' => 'not-numeric'],
        ]);

        self::assertSame(0.25, $downloads['11111111-1111-4111-8111-111111111111']['progress']);
        self::assertSame(1.0, $downloads['22222222-2222-4222-8222-222222222222']['progress']);
        self::assertSame(0.5, $downloads['33333333-3333-4333-8333-333333333333']['progress']);
        self::assertCount(3, $downloads);
    }
}
