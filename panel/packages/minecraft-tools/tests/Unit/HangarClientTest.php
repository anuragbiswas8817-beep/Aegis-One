<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use AegisOneExtensions\MinecraftTools\Provider\HangarClient;
use AegisOneExtensions\MinecraftTools\Provider\ProviderProject;
use AegisOneExtensions\MinecraftTools\Provider\ProviderVersion;

final class HangarClientTest extends TestCase
{
    private HangarClient $client;
    private ProviderProject $project;

    protected function setUp(): void
    {
        $this->client = new HangarClient;
        $this->project = new ProviderProject('31', 'ViaVersion', 'ViaVersion', '', 'https://hangar.papermc.io/ViaVersion/ViaVersion');
    }

    public function testPlatformKeysAreNormalizedWithoutMixingVelocityVersionsIntoMinecraftVersions(): void
    {
        $paper = $this->parseVersion('PAPER');
        self::assertSame('paper', $paper->platform);
        self::assertSame(['1.20.1'], $paper->gameVersions);
        self::assertSame(['paper'], $paper->loaders);
        self::assertCount(1, $paper->files);

        $velocity = $this->parseVersion('velocity');
        self::assertSame('velocity', $velocity->platform);
        self::assertSame([], $velocity->gameVersions);
        self::assertSame(['velocity'], $velocity->loaders);
        self::assertCount(1, $velocity->files);
        self::assertSame('velocity', $velocity->files[0]->platform);
    }

    public function testProjectMetadataOnlyAggregatesMinecraftPlatformVersions(): void
    {
        $method = new ReflectionMethod($this->client, 'projectFromResponse');
        $method->setAccessible(true);
        $project = $method->invoke($this->client, [
            'id' => 31,
            'name' => 'ViaVersion',
            'namespace' => ['owner' => 'ViaVersion', 'slug' => 'ViaVersion'],
            'supportedPlatforms' => [
                'PAPER' => ['1.20.1'],
                'VELOCITY' => ['4.0.0'],
            ],
        ]);

        self::assertInstanceOf(ProviderProject::class, $project);
        self::assertSame(['paper', 'velocity'], $project->loaders);
        self::assertSame(['1.20.1'], $project->gameVersions);
    }

    /** @param array<string, mixed> $overrides */
    private function parseVersion(string $platform, array $overrides = []): ProviderVersion
    {
        $data = [
            'id' => 37432,
            'projectId' => 31,
            'name' => '5.13.3',
            'createdAt' => '2026-01-01T00:00:00Z',
            'channel' => ['name' => 'Release'],
            'downloads' => [
                'PAPER' => [
                    'fileInfo' => ['name' => 'paper.jar', 'sizeBytes' => 123, 'sha256Hash' => 'paper-hash'],
                    'downloadUrl' => 'https://hangarcdn.papermc.io/paper.jar',
                ],
                'VELOCITY' => [
                    'fileInfo' => ['name' => 'velocity.jar', 'sizeBytes' => 123, 'sha256Hash' => 'velocity-hash'],
                    'downloadUrl' => 'https://hangarcdn.papermc.io/velocity.jar',
                ],
            ],
            'platformDependencies' => [
                'PAPER' => ['1.20.1'],
                'VELOCITY' => ['4.0.0'],
            ],
        ];
        $method = new ReflectionMethod($this->client, 'versionFromResponse');
        $method->setAccessible(true);

        return $method->invoke($this->client, $this->project, [...$data, ...$overrides], $platform);
    }
}
