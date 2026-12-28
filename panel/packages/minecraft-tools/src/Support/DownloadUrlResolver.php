<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Psr\Http\Message\ResponseInterface;

/**
 * Resolves provider redirects without forwarding credentials and without following them
 * automatically. Wings performs its own destination checks again when it pulls the URL.
 */
class DownloadUrlResolver
{
    private const int MAX_REDIRECTS = 4;

    private readonly ClientInterface $client;

    public function __construct(?ClientInterface $client = null, private readonly int $timeout = 15)
    {
        $this->client = $client ?? new Client([
            'verify' => true,
            'http_errors' => false,
            'allow_redirects' => false,
        ]);
    }

    /**
     * @param list<string> $allowedHosts initial provider hosts; when external sources are disabled,
     *                              redirect targets must also be in this allowlist
     */
    public function resolve(
        string $url,
        ?array $allowedHosts,
        ?int $size = null,
        ?string $fileName = null,
        bool $probe = false,
        bool $allowExternalSource = true,
    ): ResolvedDownload {
        UrlPolicy::assertHttps($url, $allowedHosts, $probe);
        if (! $probe) {
            return new ResolvedDownload($url, $size, $fileName);
        }

        $current = $url;
        $source = null;
        $allowed = array_map(
            fn (string $allowedHost): string => mb_strtolower(rtrim($allowedHost, '.')),
            $allowedHosts ?? [],
        );
        for ($redirect = 0; $redirect <= self::MAX_REDIRECTS; $redirect++) {
            if ($redirect > 0) {
                $host = mb_strtolower(rtrim((string) parse_url($current, PHP_URL_HOST), '.'));
                if (! $allowExternalSource && ! in_array($host, $allowed, true)) {
                    throw new ProviderException('The provider redirected to an external host; refusing the download.', 422);
                }
                UrlPolicy::assertHttps($current, $allowExternalSource ? null : $allowed, true);
            }
            $response = $this->request($current);
            $responseSource = $this->source($response);
            if ($responseSource === 'external' || ($source === null && $responseSource !== null)) {
                $source = $responseSource;
            }
            if (! $allowExternalSource && $source === 'external') {
                throw new ProviderException('The provider indicated an external download source; refusing the download.', 422);
            }

            $status = $response->getStatusCode();
            if ($status >= 300 && $status < 400) {
                if ($redirect === self::MAX_REDIRECTS) {
                    throw new ProviderException('The provider download redirected too many times.', 422);
                }
                $location = $response->getHeaderLine('Location');
                if ($location === '') {
                    throw new ProviderException('The provider returned a redirect without a destination.', 422);
                }
                $current = (string) UriResolver::resolve(new Uri($current), new Uri($location));
                continue;
            }
            if ($status !== 200) {
                throw new ProviderException('The provider download endpoint did not return a file.', 422);
            }

            $headerSize = $this->contentLength($response);
            if ($headerSize === null) {
                throw new ProviderException('The provider download did not return a verifiable Content-Length.', 422);
            }
            if ($size !== null && $headerSize !== $size) {
                throw new ProviderException('The provider file size changed while resolving the download.', 422);
            }
            $size ??= $headerSize;
            $fileName ??= $this->fileName($response, $current);

            return new ResolvedDownload($current, $size, $fileName, $source);
        }

        throw new ProviderException('The provider download could not be resolved.', 422);
    }

    private function request(string $url): ResponseInterface
    {
        $options = [
            'headers' => [
                'Accept' => '*/*',
                'User-Agent' => 'Aegis-One-MinecraftTools/0.1 (https://aegisone.io)',
            ],
            'timeout' => $this->timeout,
            'connect_timeout' => min(5, $this->timeout),
            'verify' => true,
            'http_errors' => false,
            'allow_redirects' => false,
        ];

        try {
            $response = $this->client->request('HEAD', $url, $options);
            $status = $response->getStatusCode();
            $fallbackToGet = in_array($status, [405, 501], true)
                || ($status === 200 && $response->getHeaderLine('Content-Length') === '');
            $source = $response->getHeaderLine('X-Spiget-File-Source');
            $response->getBody()->close();
            if (! $fallbackToGet) {
                return $response;
            }

            $options['stream'] = true;
            $response = $this->client->request('GET', $url, $options);
            if ($source !== '' && $response->getHeaderLine('X-Spiget-File-Source') === '') {
                $response = $response->withHeader('X-Spiget-File-Source', $source);
            }
            $response->getBody()->close();

            return $response;
        } catch (GuzzleException $exception) {
            throw new ProviderException('The provider download endpoint could not be reached safely.', 502);
        }
    }

    private function source(ResponseInterface $response): ?string
    {
        $source = mb_strtolower(trim($response->getHeaderLine('X-Spiget-File-Source')));

        return $source === '' ? null : $source;
    }

    private function contentLength(ResponseInterface $response): ?int
    {
        $value = trim($response->getHeaderLine('Content-Length'));
        if ($value === '' || ! ctype_digit($value) || (int) $value < 1) {
            return null;
        }

        return (int) $value;
    }

    private function fileName(ResponseInterface $response, string $url): ?string
    {
        $disposition = $response->getHeaderLine('Content-Disposition');
        if (preg_match('/filename\*?=(?:"([^"]+)"|([^;\s]+))/i', $disposition, $matches) === 1) {
            $name = $matches[1] !== '' ? $matches[1] : ($matches[2] ?? '');
            if ($name !== '') {
                return $name;
            }
        }
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }
        $name = rawurldecode(basename($path));

        return $name === '' ? null : $name;
    }
}
