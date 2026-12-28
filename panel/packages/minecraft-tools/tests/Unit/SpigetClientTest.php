<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use AegisOneExtensions\MinecraftTools\Provider\ProviderProject;
use AegisOneExtensions\MinecraftTools\Provider\SpigetClient;

final class SpigetClientTest extends TestCase
{
    public function testNumericVersionIdIsUsedForMetadataAndDownloadRoutes(): void
    {
        $version = $this->parseVersion([
            'id' => 663800,
            'uuid' => '023bffe3-2919-e15b-0039-d7d95036576a',
            'name' => '5.5.95',
            'releaseDate' => 1796935111,
            'resource' => 28140,
        ]);

        self::assertSame('663800', $version->id);
        self::assertSame('663800', $version->files[0]->id);
    }

    public function testUuidOnlyVersionMetadataIsRefusedInsteadOfGeneratingAnInvalidRoute(): void
    {
        $this->expectException(ProviderException::class);

        $this->parseVersion([
            'uuid' => '023bffe3-2919-e15b-0039-d7d95036576a',
            'name' => '5.5.95',
            'releaseDate' => 1796935111,
            'resource' => 28140,
        ]);
    }

    public function testVersionSearchUnwrapsMatchRowsAndAcceptsBareLists(): void
    {
        $client = new SpigetClient;
        $method = new ReflectionMethod($client, 'responseRows');
        $method->setAccessible(true);

        $wrapped = $method->invoke($client, ['match' => [['id' => 81, 'name' => 'Example']]]);
        $bare = $method->invoke($client, [['id' => 82, 'name' => 'Example']]);

        self::assertSame(81, $wrapped[0]['id']);
        self::assertSame(82, $bare[0]['id']);
    }

    /** @param array<string, mixed> $data */
    private function parseVersion(array $data): \AegisOneExtensions\MinecraftTools\Provider\ProviderVersion
    {
        $client = new SpigetClient;
        $project = new ProviderProject('28140', '28140', 'LuckPerms', '', 'https://www.spigotmc.org/resources/28140/');
        $method = new ReflectionMethod($client, 'versionFromResponse');
        $method->setAccessible(true);

        return $method->invoke($client, $project, $data);
    }
}
