<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use AegisOneExtensions\MinecraftTools\Provider\CurseForgeClient;
use AegisOneExtensions\MinecraftTools\Provider\ProviderProject;
use AegisOneExtensions\MinecraftTools\Provider\ProviderVersion;

final class CurseForgeClientTest extends TestCase
{
    public function testFileLoaderLabelsAreNotExposedAsMinecraftVersions(): void
    {
        $client = new CurseForgeClient('test-key');
        $project = new ProviderProject('123', 'example', 'Example', '', 'https://www.curseforge.com/minecraft/mc-mods/example');
        $method = new ReflectionMethod($client, 'versionFromFile');
        $method->setAccessible(true);

        $version = $method->invoke($client, $project, [
            'id' => 456,
            'modId' => 123,
            'fileName' => 'example.jar',
            'displayName' => 'Example 1.0',
            'fileLength' => 123,
            'releaseType' => 1,
            'gameVersions' => ['1.20.1', 'Forge', 'Any'],
            'hashes' => [],
        ]);

        self::assertInstanceOf(ProviderVersion::class, $version);
        self::assertSame(['1.20.1'], $version->gameVersions);
        self::assertSame(['forge'], $version->loaders);
    }
}
