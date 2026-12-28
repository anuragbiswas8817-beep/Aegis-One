<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use AegisOneExtensions\MinecraftTools\Support\ServerContextDetector;

final class ServerContextDetectorTest extends TestCase
{
    private ServerContextDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new ServerContextDetector;
    }

    public function testPaperContextIsNormalizedWithoutExposingRawVariables(): void
    {
        $context = $this->detector->fromVariables('Paper', ['minecraft'], [
            'MINECRAFT_VERSION' => '1.21.4',
            'BUILD_NUMBER' => '120',
            'DL_PATH' => 'https://private.example/server.jar',
            'STARTUP' => 'java -jar secret.jar',
            'SERVER_JARFILE' => 'secret.jar',
        ]);

        self::assertTrue($context['detected']);
        self::assertSame('java', $context['edition']);
        self::assertSame('paper', $context['software']);
        self::assertSame('1.21.4', $context['minecraft_version']);
        self::assertSame('120', $context['software_version']);
        self::assertSame('paper', $context['loader']);
        self::assertArrayNotHasKey('DL_PATH', $context);
        self::assertArrayNotHasKey('STARTUP', $context);
        self::assertArrayNotHasKey('SERVER_JARFILE', $context);
    }

    public function testBedrockTakesPrecedenceOverMinecraftTag(): void
    {
        $context = $this->detector->fromVariables('Bedrock Server', ['minecraft', 'bedrock'], [
            'BEDROCK_VERSION' => '1.21.40',
            'MINECRAFT_VERSION' => '1.21.4',
        ]);

        self::assertSame('bedrock', $context['edition']);
        self::assertSame('bedrock', $context['software']);
        self::assertSame('1.21.40', $context['minecraft_version']);
    }

    public function testForgeUsesOnlyKnownVersionVariables(): void
    {
        $context = $this->detector->fromVariables('Forge Minecraft', ['minecraft'], [
            'MC_VERSION' => '1.20.1',
            'FORGE_VERSION' => '47.3.0',
            'BUILD_TYPE' => 'recommended',
        ]);

        self::assertSame('forge', $context['software']);
        self::assertSame('1.20.1', $context['minecraft_version']);
        self::assertSame('47.3.0', $context['software_version']);
        self::assertSame('recommended', $context['build_type']);
    }

    public function testLatestIsNotPresentedAsAConcreteVersion(): void
    {
        $context = $this->detector->fromVariables('Paper', ['minecraft'], ['MINECRAFT_VERSION' => 'latest']);
        self::assertNull($context['minecraft_version']);
    }

    public function testEggNameVariantsAreRecognizedWithoutWordBoundaries(): void
    {
        $bungee = $this->detector->fromVariables('BungeeCord', ['minecraft'], ['BUNGEE_VERSION' => '1.20']);
        self::assertSame('bungee', $bungee['software']);
        self::assertSame('bungee', $bungee['loader']);

        $sponge = $this->detector->fromVariables('SpongeVanilla', ['minecraft'], ['MINECRAFT_VERSION' => '1.20.1']);
        self::assertSame('sponge', $sponge['software']);
        self::assertSame('1.20.1', $sponge['minecraft_version']);
    }

    public function testNonMinecraftServerIsNotDetected(): void
    {
        $context = $this->detector->fromVariables('Rust', ['rust'], ['VANILLA_VERSION' => '1.20.1']);
        self::assertFalse($context['detected']);
        self::assertSame('unknown', $context['software']);
    }
}
