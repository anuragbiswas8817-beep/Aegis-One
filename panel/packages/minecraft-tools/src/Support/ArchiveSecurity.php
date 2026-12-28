<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use InvalidArgumentException;
use RuntimeException;
use Throwable;
use ZipArchive;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Services\ServerFiles;

/**
 * Validates ZIP-based world/modpack archives before anything is extracted by Wings.
 * PHP's ZipArchive is used only on a short-lived panel temporary file; server files
 * are written individually after every entry has passed the same path checks.
 */
final class ArchiveSecurity
{
    private const int MAX_ENTRIES = 10000;
    private const int MAX_FILE_BYTES = 64 * 1024 * 1024;
    private const int MAX_TOTAL_BYTES = 512 * 1024 * 1024;

    /** @var array<int, string> */
    private static array $temporaryArchives = [];

    /** @return array{entries:list<array{name:string,directory:bool,size:int}>} */
    public static function inspectTar(string $bytes): array
    {
        return TarArchive::inspect($bytes);
    }

    /** @return array{entries:list<array{name:string,directory:bool,size:int}>,manifest:array<string,mixed>|null} */
    public static function inspect(string $bytes, bool $modpack = false): array
    {
        $archive = self::open($bytes);
        try {
            $count = $archive->numFiles;
            if ($count < 1 || $count > self::MAX_ENTRIES) {
                throw new InvalidArgumentException('The archive entry count is outside the supported range.');
            }
            $entries = [];
            $collisionEntries = [];
            $total = 0;
            $names = [];
            $manifest = null;
            for ($index = 0; $index < $count; $index++) {
                $stat = $archive->statIndex($index);
                if (! is_array($stat) || ! isset($stat['name'])) {
                    throw new InvalidArgumentException('The archive contains an unreadable entry.');
                }
                $name = self::entryName((string) $stat['name']);
                $directory = str_ends_with((string) $stat['name'], '/');
                $size = (int) ($stat['size'] ?? 0);
                if ($size < 0 || $size > self::MAX_FILE_BYTES || $total + $size > self::MAX_TOTAL_BYTES) {
                    throw new InvalidArgumentException('The archive exceeds the safe uncompressed size limit.');
                }
                self::assertNotSymlink($archive, $index);
                $key = mb_strtolower($name);
                if (isset($names[$key])) {
                    throw new InvalidArgumentException('The archive contains duplicate or case-colliding paths.');
                }
                $names[$key] = true;
                $total += $size;
                $entries[] = ['name' => $name, 'directory' => $directory, 'size' => $size];
                $collisionEntries[] = ['name' => $name, 'directory' => $directory];
                if ($name === 'manifest.json' && ! $directory) {
                    $manifest = self::manifest($archive->getFromIndex($index));
                }
            }
            self::assertNoPrefixCollisions($collisionEntries);
            if ($modpack && $manifest === null) {
                throw new InvalidArgumentException('A modpack archive must contain a valid manifest.json.');
            }
            self::validateManifest($manifest, $modpack);

            return ['entries' => $entries, 'manifest' => $manifest];
        } finally {
            self::closeArchive($archive);
        }
    }

    /**
     * Return a safe server archive with client-only modpack content removed.
     *
     * @return array{bytes:string,manifest:array<string,mixed>,removed:list<string>,dependencies:list<array<string,mixed>>}
     */
    public static function filterModpack(string $bytes): array
    {
        // Validate the complete source before creating a filtered archive. This
        // bounds entry counts and prevents malformed later entries from being
        // hidden behind an otherwise valid manifest.
        self::inspect($bytes, true);
        $source = self::open($bytes);
        $target = null;
        $targetPath = null;
        try {
            $manifest = null;
            for ($index = 0; $index < $source->numFiles; $index++) {
                $stat = $source->statIndex($index);
                if (is_array($stat) && ($stat['name'] ?? null) === 'manifest.json') {
                    $manifest = self::manifest($source->getFromIndex($index));
                    break;
                }
            }
            self::validateManifest($manifest, true);
            $manifest ??= ['files' => []];
            $dependencies = array_values(array_filter($manifest['files'] ?? [], 'is_array'));
            $excluded = self::clientOnlyPaths($dependencies);
            $removed = [];
            $targetPath = tempnam(sys_get_temp_dir(), 'mt-archive-');
            if ($targetPath === false) {
                throw new RuntimeException('A temporary archive could not be created.');
            }
            $target = new ZipArchive();
            if ($target->open($targetPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The filtered archive could not be created.');
            }
            $seen = [];
            $collisionEntries = [];
            $total = 0;
            for ($index = 0; $index < $source->numFiles; $index++) {
                $stat = $source->statIndex($index);
                if (! is_array($stat) || ! isset($stat['name'])) {
                    throw new InvalidArgumentException('The modpack contains an unreadable entry.');
                }
                $name = self::entryName((string) $stat['name']);
                $directory = str_ends_with((string) $stat['name'], '/');
                $size = (int) ($stat['size'] ?? 0);
                if ($size < 0 || $size > self::MAX_FILE_BYTES || $total + $size > self::MAX_TOTAL_BYTES) {
                    throw new InvalidArgumentException('The modpack exceeds the safe uncompressed size limit.');
                }
                self::assertNotSymlink($source, $index);
                $key = mb_strtolower($name);
                if (isset($seen[$key])) {
                    throw new InvalidArgumentException('The modpack contains duplicate or case-colliding paths.');
                }
                $seen[$key] = true;
                $collisionEntries[] = ['name' => $name, 'directory' => $directory];
                $total += $size;
                if ($name === 'manifest.json' || self::isClientOnly($name, $excluded)) {
                    if ($name !== 'manifest.json') {
                        $removed[] = $name;
                    }
                    continue;
                }
                if ($directory) {
                    $target->addEmptyDir($name);
                    continue;
                }
                $contents = $source->getFromIndex($index);
                if (! is_string($contents) || strlen($contents) !== $size) {
                    throw new InvalidArgumentException('A modpack entry could not be read completely.');
                }
                $target->addFromString($name, $contents);
            }
            self::assertNoPrefixCollisions($collisionEntries);
            $manifest['files'] = array_values(array_filter(
                $dependencies,
                fn (array $file): bool => ! self::clientOnlyDependency($file),
            ));
            $target->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            if (! $target->close()) {
                throw new RuntimeException('The filtered archive could not be finalized.');
            }
            $target = null;
            $filtered = file_get_contents($targetPath);
            if (! is_string($filtered) || strlen($filtered) > self::MAX_TOTAL_BYTES) {
                throw new RuntimeException('The filtered archive is too large to install safely.');
            }

            return ['bytes' => $filtered, 'manifest' => $manifest, 'removed' => $removed, 'dependencies' => $manifest['files']];
        } finally {
            if ($target instanceof ZipArchive) {
                $target->close();
            }
            self::closeArchive($source);
            if (is_string($targetPath) && $targetPath !== '') {
                @unlink($targetPath);
            }
        }
    }

    /** Extract a previously inspected archive without using Wings' archive decompressor. */
    public static function extract(string $bytes, ServerFiles $files, string $target, ?User $actor = null, bool $overwrite = false, bool $allowRoot = false, array $options = []): array
    {
        self::inspect($bytes);
        $archive = self::open($bytes);
        $written = [];
        try {
            $target = ServerPath::normalize($target);
            $extensionTarget = $target === '/minecraft-tools' || str_starts_with($target, '/minecraft-tools/');
            $allowExtensionTarget = (bool) ($options['allow_extension_target'] ?? false);
            if (($target === '/' && ! $allowRoot) || ($extensionTarget && ! $allowExtensionTarget)) {
                throw new InvalidArgumentException('Archive extraction cannot target the server root or extension directory.');
            }

            $operations = [];
            $seen = [];
            $stripPrefix = isset($options['strip_prefix']) && is_string($options['strip_prefix'])
                ? trim($options['strip_prefix'], '/') : null;
            if ($stripPrefix !== null && $stripPrefix !== '') {
                $stripPrefix = self::entryName($stripPrefix);
            } else {
                $stripPrefix = null;
            }
            $exclude = array_values(array_filter($options['exclude'] ?? [], 'is_string'));

            for ($index = 0; $index < $archive->numFiles; $index++) {
                $stat = $archive->statIndex($index);
                if (! is_array($stat) || ! isset($stat['name'])) {
                    throw new InvalidArgumentException('The archive contains an unreadable entry.');
                }
                $name = self::entryName((string) $stat['name']);
                if (in_array($name, $exclude, true)) {
                    continue;
                }
                if ($stripPrefix !== null) {
                    if ($name === $stripPrefix) {
                        continue;
                    }
                    if (! str_starts_with($name, $stripPrefix.'/')) {
                        if (($options['require_prefix'] ?? false) === true) {
                            throw new InvalidArgumentException('An archive entry is outside the required extraction prefix.');
                        }
                        // Modpack archives may contain non-override roots. They
                        // are deliberately ignored only in this explicit mode.
                        continue;
                    }
                    $name = substr($name, strlen($stripPrefix) + 1);
                }
                if ($name === '') {
                    continue;
                }
                $directory = str_ends_with((string) $stat['name'], '/');
                $path = ServerPath::normalize(($target === '/' ? '' : $target).'/'.$name);
                $insideTarget = $target === '/' || $path === $target || str_starts_with($path, rtrim($target, '/').'/');
                if (! $insideTarget || $path === '/') {
                    throw new InvalidArgumentException('The archive entry escapes its destination.');
                }
                $reservedExtensionPath = $path === '/minecraft-tools' || str_starts_with($path, '/minecraft-tools/');
                if ($reservedExtensionPath && ! $allowExtensionTarget) {
                    throw new InvalidArgumentException('The archive contains a reserved extension path.');
                }
                $key = mb_strtolower($path);
                if (isset($seen[$key])) {
                    throw new InvalidArgumentException('The archive contains duplicate destination paths.');
                }
                $seen[$key] = $directory;
                $existing = $files->find($path);
                if ($existing !== null && ($existing['symlink'] ?? false)) {
                    throw new InvalidArgumentException('An archive destination is a symbolic link.');
                }
                if ($existing !== null && (($existing['directory'] ?? false) !== $directory)) {
                    throw new InvalidArgumentException('An archive destination has a conflicting file type.');
                }
                if ($existing !== null && ! $directory && ! $overwrite) {
                    throw new InvalidArgumentException('An archive destination already exists; no overwrite was performed.');
                }
                $operations[] = ['index' => $index, 'path' => $path, 'directory' => $directory, 'size' => (int) ($stat['size'] ?? 0)];
            }
            self::assertNoPrefixCollisions(array_map(
                fn (array $operation): array => ['name' => ltrim($operation['path'], '/'), 'directory' => $operation['directory']],
                $operations,
            ));
            if ($operations === [] && ($options['allow_empty'] ?? false) !== true) {
                throw new InvalidArgumentException('No archive entries matched the requested extraction paths.');
            }
            if ($target !== '/') {
                $files->ensureDirectory($target, $actor);
            }
            foreach ($operations as $operation) {
                $path = $operation['path'];
                if ($operation['directory']) {
                    $files->ensureDirectory($path, $actor);
                    continue;
                }
                $contents = $archive->getFromIndex($operation['index']);
                if (! is_string($contents) || strlen($contents) > self::MAX_FILE_BYTES
                    || ($operation['size'] > 0 && strlen($contents) !== $operation['size'])) {
                    throw new InvalidArgumentException('An archive entry is too large or unreadable.');
                }
                $files->ensureDirectory(dirname($path), $actor);
                $files->write($path, $contents, $actor);
                $written[] = $path;
            }

            return $written;
        } finally {
            self::closeArchive($archive);
        }
    }

    /** @param list<array{name:string,directory:bool}> $entries */
    private static function assertNoPrefixCollisions(array $entries): void
    {
        $types = [];
        foreach ($entries as $entry) {
            $name = ltrim((string) ($entry['name'] ?? ''), '/');
            if ($name === '') {
                continue;
            }
            $types[mb_strtolower($name)] = (bool) ($entry['directory'] ?? false);
        }
        foreach (array_keys($types) as $name) {
            $parts = explode('/', $name);
            array_pop($parts);
            while ($parts !== []) {
                $parent = implode('/', $parts);
                if (array_key_exists($parent, $types) && ! $types[$parent]) {
                    throw new InvalidArgumentException('The archive contains a file/directory path collision.');
                }
                array_pop($parts);
            }
        }
    }

    /** @return array<string,mixed> */
    private static function manifest(mixed $bytes): array
    {
        if (! is_string($bytes)) {
            throw new InvalidArgumentException('The modpack manifest could not be read.');
        }
        try {
            $data = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new InvalidArgumentException('The modpack manifest is not valid JSON.');
        }
        if (! is_array($data) || ! isset($data['files']) || ! is_array($data['files'])) {
            throw new InvalidArgumentException('The modpack manifest must contain a files list.');
        }

        return $data;
    }

    /** @param array<string,mixed>|null $manifest */
    private static function validateManifest(?array $manifest, bool $required): void
    {
        if ($manifest === null) {
            if ($required) {
                throw new InvalidArgumentException('The modpack manifest is missing.');
            }
            return;
        }
        foreach ($manifest['files'] ?? [] as $file) {
            if (! is_array($file)) {
                throw new InvalidArgumentException('The modpack manifest contains an invalid file entry.');
            }
            if (isset($file['path'])) {
                self::entryName((string) $file['path']);
            }
            self::hashes($file);
            if (isset($file['downloads']) && ! is_array($file['downloads'])) {
                throw new InvalidArgumentException('The modpack manifest contains invalid downloads.');
            }
            foreach ($file['downloads'] ?? [] as $download) {
                if (! is_array($download) || ! is_string($download['url'] ?? null)) {
                    throw new InvalidArgumentException('The modpack manifest contains an invalid download entry.');
                }
                UrlPolicy::assertHttps($download['url'], null, true);
            }
        }
    }

    /** @return list<array{algorithm:string,value:string}> */
    public static function hashes(array $file): array
    {
        $result = [];
        $raw = $file['hashes'] ?? [];
        if (! is_array($raw)) {
            throw new InvalidArgumentException('The modpack manifest contains invalid hashes.');
        }
        foreach ($raw as $algorithm => $hash) {
            if (is_array($hash)) {
                $algorithm = $hash['algorithm'] ?? $hash['algo'] ?? $algorithm;
                $hash = $hash['value'] ?? null;
                $algorithm = [1 => 'sha1', 2 => 'md5'][(int) $algorithm] ?? $algorithm;
            }
            if (! is_string($algorithm) || ! is_string($hash)) {
                throw new InvalidArgumentException('The modpack manifest contains an invalid hash.');
            }
            $algorithm = mb_strtolower($algorithm);
            if (! in_array($algorithm, ['md5', 'sha1', 'sha256', 'sha512'], true) || $hash === '' || ! ctype_xdigit($hash)) {
                throw new InvalidArgumentException('The modpack manifest contains an unsupported hash.');
            }
            $result[] = ['algorithm' => $algorithm, 'value' => mb_strtolower($hash)];
        }

        return $result;
    }

    /** @param list<array<string,mixed>> $files @return list<string> */
    private static function clientOnlyPaths(array $files): array
    {
        $paths = [];
        foreach ($files as $file) {
            if (self::clientOnlyDependency($file) && is_string($file['path'] ?? null)) {
                $paths[] = self::entryName($file['path']);
                $paths[] = 'overrides/'.self::entryName($file['path']);
            }
        }

        return $paths;
    }

    private static function clientOnlyDependency(array $file): bool
    {
        if (($file['clientOnly'] ?? $file['client_only'] ?? false) === true) {
            return true;
        }
        $env = $file['env'] ?? $file['environment'] ?? null;
        if (is_string($env)) {
            $env = [$env];
        }
        if (is_array($env) && $env !== [] && ! in_array('server', array_map('strval', $env), true)) {
            return true;
        }

        return false;
    }

    private static function isClientOnly(string $name, array $excluded): bool
    {
        $name = ltrim($name, '/');
        if (str_starts_with($name, 'client/') || str_starts_with($name, 'client-only/')
            || str_starts_with($name, 'overrides/client/') || str_starts_with($name, 'overrides/client-only/')) {
            return true;
        }
        foreach ($excluded as $path) {
            if ($name === $path || str_starts_with($name, rtrim($path, '/').'/')) {
                return true;
            }
        }

        return false;
    }

    private static function entryName(string $name): string
    {
        if ($name === '' || str_contains($name, "\0") || str_contains($name, '\\') || str_starts_with($name, '/')
            || preg_match('/^[A-Za-z]:/D', $name) === 1) {
            throw new InvalidArgumentException('The archive contains an unsafe entry name.');
        }
        $parts = [];
        foreach (explode('/', $name) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                throw new InvalidArgumentException('Archive path traversal is refused.');
            }
            $parts[] = $part;
        }
        if ($parts === []) {
            throw new InvalidArgumentException('The archive contains an empty entry name.');
        }

        return implode('/', $parts);
    }

    private static function assertNotSymlink(ZipArchive $archive, int $index): void
    {
        $opsys = 0;
        $attributes = 0;
        if ($archive->getExternalAttributesIndex($index, $opsys, $attributes)
            && (($attributes >> 16) & 0170000) === 0120000) {
            throw new InvalidArgumentException('Symbolic links are not allowed in server archives.');
        }
    }

    private static function closeArchive(ZipArchive $archive): void
    {
        $id = spl_object_id($archive);
        $path = self::$temporaryArchives[$id] ?? null;
        unset(self::$temporaryArchives[$id]);
        $archive->close();
        if (is_string($path) && $path !== '') {
            @unlink($path);
        }
    }

    private static function open(string $bytes): ZipArchive
    {
        if ($bytes === '' || strlen($bytes) > 256 * 1024 * 1024) {
            throw new InvalidArgumentException('The archive is empty or exceeds the 256 MB download limit.');
        }
        $path = tempnam(sys_get_temp_dir(), 'mt-inspect-');
        if ($path === false || file_put_contents($path, $bytes) !== strlen($bytes)) {
            throw new RuntimeException('A temporary archive could not be created.');
        }
        $archive = new ZipArchive();
        $result = $archive->open($path);
        if ($result !== true) {
            @unlink($path);
            throw new InvalidArgumentException('The uploaded file is not a valid ZIP archive.');
        }
        self::$temporaryArchives[spl_object_id($archive)] = $path;
        // Also clean up if a caller abandons an archive without closing it.
        register_shutdown_function(static fn () => @unlink($path));

        return $archive;
    }
}
