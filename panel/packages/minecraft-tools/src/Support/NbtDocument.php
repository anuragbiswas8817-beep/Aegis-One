<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use InvalidArgumentException;
use RuntimeException;

/**
 * Binary NBT reader/writer which retains unknown tags and original scalar bytes.
 * Nodes have the shape ['type' => int, 'value' => mixed] and may carry 'raw'.
 */
final class NbtDocument
{
    public const int END = 0;
    public const int BYTE = 1;
    public const int SHORT = 2;
    public const int INT = 3;
    public const int LONG = 4;
    public const int FLOAT = 5;
    public const int DOUBLE = 6;
    public const int BYTE_ARRAY = 7;
    public const int STRING = 8;
    public const int LIST = 9;
    public const int COMPOUND = 10;
    public const int INT_ARRAY = 11;
    public const int LONG_ARRAY = 12;

    private array $root;
    private string $rootName = '';
    private string $compression = 'gzip';
    private string $input = '';
    private int $offset = 0;
    private int $depth = 0;
    private int $nodes = 0;
    private int $writeDepth = 0;
    private int $writeNodes = 0;

    private function __construct() {}

    public static function parse(string $bytes): self
    {
        if ($bytes === '' || strlen($bytes) > 64 * 1024 * 1024) {
            throw new InvalidArgumentException('The NBT input is empty or exceeds the 64 MB limit.');
        }
        $document = new self();
        $document->compression = 'none';
        if (str_starts_with($bytes, "\x1f\x8b")) {
            $decoded = gzdecode($bytes, 64 * 1024 * 1024 + 1);
            if (! is_string($decoded)) {
                throw new InvalidArgumentException('The gzip NBT data is invalid.');
            }
            $document->compression = 'gzip';
            $bytes = $decoded;
        } elseif (strlen($bytes) > 2 && (ord($bytes[0]) & 0x0f) === 8
            && ((ord($bytes[0]) << 8) + ord($bytes[1])) % 31 === 0) {
            $decoded = @gzuncompress($bytes, 64 * 1024 * 1024 + 1);
            if (is_string($decoded)) {
                $document->compression = 'zlib';
                $bytes = $decoded;
            }
        }
        if (strlen($bytes) > 64 * 1024 * 1024) {
            throw new InvalidArgumentException('The decompressed NBT data exceeds the 64 MB limit.');
        }
        $document->input = $bytes;
        $document->offset = 0;
        $type = $document->u8();
        if ($type !== self::COMPOUND) {
            throw new InvalidArgumentException('Player NBT must have a compound root.');
        }
        $document->rootName = $document->string();
        $document->root = $document->readNode($type);
        if ($document->offset !== strlen($bytes)) {
            throw new InvalidArgumentException('The NBT input contains trailing bytes.');
        }

        return $document;
    }

    /** Create a document from an already validated node tree (useful for importers and tests). */
    public static function fromRoot(array $root, string $compression = 'gzip'): self
    {
        $document = new self();
        $document->setRoot($root);
        if (! in_array($compression, ['gzip', 'zlib', 'none'], true)) {
            throw new InvalidArgumentException('Unknown NBT compression format.');
        }
        $document->compression = $compression;

        return $document;
    }

    /** @return array{type:int,value:mixed,raw?:string} */
    public function root(): array
    {
        return $this->root;
    }

    /** @param array{type:int,value:mixed,raw?:string} $root */
    public function setRoot(array $root): void
    {
        if (($root['type'] ?? null) !== self::COMPOUND) {
            throw new InvalidArgumentException('The NBT root must be a compound.');
        }
        $this->root = $root;
    }

    /** @return array{type:int,value:mixed,raw?:string}|null */
    public function get(array $path): ?array
    {
        $node = $this->root;
        foreach ($path as $segment) {
            if (($node['type'] ?? null) === self::COMPOUND && is_string($segment) && array_key_exists($segment, $node['value'])) {
                $node = $node['value'][$segment];
            } elseif (($node['type'] ?? null) === self::LIST && is_numeric($segment) && array_key_exists((int) $segment, $node['value']['items'])) {
                $node = $node['value']['items'][(int) $segment];
            } else {
                return null;
            }
        }

        return $node;
    }

    public function set(array $path, int $type, mixed $value): void
    {
        if ($path === []) {
            $this->root = self::node($type, $value);
            if (($this->root['type'] ?? null) !== self::COMPOUND) {
                throw new InvalidArgumentException('The NBT root must remain a compound.');
            }

            return;
        }
        $last = array_pop($path);
        $node =& $this->root;
        foreach ($path as $segment) {
            if (($node['type'] ?? null) === self::COMPOUND && is_string($segment)) {
                if (! isset($node['value'][$segment]) || ! is_array($node['value'][$segment])) {
                    $node['value'][$segment] = self::node(self::COMPOUND, []);
                }
                $node =& $node['value'][$segment];
                continue;
            }
            if (($node['type'] ?? null) === self::LIST && is_numeric($segment)) {
                $index = (int) $segment;
                if ($index < 0 || $index > 10000) {
                    throw new InvalidArgumentException('NBT list index is outside the supported range.');
                }
                while (count($node['value']['items']) <= $index) {
                    $node['value']['items'][] = self::node(self::COMPOUND, []);
                }
                $node =& $node['value']['items'][$index];
                continue;
            }
            throw new InvalidArgumentException('The NBT path does not match the document structure.');
        }
        $replacement = self::node($type, $value);
        if (($node['type'] ?? null) === self::COMPOUND && is_string($last)) {
            $node['value'][$last] = $replacement;
        } elseif (($node['type'] ?? null) === self::LIST && is_numeric($last)) {
            $index = (int) $last;
            if ($index < 0 || $index > 10000) {
                throw new InvalidArgumentException('NBT list index is outside the supported range.');
            }
            while (count($node['value']['items']) <= $index) {
                $node['value']['items'][] = self::node(self::END, null);
            }
            $node['value']['items'][$index] = $replacement;
            $node['value']['item_type'] = $replacement['type'];
        } else {
            throw new InvalidArgumentException('The final NBT path segment is invalid.');
        }
    }

    /** @return array{type:int,value:mixed,raw?:string}|null */
    public static function getNode(array $node, array $path): ?array
    {
        foreach ($path as $segment) {
            if (($node['type'] ?? null) === self::COMPOUND && is_string($segment) && array_key_exists($segment, $node['value'])) {
                $node = $node['value'][$segment];
            } elseif (($node['type'] ?? null) === self::LIST && is_numeric($segment) && array_key_exists((int) $segment, $node['value']['items'])) {
                $node = $node['value']['items'][(int) $segment];
            } else {
                return null;
            }
        }

        return $node;
    }

    /** Mutate a node tree while retaining all unrelated nodes. */
    public static function put(array &$node, array $path, int $type, mixed $value): void
    {
        if ($path === []) {
            $node = self::node($type, $value);

            return;
        }
        $last = array_pop($path);
        foreach ($path as $segment) {
            if (($node['type'] ?? null) === self::COMPOUND && is_string($segment)) {
                if (! isset($node['value'][$segment]) || ! is_array($node['value'][$segment])) {
                    $node['value'][$segment] = self::node(self::COMPOUND, []);
                }
                $node =& $node['value'][$segment];
                continue;
            }
            if (($node['type'] ?? null) === self::LIST && is_numeric($segment)) {
                $index = (int) $segment;
                while (count($node['value']['items']) <= $index) {
                    $node['value']['items'][] = self::node(self::COMPOUND, []);
                }
                $node =& $node['value']['items'][$index];
                continue;
            }
            throw new InvalidArgumentException('The NBT path does not match the item structure.');
        }
        $replacement = self::node($type, $value);
        if (($node['type'] ?? null) === self::COMPOUND && is_string($last)) {
            $node['value'][$last] = $replacement;
        } elseif (($node['type'] ?? null) === self::LIST && is_numeric($last)) {
            $index = (int) $last;
            while (count($node['value']['items']) <= $index) {
                $node['value']['items'][] = self::node(self::END, null);
            }
            $node['value']['items'][$index] = $replacement;
            $node['value']['item_type'] = $replacement['type'];
        } else {
            throw new InvalidArgumentException('The final item path segment is invalid.');
        }
    }

    public static function removeNode(array &$node, array $path): void
    {
        if ($path === []) {
            throw new InvalidArgumentException('The root node cannot be removed.');
        }
        $last = array_pop($path);
        foreach ($path as $segment) {
            if (($node['type'] ?? null) === self::COMPOUND && is_string($segment) && isset($node['value'][$segment])) {
                $node =& $node['value'][$segment];
            } elseif (($node['type'] ?? null) === self::LIST && is_numeric($segment) && isset($node['value']['items'][(int) $segment])) {
                $node =& $node['value']['items'][(int) $segment];
            } else {
                return;
            }
        }
        if (($node['type'] ?? null) === self::COMPOUND && is_string($last)) {
            unset($node['value'][$last]);
        } elseif (($node['type'] ?? null) === self::LIST && is_numeric($last)) {
            unset($node['value']['items'][(int) $last]);
            $node['value']['items'] = array_values($node['value']['items']);
        }
    }

    public function remove(array $path): void
    {
        if ($path === []) {
            throw new InvalidArgumentException('The NBT root cannot be removed.');
        }
        $last = array_pop($path);
        $node =& $this->root;
        foreach ($path as $segment) {
            if (($node['type'] ?? null) === self::COMPOUND && is_string($segment) && isset($node['value'][$segment])) {
                $node =& $node['value'][$segment];
            } elseif (($node['type'] ?? null) === self::LIST && is_numeric($segment) && isset($node['value']['items'][(int) $segment])) {
                $node =& $node['value']['items'][(int) $segment];
            } else {
                return;
            }
        }
        if (($node['type'] ?? null) === self::COMPOUND && is_string($last)) {
            unset($node['value'][$last]);
        } elseif (($node['type'] ?? null) === self::LIST && is_numeric($last)) {
            unset($node['value']['items'][(int) $last]);
            $node['value']['items'] = array_values($node['value']['items']);
        }
    }

    /** @return array{type:int,value:mixed,raw?:string} */
    public static function node(int $type, mixed $value): array
    {
        self::assertType($type);
        if ($type === self::COMPOUND && ! is_array($value)) {
            throw new InvalidArgumentException('A compound NBT value must be an array.');
        }
        if ($type === self::LIST && (! is_array($value) || ! isset($value['items']) || ! is_array($value['items']))) {
            throw new InvalidArgumentException('A list NBT value needs an items array.');
        }

        return ['type' => $type, 'value' => $value];
    }

    /** @param array{type:int,value:mixed,raw?:string} $node */
    public static function scalar(array $node): mixed
    {
        $value = $node['value'] ?? null;
        if (($node['type'] ?? null) === self::BYTE_ARRAY || ($node['type'] ?? null) === self::LONG_ARRAY && isset($node['raw'])) {
            return base64_encode((string) ($node['raw'] ?? $value));
        }
        if (($node['type'] ?? null) === self::LONG && isset($node['raw']) && ! is_int($value)) {
            return base64_encode((string) $node['raw']);
        }

        return $value;
    }

    /** @param array{type:int,value:mixed,raw?:string} $node */
    public static function export(array $node): mixed
    {
        $type = $node['type'] ?? self::END;
        if ($type === self::COMPOUND) {
            $result = [];
            foreach ($node['value'] as $name => $child) {
                $result[$name] = self::export($child);
            }

            return $result;
        }
        if ($type === self::LIST) {
            return [
                'item_type' => $node['value']['item_type'] ?? self::END,
                'items' => array_map(self::export(...), $node['value']['items'] ?? []),
            ];
        }
        if ($type === self::BYTE_ARRAY) {
            return base64_encode((string) $node['value']);
        }
        if ($type === self::LONG_ARRAY) {
            return isset($node['raw']) ? base64_encode((string) $node['raw']) : ($node['value'] ?? []);
        }
        if ($type === self::LONG && isset($node['raw']) && ! is_int($node['value'] ?? null)) {
            return base64_encode((string) $node['raw']);
        }

        return $node['value'] ?? null;
    }

    public function encode(): string
    {
        $this->writeDepth = 0;
        $this->writeNodes = 0;
        $binary = chr(self::COMPOUND).self::encodeString($this->rootName).$this->writeNode($this->root);
        if (strlen($binary) > 64 * 1024 * 1024) {
            throw new InvalidArgumentException('The encoded NBT data exceeds the 64 MB limit.');
        }
        $encoded = match ($this->compression) {
            'gzip' => gzencode($binary, 9),
            'zlib' => gzcompress($binary, 9),
            default => $binary,
        };
        if (! is_string($encoded) || strlen($encoded) > 64 * 1024 * 1024) {
            throw new InvalidArgumentException('The encoded NBT data could not be produced within the safe size limit.');
        }

        return $encoded;
    }

    private static function assertType(int $type): void
    {
        if ($type < self::END || $type > self::LONG_ARRAY) {
            throw new InvalidArgumentException('Unknown NBT tag type.');
        }
    }

    private function u8(): int
    {
        $this->need(1);

        return ord($this->input[$this->offset++]);
    }

    private function bytes(int $length): string
    {
        if ($length < 0 || $length > 64 * 1024 * 1024) {
            throw new InvalidArgumentException('Invalid NBT byte length.');
        }
        $this->need($length);
        $value = substr($this->input, $this->offset, $length);
        $this->offset += $length;

        return $value;
    }

    private function need(int $length): void
    {
        if ($this->offset + $length > strlen($this->input)) {
            throw new InvalidArgumentException('The NBT input ended unexpectedly.');
        }
    }

    private function reserveNodes(int $count): void
    {
        if ($count < 0 || $this->nodes + $count > 100000) {
            throw new InvalidArgumentException('The NBT structure exceeds the safe entry limit.');
        }
        $this->nodes += $count;
    }

    private function i32(): int
    {
        $value = unpack('Nvalue', $this->bytes(4))['value'];

        return $value >= 0x80000000 ? $value - 0x100000000 : $value;
    }

    private function string(): string
    {
        $length = unpack('nvalue', $this->bytes(2))['value'];

        return $this->bytes($length);
    }

    /** @return array{type:int,value:mixed,raw?:string} */
    private function readNode(int $type): array
    {
        $this->nodes++;
        $this->depth++;
        if ($this->nodes > 100000 || $this->depth > 128) {
            throw new InvalidArgumentException('The NBT structure exceeds the safe nesting or entry limit.');
        }
        try {
            return match ($type) {
                self::BYTE => ['type' => $type, 'value' => ($value = unpack('cvalue', $this->bytes(1))['value'])],
                self::SHORT => ['type' => $type, 'value' => ($value = unpack('nvalue', $this->bytes(2))['value']) >= 0x8000 ? $value - 0x10000 : $value],
                self::INT => ['type' => $type, 'value' => $this->i32()],
                self::LONG => $this->longNode(),
                self::FLOAT => ['type' => $type, 'value' => unpack('Gvalue', $this->bytes(4))['value']],
                self::DOUBLE => ['type' => $type, 'value' => unpack('Evalue', $this->bytes(8))['value']],
                self::BYTE_ARRAY => ['type' => $type, 'value' => $this->bytes($this->i32())],
                self::STRING => ['type' => $type, 'value' => $this->string()],
                self::LIST => $this->listNode(),
                self::COMPOUND => $this->compoundNode(),
                self::INT_ARRAY => $this->intArrayNode(),
                self::LONG_ARRAY => $this->longArrayNode(),
                default => throw new InvalidArgumentException('Unknown NBT tag type '.$type.'.'),
            };
        } finally {
            $this->depth--;
        }
    }

    /** @return array{type:int,value:int|float,raw:string} */
    private function longNode(): array
    {
        $raw = $this->bytes(8);
        $parts = unpack('Nhigh/Nlow', $raw);
        $high = $parts['high'];
        $low = $parts['low'];
        $signedHigh = $high >= 0x80000000 ? $high - 0x100000000 : $high;
        $value = ($signedHigh * 4294967296) + $low;
        if (! is_int($value) || abs($value) > 9007199254740991) {
            $value = $raw;
        }

        return ['type' => self::LONG, 'value' => $value, 'raw' => $raw];
    }

    /** @return array{type:int,value:array{item_type:int,items:list<array>}} */
    private function listNode(): array
    {
        $itemType = $this->u8();
        $length = $this->i32();
        if ($length < 0 || $length > 100000 || $itemType > self::LONG_ARRAY
            || ($length > 0 && $itemType === self::END)) {
            throw new InvalidArgumentException('Invalid NBT list header.');
        }
        $items = [];
        for ($i = 0; $i < $length; $i++) {
            $items[] = $this->readNode($itemType);
        }

        return ['type' => self::LIST, 'value' => ['item_type' => $itemType, 'items' => $items]];
    }

    /** @return array{type:int,value:array<string,array>} */
    private function compoundNode(): array
    {
        $value = [];
        while (true) {
            $type = $this->u8();
            if ($type === self::END) {
                break;
            }
            $name = $this->string();
            if (array_key_exists($name, $value)) {
                throw new InvalidArgumentException('The NBT compound contains a duplicate tag name.');
            }
            $value[$name] = $this->readNode($type);
        }

        return ['type' => self::COMPOUND, 'value' => $value];
    }

    /** @return array{type:int,value:list<int>} */
    private function intArrayNode(): array
    {
        $length = $this->i32();
        if ($length < 0 || $length > 100000) {
            throw new InvalidArgumentException('Invalid NBT int array length.');
        }
        $this->reserveNodes($length);
        $values = [];
        for ($i = 0; $i < $length; $i++) {
            $values[] = $this->i32();
        }

        return ['type' => self::INT_ARRAY, 'value' => $values];
    }

    /** @return array{type:int,value:list<int|string>,raw:string} */
    private function longArrayNode(): array
    {
        $length = $this->i32();
        if ($length < 0 || $length > 100000) {
            throw new InvalidArgumentException('Invalid NBT long array length.');
        }
        $this->reserveNodes($length);
        $raw = $this->bytes($length * 8);
        $values = [];
        for ($i = 0; $i < $length; $i++) {
            $values[] = $this->longFromBytes(substr($raw, $i * 8, 8));
        }

        return ['type' => self::LONG_ARRAY, 'value' => $values, 'raw' => $raw];
    }

    private function longFromBytes(string $raw): int|string
    {
        $parts = unpack('Nhigh/Nlow', $raw);
        $high = $parts['high'];
        $low = $parts['low'];
        $signedHigh = $high >= 0x80000000 ? $high - 0x100000000 : $high;
        $value = ($signedHigh * 4294967296) + $low;

        return is_int($value) && abs($value) <= 9007199254740991 ? $value : $raw;
    }

    /** @param array{type:int,value:mixed,raw?:string} $node */
    private function writeNode(array $node): string
    {
        $this->writeNodes++;
        $this->writeDepth++;
        if ($this->writeNodes > 100000 || $this->writeDepth > 128) {
            throw new InvalidArgumentException('The NBT structure exceeds the safe encoding limit.');
        }
        try {
            return $this->writeNodeUnchecked($node);
        } finally {
            $this->writeDepth--;
        }
    }

    /** @param array{type:int,value:mixed,raw?:string} $node */
    private function writeNodeUnchecked(array $node): string
    {
        $type = $node['type'] ?? null;
        if (! is_int($type)) {
            throw new InvalidArgumentException('An NBT node has no valid tag type.');
        }
        self::assertType($type);
        $value = $node['value'] ?? null;
        if ($type !== self::END && ! array_key_exists('value', $node)) {
            throw new InvalidArgumentException('An NBT node is missing its value.');
        }
        if ($type === self::COMPOUND && ! is_array($value)) {
            throw new InvalidArgumentException('An NBT compound value is not an array.');
        }
        if ($type === self::LIST && (! is_array($value) || ! isset($value['items']) || ! is_array($value['items']))) {
            throw new InvalidArgumentException('An NBT list value is invalid.');
        }
        return match ($type) {
            self::END => '',
            self::BYTE => pack('c', (int) $value),
            self::SHORT => pack('n', ((int) $value) & 0xffff),
            self::INT => pack('N', ((int) $value) & 0xffffffff),
            self::LONG => is_string($value) && strlen($value) === 8 ? $value : $this->packLong($value),
            self::FLOAT => pack('G', (float) $value),
            self::DOUBLE => pack('E', (float) $value),
            self::BYTE_ARRAY => pack('N', strlen((string) $value)).(string) $value,
            self::STRING => self::encodeString((string) $value),
            self::LIST => $this->writeList($node),
            self::COMPOUND => $this->writeCompound($node),
            self::INT_ARRAY => $this->writeIntArray($value),
            // Values contain either exact integers or their original eight-byte
            // representation for integers outside PHP's safe range. Re-encoding
            // them also ensures a nested edit cannot leave stale raw bytes.
            self::LONG_ARRAY => $this->writeLongArray($value),
            default => throw new InvalidArgumentException('Cannot write unknown NBT tag type.'),
        };
    }

    /** @param array{type:int,value:mixed} $node */
    private function writeList(array $node): string
    {
        $items = $node['value']['items'] ?? [];
        $itemType = (int) ($node['value']['item_type'] ?? ($items[0]['type'] ?? self::END));
        if (count($items) > 100000 || $itemType < self::END || $itemType > self::LONG_ARRAY
            || ($items !== [] && $itemType === self::END)) {
            throw new InvalidArgumentException('NBT list contains an invalid size or tag type.');
        }
        if ($items !== [] && $itemType !== ($items[0]['type'] ?? $itemType)) {
            throw new InvalidArgumentException('NBT list contains mixed tag types.');
        }
        foreach ($items as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== $itemType) {
                throw new InvalidArgumentException('NBT list contains mixed or invalid tag types.');
            }
        }
        $result = chr($itemType).pack('N', count($items));
        foreach ($items as $item) {
            $result .= $this->writeNode($item);
        }

        return $result;
    }

    /** @param array{type:int,value:mixed} $node */
    private function writeCompound(array $node): string
    {
        $result = '';
        foreach ($node['value'] as $name => $child) {
            $result .= chr($child['type']).self::encodeString((string) $name).$this->writeNode($child);
        }

        return $result."\0";
    }

    private function writeIntArray(mixed $values): string
    {
        if (! is_array($values) || count($values) > 100000 || $this->writeNodes + count($values) > 100000) {
            throw new InvalidArgumentException('Invalid or excessive NBT int array.');
        }
        $this->writeNodes += count($values);
        $result = pack('N', count($values));
        foreach ($values as $value) {
            $result .= pack('N', ((int) $value) & 0xffffffff);
        }

        return $result;
    }

    private function writeLongArray(mixed $values): string
    {
        if (! is_array($values) || count($values) > 100000 || $this->writeNodes + count($values) > 100000) {
            throw new InvalidArgumentException('Invalid or excessive NBT long array.');
        }
        $this->writeNodes += count($values);
        $result = pack('N', count($values));
        foreach ($values as $value) {
            $result .= $this->packLong($value);
        }

        return $result;
    }

    private function packLong(mixed $value): string
    {
        if (is_string($value) && strlen($value) === 8) {
            return $value;
        }
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Invalid NBT long value.');
        }
        $integer = (int) $value;
        $high = ($integer >> 32) & 0xffffffff;
        $low = $integer & 0xffffffff;

        return pack('N2', $high, $low);
    }

    private static function encodeString(string $value): string
    {
        if (strlen($value) > 65535) {
            throw new InvalidArgumentException('NBT string exceeds 65535 bytes.');
        }

        return pack('n', strlen($value)).$value;
    }
}
