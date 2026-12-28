<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use InvalidArgumentException;

/**
 * Bounded, read-only TAR/TAR.GZ inspector used before Wings extracts an archive.
 * Only regular files and directories are accepted; links and special entries are
 * rejected rather than being relied upon Wings to sanitize later.
 */
final class TarArchive
{
    private const int MAX_INPUT_BYTES = 256 * 1024 * 1024;
    private const int MAX_OUTPUT_BYTES = 512 * 1024 * 1024;
    private const int MAX_FILE_BYTES = 64 * 1024 * 1024;
    private const int MAX_ENTRIES = 10000;
    private const int BLOCK = 512;

    /** @return array{entries:list<array{name:string,directory:bool,size:int}>} */
    public static function inspect(string $bytes): array
    {
        $inputLength = strlen($bytes);
        if ($inputLength === 0 || $inputLength > self::MAX_INPUT_BYTES) {
            throw new InvalidArgumentException('The TAR archive is empty or exceeds the 256 MB download limit.');
        }
        if (str_starts_with($bytes, "\x1f\x8b")) {
            $decoded = @gzdecode($bytes, self::MAX_OUTPUT_BYTES + 1);
            if (! is_string($decoded)) {
                throw new InvalidArgumentException('The TAR.GZ archive could not be decompressed safely.');
            }
            $bytes = $decoded;
        }
        $length = strlen($bytes);
        if ($length < 2 * self::BLOCK || $length % self::BLOCK !== 0 || $length > self::MAX_OUTPUT_BYTES) {
            throw new InvalidArgumentException('The TAR archive is truncated or exceeds the safe uncompressed size limit.');
        }

        $entries = [];
        $collisions = [];
        $names = [];
        $total = 0;
        $headerCount = 0;
        $offset = 0;
        $ended = false;
        $pendingName = null;
        $pendingPax = [];
        $globalPax = [];
        $zeroBlock = str_repeat("\0", self::BLOCK);

        while ($offset < $length) {
            if ($length - $offset < self::BLOCK) {
                throw new InvalidArgumentException('The TAR archive ends with a partial header.');
            }
            $header = substr($bytes, $offset, self::BLOCK);
            if ($header === $zeroBlock) {
                $ended = true;
                $offset += self::BLOCK;
                break;
            }
            self::assertChecksum($header);
            $headerCount++;
            if ($headerCount > self::MAX_ENTRIES) {
                throw new InvalidArgumentException('The TAR archive contains too many entries or metadata records.');
            }

            $type = $header[156];
            $headerSize = self::octal(substr($header, 124, 12), 'entry size');
            if ($headerSize > self::MAX_OUTPUT_BYTES) {
                throw new InvalidArgumentException('A TAR entry is too large.');
            }
            $dataOffset = $offset + self::BLOCK;
            $headerEnd = $dataOffset + self::padded($headerSize);
            if ($headerEnd > $length) {
                throw new InvalidArgumentException('The TAR archive ends inside an entry.');
            }

            // PAX and GNU metadata describe the following entry; they are not
            // server files themselves. Parse them without writing anything.
            if ($type === 'x' || $type === 'g') {
                $records = self::paxRecords(substr($bytes, $dataOffset, $headerSize));
                if ($type === 'x') {
                    $pendingPax = array_replace($pendingPax, $records);
                } else {
                    $globalPax = array_replace($globalPax, $records);
                }
                $offset = $headerEnd;
                continue;
            }
            if ($type === 'L') {
                $pendingName = self::longName(substr($bytes, $dataOffset, $headerSize));
                $offset = $headerEnd;
                continue;
            }
            if ($type === 'K') {
                throw new InvalidArgumentException('TAR link entries are not allowed.');
            }
            if (! in_array($type, ["\0", '0', '5'], true)) {
                throw new InvalidArgumentException('TAR links and special entries are not allowed.');
            }

            $pax = array_replace($globalPax, $pendingPax);
            if (array_key_exists('linkpath', $pax)) {
                throw new InvalidArgumentException('TAR link entries are not allowed.');
            }
            $name = $pendingName ?? self::headerName($header);
            if (array_key_exists('path', $pax)) {
                $name = $pax['path'];
            }
            $size = array_key_exists('size', $pax) ? self::decimal($pax['size'], 'entry size') : $headerSize;
            if ($size > self::MAX_OUTPUT_BYTES) {
                throw new InvalidArgumentException('A TAR entry is too large.');
            }
            $directory = $type === '5';
            if (($directory && $size !== 0) || (! $directory && $size > self::MAX_FILE_BYTES)) {
                throw new InvalidArgumentException('A TAR entry has an invalid size.');
            }
            $entryEnd = $dataOffset + self::padded($size);
            if ($entryEnd > $length) {
                throw new InvalidArgumentException('The TAR archive ends inside an entry.');
            }
            $name = self::entryName($name);
            $key = mb_strtolower($name);
            if (isset($names[$key])) {
                throw new InvalidArgumentException('The TAR archive contains duplicate or case-colliding paths.');
            }
            $names[$key] = true;
            if (! $directory) {
                $total += $size;
                if ($total > self::MAX_OUTPUT_BYTES) {
                    throw new InvalidArgumentException('The TAR archive exceeds the safe uncompressed size limit.');
                }
            }
            $entries[] = ['name' => $name, 'directory' => $directory, 'size' => $size];
            $collisions[] = ['name' => $name, 'directory' => $directory];
            $pendingName = null;
            $pendingPax = [];
            $offset = $entryEnd;
        }

        if (! $ended || trim(substr($bytes, $offset), "\0") !== '') {
            throw new InvalidArgumentException('The TAR archive has an invalid end marker or trailing data.');
        }
        self::assertNoPrefixCollisions($collisions);

        return ['entries' => $entries];
    }

    private static function assertChecksum(string $header): void
    {
        $expected = self::octal(substr($header, 148, 8), 'checksum');
        $actual = 0;
        for ($index = 0; $index < self::BLOCK; $index++) {
            $actual += $index >= 148 && $index < 156 ? 32 : ord($header[$index]);
        }
        // Some historical writers used signed bytes for the checksum. Accept
        // that representation only when it unambiguously matches the header.
        $signed = 0;
        for ($index = 0; $index < self::BLOCK; $index++) {
            $value = $index >= 148 && $index < 156 ? 32 : ord($header[$index]);
            $signed += $value >= 128 ? $value - 256 : $value;
        }
        if ($expected !== $actual && $expected !== $signed) {
            throw new InvalidArgumentException('The TAR archive contains an invalid header checksum.');
        }
    }

    private static function headerName(string $header): string
    {
        $name = self::field(substr($header, 0, 100));
        $prefix = self::field(substr($header, 345, 155));
        if ($prefix !== '') {
            if ($name === '') {
                throw new InvalidArgumentException('The TAR archive contains an empty entry name.');
            }
            $name = $prefix.'/'.$name;
        }

        return $name;
    }

    private static function field(string $value): string
    {
        $nul = strpos($value, "\0");
        if ($nul !== false) {
            $value = substr($value, 0, $nul);
        }

        return $value;
    }

    private static function longName(string $value): string
    {
        $value = rtrim($value, "\0\n");
        if ($value === '' || strlen($value) > 4096) {
            throw new InvalidArgumentException('The TAR archive contains an invalid long entry name.');
        }

        return $value;
    }

    private static function entryName(string $name): string
    {
        if ($name === '' || str_contains($name, "\0") || str_contains($name, '\\')
            || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/D', $name) === 1) {
            throw new InvalidArgumentException('The TAR archive contains an unsafe entry name.');
        }
        $parts = [];
        foreach (explode('/', $name) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                throw new InvalidArgumentException('TAR path traversal is refused.');
            }
            $parts[] = $part;
        }
        if ($parts === []) {
            throw new InvalidArgumentException('The TAR archive contains an empty entry name.');
        }

        return implode('/', $parts);
    }

    private static function octal(string $field, string $label): int
    {
        $value = trim($field, " \0");
        if ($value === '') {
            return 0;
        }
        if (preg_match('/^[0-7]+$/D', $value) !== 1) {
            throw new InvalidArgumentException('The TAR archive contains an invalid '.$label.'.');
        }
        $number = 0;
        foreach (str_split($value) as $digit) {
            $digit = (int) $digit;
            if ($number > intdiv(PHP_INT_MAX - $digit, 8)) {
                throw new InvalidArgumentException('The TAR archive contains an oversized '.$label.'.');
            }
            $number = $number * 8 + $digit;
        }

        return $number;
    }

    private static function decimal(mixed $value, string $label): int
    {
        if (! is_string($value) || preg_match('/^[0-9]+$/D', $value) !== 1) {
            throw new InvalidArgumentException('The TAR archive contains an invalid '.$label.'.');
        }
        $number = 0;
        foreach (str_split($value) as $digit) {
            $digit = (int) $digit;
            if ($number > intdiv(PHP_INT_MAX - $digit, 10)) {
                throw new InvalidArgumentException('The TAR archive contains an oversized '.$label.'.');
            }
            $number = $number * 10 + $digit;
        }

        return $number;
    }

    private static function padded(int $size): int
    {
        return intdiv($size + self::BLOCK - 1, self::BLOCK) * self::BLOCK;
    }

    /** @return array<string,string> */
    private static function paxRecords(string $data): array
    {
        $records = [];
        $offset = 0;
        $length = strlen($data);
        while ($offset < $length) {
            $space = strpos($data, ' ', $offset);
            if ($space === false) {
                throw new InvalidArgumentException('The TAR PAX metadata is malformed.');
            }
            $prefix = substr($data, $offset, $space - $offset);
            if ($prefix === '' || ! ctype_digit($prefix)) {
                throw new InvalidArgumentException('The TAR PAX metadata is malformed.');
            }
            $recordLength = self::decimal($prefix, 'PAX record length');
            if ($recordLength < 1 || $offset + $recordLength > $length) {
                throw new InvalidArgumentException('The TAR PAX metadata is truncated.');
            }
            $record = substr($data, $offset, $recordLength);
            if (! str_ends_with($record, "\n")) {
                throw new InvalidArgumentException('The TAR PAX metadata is malformed.');
            }
            $content = substr($record, strlen($prefix) + 1, -1);
            $equals = strpos($content, '=');
            if ($equals === false || $equals === 0) {
                throw new InvalidArgumentException('The TAR PAX metadata is malformed.');
            }
            $key = substr($content, 0, $equals);
            $records[$key] = substr($content, $equals + 1);
            $offset += $recordLength;
        }

        return $records;
    }

    /** @param list<array{name:string,directory:bool}> $entries */
    private static function assertNoPrefixCollisions(array $entries): void
    {
        $types = [];
        foreach ($entries as $entry) {
            $types[mb_strtolower($entry['name'])] = $entry['directory'];
        }
        foreach (array_keys($types) as $name) {
            $parts = explode('/', $name);
            array_pop($parts);
            while ($parts !== []) {
                $parent = implode('/', $parts);
                if (array_key_exists($parent, $types) && ! $types[$parent]) {
                    throw new InvalidArgumentException('The TAR archive contains a file/directory path collision.');
                }
                array_pop($parts);
            }
        }
    }
}
