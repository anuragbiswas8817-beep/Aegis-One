<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use AegisOneExtensions\MinecraftTools\Provider\ProviderFile;
use AegisOneExtensions\MinecraftTools\Provider\ProviderProject;
use AegisOneExtensions\MinecraftTools\Provider\ProviderVersion;

final class ProviderVersionTest extends TestCase
{
    public function testPreferredHashUsesStrongestProviderAlgorithm(): void
    {
        $file = new ProviderFile('f', 'plugin.jar', 10, [
            ['algorithm' => 'md5', 'value' => 'md5-value'],
            ['algorithm' => 'sha256', 'value' => 'sha256-value'],
            ['algorithm' => 'sha512', 'value' => 'sha512-value'],
        ]);

        self::assertSame(['algorithm' => 'sha512', 'value' => 'sha512-value'], $file->preferredHash());
        self::assertArrayNotHasKey('downloadUrl', $file->toArray());
    }

    public function testAmbiguousFilesRequireAnExplicitChoice(): void
    {
        $version = $this->version([
            new ProviderFile('one', 'one.jar', 10),
            new ProviderFile('two', 'two.jar', 10),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $version->selectFile();
    }

    public function testPrimaryFileCanBeSelectedUnambiguously(): void
    {
        $primary = new ProviderFile('one', 'one.jar', 10, primary: true);
        $version = $this->version([new ProviderFile('two', 'two.jar', 10), $primary]);

        self::assertSame($primary, $version->selectFile());
    }

    private function version(array $files): ProviderVersion
    {
        return new ProviderVersion(
            project: new ProviderProject('p', 'project', 'Project', '', 'https://example.com'),
            id: 'v',
            name: 'Version',
            channel: 'release',
            publishedAt: null,
            files: $files,
        );
    }
}
