<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use AegisOneExtensions\MinecraftTools\Support\DownloadUrlResolver;

final class DownloadUrlResolverTest extends TestCase
{
    public function testRedirectIsResolvedWithoutAutomaticFollowing(): void
    {
        $mock = new MockHandler([
            new Response(302, ['Location' => 'https://93.184.216.35/plugin.jar']),
            new Response(200, ['Content-Length' => '123', 'Content-Disposition' => 'attachment; filename="plugin.jar"']),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            $result = $resolver->resolve('https://93.184.216.34/download', ['93.184.216.34'], probe: true);
        } finally {
            restore_error_handler();
        }

        self::assertSame('https://93.184.216.35/plugin.jar', $result->url);
        self::assertSame(123, $result->size);
        self::assertSame('plugin.jar', $result->fileName);
        self::assertSame(0, $mock->count());
    }

    public function testHeadWithoutLengthFallsBackToGet(): void
    {
        $mock = new MockHandler([
            new Response(200),
            new Response(200, ['Content-Length' => '123']),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        $result = $resolver->resolve('https://93.184.216.34/plugin.jar', ['93.184.216.34'], probe: true);

        self::assertSame(123, $result->size);
        self::assertSame(0, $mock->count());
    }

    public function testMissingFinalLengthIsRefused(): void
    {
        $mock = new MockHandler([
            new Response(200),
            new Response(200),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        $this->expectException(ProviderException::class);
        $resolver->resolve('https://93.184.216.34/plugin.jar', ['93.184.216.34'], probe: true);
    }

    public function testPrivateRedirectTargetIsRefusedBeforeAnotherRequest(): void
    {
        $mock = new MockHandler([
            new Response(302, ['Location' => 'https://127.0.0.1/private.jar']),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        $this->expectException(ProviderException::class);
        $resolver->resolve('https://93.184.216.34/download', ['93.184.216.34'], probe: true);
    }

    public function testProviderSourceHeaderIsPreserved(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Length' => '123', 'X-Spiget-File-Source' => 'cdn']),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        $result = $resolver->resolve('https://93.184.216.34/plugin.jar', ['93.184.216.34'], probe: true);

        self::assertSame('cdn', $result->source);
    }

    public function testExternalRedirectHostCanBeRefusedWithoutSourceHeader(): void
    {
        $mock = new MockHandler([
            new Response(302, ['Location' => 'https://93.184.216.35/plugin.jar']),
            new Response(200, ['Content-Length' => '123']),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        try {
            $resolver->resolve(
                'https://93.184.216.34/download',
                ['93.184.216.34'],
                probe: true,
                allowExternalSource: false,
            );
            self::fail('An external redirect host was not refused.');
        } catch (ProviderException) {
            self::assertSame(1, $mock->count());
        }
    }

    public function testAllowedRedirectHostCanResolveWhenExternalSourcesAreDisabled(): void
    {
        $mock = new MockHandler([
            new Response(302, ['Location' => 'https://93.184.216.35/plugin.jar']),
            new Response(200, ['Content-Length' => '123']),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        $result = $resolver->resolve(
            'https://93.184.216.34/download',
            ['93.184.216.34', '93.184.216.35'],
            probe: true,
            allowExternalSource: false,
        );

        self::assertSame('https://93.184.216.35/plugin.jar', $result->url);
        self::assertSame(123, $result->size);
        self::assertSame(0, $mock->count());
    }

    public function testExternalSourceCanBeRefusedBeforeFollowingRedirect(): void
    {
        $mock = new MockHandler([
            new Response(302, [
                'Location' => 'https://93.184.216.35/plugin.jar',
                'X-Spiget-File-Source' => 'external',
            ]),
            new Response(200, ['Content-Length' => '123']),
        ]);
        $resolver = new DownloadUrlResolver(new Client(['handler' => HandlerStack::create($mock)]));

        try {
            $resolver->resolve(
                'https://93.184.216.34/download',
                ['93.184.216.34'],
                probe: true,
                allowExternalSource: false,
            );
            self::fail('An external Spiget source was not refused.');
        } catch (ProviderException) {
            self::assertSame(1, $mock->count());
        }
    }
}
