<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use InvalidArgumentException;
use AegisOne\Models\Server;

/** Server-relative path normalization and conservative egg-denylist checks. */
final class ServerPath
{
    public static function normalize(string $path): string
    {
        if ($path === '' || $path === '/') {
            return '/';
        }
        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            throw new InvalidArgumentException('The server path contains unsupported characters.');
        }

        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                throw new InvalidArgumentException('Path traversal segments are refused.');
            }
            $parts[] = $part;
        }

        return '/'.implode('/', $parts);
    }

    public static function relative(string $path): string
    {
        return ltrim(self::normalize($path), '/');
    }

    public static function name(string $name): string
    {
        $name = trim($name);
        if ($name === '' || $name !== basename($name) || str_contains($name, '\\')
            || preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{0,254}$/D', $name) !== 1) {
            throw new InvalidArgumentException('The supplied file or folder name is unsafe.');
        }

        return $name;
    }

    public static function join(string $directory, string $name): string
    {
        return self::normalize(self::normalize($directory).'/'.self::name($name));
    }

    public static function assertAllowed(Server $server, string $path): string
    {
        $path = self::normalize($path);
        $patterns = $server->egg?->file_denylist;
        if (! is_array($patterns)) {
            return $path;
        }

        foreach ($patterns as $pattern) {
            if (! is_string($pattern) || trim($pattern) === '') {
                continue;
            }
            if (self::matches($path, trim($pattern))) {
                throw new InvalidArgumentException('This path is present in the egg file denylist.');
            }
        }

        return $path;
    }

    private static function matches(string $path, string $pattern): bool
    {
        $anchored = str_starts_with($pattern, '/');
        $pattern = trim($pattern, '/');
        if ($pattern === '') {
            return false;
        }
        $quoted = preg_quote($pattern, '#');
        $quoted = str_replace(['\\*\\*', '\\*', '\\?'], ['.*', '[^/]*', '[^/]'], $quoted);
        $regex = $anchored ? '#^/'.$quoted.'(?:/|$)#' : '#(?:^|/)'.$quoted.'(?:/|$)#';

        return preg_match($regex, $path) === 1;
    }
}
