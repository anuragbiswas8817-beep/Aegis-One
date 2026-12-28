<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use AegisOneExtensions\MinecraftTools\Provider\ModrinthClient;
use AegisOneExtensions\MinecraftTools\Provider\ProviderProject;

final class ModrinthClientTest extends TestCase
{
    public function testSearchHitUsesVersionsForMinecraftCompatibilityMetadata(): void
    {
        $client = new ModrinthClient;
        $method = new ReflectionMethod($client, 'projectFromSearch');
        $method->setAccessible(true);

        $project = $method->invoke($client, [
            'project_id' => 'AANobbMI',
            'slug' => 'sodium',
            'title' => 'Sodium',
            'project_type' => 'mod',
            'categories' => ['fabric'],
            'versions' => ['1.20.1', '1.21'],
        ]);

        self::assertInstanceOf(ProviderProject::class, $project);
        self::assertSame(['1.20.1', '1.21'], $project->gameVersions);
        self::assertSame(['fabric'], $project->loaders);
    }
}
