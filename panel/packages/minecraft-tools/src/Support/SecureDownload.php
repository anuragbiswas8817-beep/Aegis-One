<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;

/** Bounded, hash-verifying HTTP download used by modpack review/install jobs. */
final class SecureDownload
{
    public function __construct(private readonly ?DownloadUrlResolver $resolver = null, private readonly int $timeout = 30) {}

    /**
     * @param list<string> $allowedHosts empty means any public HTTPS host
     * @param list<array{algorithm:string,value:string}> $hashes
     * @return array{bytes:string,size:int,name:?string,url:string}
     */
    public function bytes(string $url, array $allowedHosts = [], ?int $expectedSize = null, array $hashes = [], ?string $fileName = null, int $maxBytes = 64 * 1024 * 1024): array
    {
        if ($maxBytes < 1 || $maxBytes > 256 * 1024 * 1024) {
            throw new InvalidArgumentException('The download size limit is invalid.');
        }
        $resolver = $this->resolver ?? new DownloadUrlResolver(timeout: $this->timeout);
        $resolved = $resolver->resolve($url, $allowedHosts === [] ? null : $allowedHosts, $expectedSize, $fileName, probe: true, allowExternalSource: $allowedHosts === []);
        $current = $resolved->url;
        $client = new Client([
            'verify' => true,
            'http_errors' => false,
            'allow_redirects' => false,
            'timeout' => $this->timeout,
            'connect_timeout' => min(5, $this->timeout),
        ]);

        try {
            for ($redirect = 0; $redirect <= 4; $redirect++) {
                UrlPolicy::assertHttps($current, $allowedHosts === [] ? null : $allowedHosts, true);
                $response = $client->request('GET', $current, [
                    'headers' => ['Accept' => '*/*', 'User-Agent' => 'Aegis-One-MinecraftTools/0.1'],
                    'stream' => true,
                ]);
                $status = $response->getStatusCode();
                if ($status >= 300 && $status < 400) {
                    if ($redirect === 4) {
                        throw new ProviderException('The download redirected too many times.', 422);
                    }
                    $location = $response->getHeaderLine('Location');
                    if ($location === '') {
                        throw new ProviderException('The download redirect did not include a destination.', 422);
                    }
                    $response->getBody()->close();
                    $current = (string) UriResolver::resolve(new Uri($current), new Uri($location));
                    continue;
                }
                if ($status !== 200) {
                    $response->getBody()->close();
                    throw new ProviderException('The download endpoint did not return a file.', 422);
                }
                $length = trim($response->getHeaderLine('Content-Length'));
                if ($length === '' || ! ctype_digit($length) || (int) $length < 1 || (int) $length > $maxBytes) {
                    $response->getBody()->close();
                    throw new ProviderException('The download did not have a safe, verifiable Content-Length.', 422);
                }
                if ($expectedSize !== null && (int) $length !== $expectedSize) {
                    $response->getBody()->close();
                    throw new ProviderException('The downloaded file size changed; refusing to install it.', 422);
                }
                $bytes = stream_get_contents($response->getBody(), $maxBytes + 1);
                $response->getBody()->close();
                if (! is_string($bytes) || strlen($bytes) !== (int) $length || strlen($bytes) > $maxBytes) {
                    throw new ProviderException('The downloaded file was incomplete or too large.', 422);
                }
                foreach ($hashes as $hash) {
                    $algorithm = mb_strtolower((string) ($hash['algorithm'] ?? ''));
                    $expected = (string) ($hash['value'] ?? '');
                    if (! in_array($algorithm, ['md5', 'sha1', 'sha256', 'sha512'], true) || ! ctype_xdigit($expected)) {
                        throw new InvalidArgumentException('The provider supplied an unsupported hash.');
                    }
                    if (! hash_equals(mb_strtolower($expected), hash($algorithm, $bytes))) {
                        throw new ProviderException('The downloaded file hash does not match the provider manifest.', 422);
                    }
                }

                return ['bytes' => $bytes, 'size' => strlen($bytes), 'name' => $resolved->fileName, 'url' => $current];
            }
        } catch (GuzzleException $exception) {
            throw new ProviderException('The verified download could not be retrieved.', 502);
        }

        throw new ProviderException('The download could not be resolved.', 422);
    }
}
