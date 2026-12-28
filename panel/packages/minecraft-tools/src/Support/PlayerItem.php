<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use InvalidArgumentException;

/** Item-stack summaries and typed edits for legacy and modern Minecraft NBT. */
final class PlayerItem
{
    /** @return array<string, mixed> */
    public static function summary(array $item, int $depth = 0): array
    {
        if (($item['type'] ?? null) !== NbtDocument::COMPOUND) {
            throw new InvalidArgumentException('An inventory entry is not an NBT compound.');
        }
        $value = $item['value'] ?? [];
        $id = $value['id'] ?? null;
        $id = is_array($id) ? NbtDocument::scalar($id) : $id;
        $count = $value['Count'] ?? $value['count'] ?? null;
        $count = is_array($count) ? NbtDocument::scalar($count) : $count;
        $slot = $value['Slot'] ?? $value['slot'] ?? null;
        $slot = is_array($slot) ? NbtDocument::scalar($slot) : $slot;
        if ($id !== null && ! is_string($id)) {
            throw new InvalidArgumentException('An inventory item id is not a string.');
        }
        if (is_string($id)) {
            self::assertId($id);
        }
        foreach (['count' => $count, 'slot' => $slot] as $label => $number) {
            if ($number !== null && ((! is_int($number) && ! is_float($number))
                || ! is_finite((float) $number) || floor((float) $number) !== (float) $number)) {
                throw new InvalidArgumentException('An inventory item '.$label.' is not a whole number.');
            }
        }
        $result = [
            'id' => $id === null ? null : (string) $id,
            'count' => $count === null ? null : (int) $count,
            'slot' => $slot === null ? null : (int) $slot,
            'damage' => self::damage($item),
            'enchantments' => self::enchantments($item),
            'trim' => self::trim($item),
        ];
        $shulker = self::shulkerItems($item);
        if ($shulker !== []) {
            if ($depth >= 2) {
                throw new InvalidArgumentException('The shulker nesting exceeds the safe preview limit.');
            }
            $result['shulker'] = array_map(fn (array $child): array => self::summary($child, $depth + 1), $shulker);
        }

        return $result;
    }

    /** @return array{type:int,value:mixed,raw?:string} */
    public static function create(string $id, int $count, int $slot, array $options = [], int $depth = 0): array
    {
        if ($depth > 2) {
            throw new InvalidArgumentException('The shulker nesting exceeds the safe edit limit.');
        }
        self::assertId($id);
        if ($count < 1 || $count > 99 || $slot < 0 || $slot > 127) {
            throw new InvalidArgumentException('Item count or slot is outside the supported range.');
        }
        $format = $options['format'] ?? 'legacy';
        if (! is_string($format) || ! in_array($format, ['legacy', 'modern'], true)) {
            throw new InvalidArgumentException('Item format must be legacy or modern.');
        }
        $modern = $format === 'modern';
        $item = NbtDocument::node(NbtDocument::COMPOUND, $modern ? [
            'id' => NbtDocument::node(NbtDocument::STRING, $id),
            'count' => NbtDocument::node(NbtDocument::INT, $count),
            'slot' => NbtDocument::node(NbtDocument::BYTE, $slot),
            'components' => NbtDocument::node(NbtDocument::COMPOUND, []),
        ] : [
            'id' => NbtDocument::node(NbtDocument::STRING, $id),
            'Count' => NbtDocument::node(NbtDocument::BYTE, $count),
            'Slot' => NbtDocument::node(NbtDocument::BYTE, $slot),
        ]);
        unset($options['format']);
        self::apply($item, $options, $depth);

        return $item;
    }

    public static function apply(array &$item, array $options, int $depth = 0): void
    {
        if (isset($options['id'])) {
            if (! is_string($options['id'])) {
                throw new InvalidArgumentException('Item id must be a string.');
            }
            self::assertId($options['id']);
            NbtDocument::put($item, ['id'], NbtDocument::STRING, $options['id']);
        }
        if (isset($options['count'])) {
            $count = self::integerOption($options['count'], 'Item count', 0, 99);
            $modern = self::components($item) !== null;
            NbtDocument::put($item, $modern ? ['count'] : ['Count'], $modern ? NbtDocument::INT : NbtDocument::BYTE, $count);
        }
        if (isset($options['slot'])) {
            $slot = self::integerOption($options['slot'], 'Item slot', 0, 127);
            $modern = self::components($item) !== null;
            NbtDocument::put($item, $modern ? ['slot'] : ['Slot'], NbtDocument::BYTE, $slot);
        }
        $modern = self::components($item) !== null;
        if (isset($options['enchantments'])) {
            $enchantments = $options['enchantments'];
            if (! is_array($enchantments) || count($enchantments) > 100) {
                throw new InvalidArgumentException('Enchantments must be a list of at most 100 entries.');
            }
            $items = [];
            foreach ($enchantments as $enchantment) {
                if (! is_array($enchantment)) {
                    throw new InvalidArgumentException('Invalid enchantment entry.');
                }
                if (! is_string($enchantment['id'] ?? null)) {
                    throw new InvalidArgumentException('Enchantment id must be a string.');
                }
                $id = $enchantment['id'];
                $level = self::integerOption($enchantment['level'] ?? $enchantment['lvl'] ?? 1, 'Enchantment level', 1, 32767);
                if (! preg_match('/^[A-Za-z0-9_.-]+:[A-Za-z0-9_.-]+$/D', $id)) {
                    throw new InvalidArgumentException('Invalid enchantment id or level.');
                }
                if ($modern) {
                    $items[] = NbtDocument::node(NbtDocument::COMPOUND, [
                        'id' => NbtDocument::node(NbtDocument::STRING, $id),
                        'lvl' => NbtDocument::node(NbtDocument::INT, $level),
                    ]);
                } else {
                    $numericId = self::enchantmentId($id);
                    if ($numericId === null) {
                        throw new InvalidArgumentException('This enchantment cannot be represented safely in legacy NBT; use a modern item or a known vanilla enchantment.');
                    }
                    $items[] = NbtDocument::node(NbtDocument::COMPOUND, [
                        'id' => NbtDocument::node(NbtDocument::SHORT, $numericId),
                        'lvl' => NbtDocument::node(NbtDocument::SHORT, $level),
                    ]);
                }
            }
            if ($modern) {
                NbtDocument::put($item, ['components', 'minecraft:enchantments'], NbtDocument::LIST, ['item_type' => NbtDocument::COMPOUND, 'items' => $items]);
            } else {
                NbtDocument::put($item, ['tag', 'ench'], NbtDocument::LIST, ['item_type' => NbtDocument::COMPOUND, 'items' => $items]);
            }
        }
        if (isset($options['trim'])) {
            $trim = $options['trim'];
            if (! is_array($trim)) {
                throw new InvalidArgumentException('Trim must contain material and pattern.');
            }
            if (! is_string($trim['material'] ?? null) || ! is_string($trim['pattern'] ?? null)) {
                throw new InvalidArgumentException('Trim material and pattern must be strings.');
            }
            $material = $trim['material'];
            $pattern = $trim['pattern'];
            if (! preg_match('/^[A-Za-z0-9_.-]+:[A-Za-z0-9_.-]+$/D', $material) || ! preg_match('/^[A-Za-z0-9_.-]+:[A-Za-z0-9_.-]+$/D', $pattern)) {
                throw new InvalidArgumentException('Trim material and pattern must be namespaced ids.');
            }
            $node = NbtDocument::node(NbtDocument::COMPOUND, [
                'material' => NbtDocument::node(NbtDocument::STRING, $material),
                'pattern' => NbtDocument::node(NbtDocument::STRING, $pattern),
            ]);
            if ($modern) {
                NbtDocument::put($item, ['components', 'minecraft:trim'], NbtDocument::COMPOUND, $node['value']);
            } else {
                NbtDocument::put($item, ['tag', 'Trim'], NbtDocument::COMPOUND, $node['value']);
            }
        }
        if (isset($options['durability'])) {
            $damage = self::integerOption($options['durability'], 'Durability damage', 0, 2147483647);
            if ($modern) {
                NbtDocument::put($item, ['components', 'minecraft:damage'], NbtDocument::INT, $damage);
            } else {
                NbtDocument::put($item, ['tag', 'Damage'], NbtDocument::INT, $damage);
            }
        }
        if (isset($options['custom_name'])) {
            if (! is_string($options['custom_name'])) {
                throw new InvalidArgumentException('Custom item name must be a string.');
            }
            $name = $options['custom_name'];
            if (mb_strlen($name) > 256 || str_contains($name, "\0")) {
                throw new InvalidArgumentException('Custom item name is invalid.');
            }
            $json = json_encode(['text' => $name], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            if ($modern) {
                NbtDocument::put($item, ['components', 'minecraft:custom_name'], NbtDocument::STRING, $json);
            } else {
                NbtDocument::put($item, ['tag', 'display', 'Name'], NbtDocument::STRING, $json);
            }
        }
        if (isset($options['shulker_items'])) {
            $items = $options['shulker_items'];
            if (! is_array($items) || count($items) > 256) {
                throw new InvalidArgumentException('Shulker preview items must be a list of at most 256 entries.');
            }
            $nodes = [];
            foreach ($items as $index => $data) {
                if (! is_array($data)) {
                    throw new InvalidArgumentException('Invalid shulker item.');
                }
                if (! is_string($data['id'] ?? null)) {
                    throw new InvalidArgumentException('Shulker item id must be a string.');
                }
                $nodes[] = self::create(
                    $data['id'],
                    self::integerOption($data['count'] ?? 1, 'Shulker item count', 1, 99),
                    self::integerOption($data['slot'] ?? $index, 'Shulker item slot', 0, 127),
                    $data,
                    $depth + 1,
                );
            }
            $list = ['item_type' => NbtDocument::COMPOUND, 'items' => $nodes];
            if ($modern) {
                NbtDocument::put($item, ['components', 'minecraft:container'], NbtDocument::LIST, $list);
            } else {
                NbtDocument::put($item, ['tag', 'BlockEntityTag', 'Items'], NbtDocument::LIST, $list);
            }
        }
    }

    /** @return list<array> */
    public static function shulkerItems(array $item): array
    {
        $legacy = NbtDocument::getNode($item, ['tag', 'BlockEntityTag', 'Items']);
        $modern = NbtDocument::getNode($item, ['components', 'minecraft:container']);
        $list = $modern ?? $legacy;
        if ($list === null) {
            return [];
        }
        if (($list['type'] ?? null) !== NbtDocument::LIST || ! is_array($list['value']['items'] ?? null)) {
            throw new InvalidArgumentException('A shulker container is not a valid NBT list.');
        }
        $items = $list['value']['items'];
        if ($items !== [] && ($list['value']['item_type'] ?? null) !== NbtDocument::COMPOUND) {
            throw new InvalidArgumentException('A shulker container has a non-compound item type.');
        }
        foreach ($items as $child) {
            if (! is_array($child) || ($child['type'] ?? null) !== NbtDocument::COMPOUND) {
                throw new InvalidArgumentException('A shulker container contains an invalid item.');
            }
        }

        return array_values($items);
    }

    /** @return list<array{id:string,level:int}> */
    public static function enchantments(array $item): array
    {
        $legacy = NbtDocument::getNode($item, ['tag', 'ench']);
        $modern = NbtDocument::getNode($item, ['components', 'minecraft:enchantments']);
        $list = $modern ?? $legacy;
        if ($list === null) {
            return [];
        }
        if (($list['type'] ?? null) !== NbtDocument::LIST || ! is_array($list['value']['items'] ?? null)) {
            throw new InvalidArgumentException('An enchantment container is not a valid NBT list.');
        }
        $entries = $list['value']['items'];
        if ($entries !== [] && ($list['value']['item_type'] ?? null) !== NbtDocument::COMPOUND) {
            throw new InvalidArgumentException('An enchantment list has a non-compound item type.');
        }
        $result = [];
        foreach ($entries as $entry) {
            if (! is_array($entry) || ($entry['type'] ?? null) !== NbtDocument::COMPOUND) {
                throw new InvalidArgumentException('An enchantment entry is not an NBT compound.');
            }
            $id = NbtDocument::getNode($entry, ['id']);
            $level = NbtDocument::getNode($entry, ['lvl']);
            if ($id === null || $level === null) {
                throw new InvalidArgumentException('An enchantment entry is missing its id or level.');
            }
            $idValue = NbtDocument::scalar($id);
            $levelValue = NbtDocument::scalar($level);
            if (! is_string($idValue) && ! is_int($idValue)) {
                throw new InvalidArgumentException('An enchantment id has an invalid type.');
            }
            if ((! is_int($levelValue) && ! is_float($levelValue)) || ! is_finite((float) $levelValue)
                || floor((float) $levelValue) !== (float) $levelValue) {
                throw new InvalidArgumentException('An enchantment level is not a whole number.');
            }
            if (is_int($idValue)) {
                $idValue = self::enchantmentName($idValue);
            }
            $result[] = ['id' => $idValue, 'level' => (int) $levelValue];
        }

        return $result;
    }

    /** @return array{material:string,pattern:string}|null */
    public static function trim(array $item): ?array
    {
        $node = NbtDocument::getNode($item, ['components', 'minecraft:trim']) ?? NbtDocument::getNode($item, ['tag', 'Trim']);
        if ($node === null) {
            return null;
        }
        if (($node['type'] ?? null) !== NbtDocument::COMPOUND) {
            throw new InvalidArgumentException('An item trim is not an NBT compound.');
        }
        $material = NbtDocument::getNode($node, ['material']);
        $pattern = NbtDocument::getNode($node, ['pattern']);
        if ($material === null || $pattern === null) {
            throw new InvalidArgumentException('An item trim is missing its material or pattern.');
        }
        $materialValue = NbtDocument::scalar($material);
        $patternValue = NbtDocument::scalar($pattern);
        if (! is_string($materialValue) || ! is_string($patternValue)) {
            throw new InvalidArgumentException('An item trim material or pattern is not a string.');
        }

        return ['material' => $materialValue, 'pattern' => $patternValue];
    }

    public static function damage(array $item): ?int
    {
        $node = NbtDocument::getNode($item, ['components', 'minecraft:damage']) ?? NbtDocument::getNode($item, ['tag', 'Damage']);
        if ($node === null) {
            return null;
        }
        $value = NbtDocument::scalar($node);
        if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)
            || floor((float) $value) !== (float) $value) {
            throw new InvalidArgumentException('An item damage value is not a whole number.');
        }

        return (int) $value;
    }

    private static function components(array $item): ?array
    {
        $components = NbtDocument::getNode($item, ['components']);
        if ($components !== null && ($components['type'] ?? null) !== NbtDocument::COMPOUND) {
            throw new InvalidArgumentException('Modern item components are not an NBT compound.');
        }

        return $components;
    }

    private static function integerOption(mixed $value, string $label, int $minimum, int $maximum): int
    {
        $valid = is_int($value)
            || (is_string($value) && preg_match('/^-?\d+$/D', $value) === 1)
            || (is_float($value) && is_finite($value) && floor($value) === $value);
        if (! $valid) {
            throw new InvalidArgumentException($label.' must be a whole number.');
        }
        $number = (int) $value;
        if ($number < $minimum || $number > $maximum) {
            throw new InvalidArgumentException(sprintf('%s must be between %d and %d.', $label, $minimum, $maximum));
        }

        return $number;
    }

    private static function assertId(string $id): void
    {
        if (! preg_match('#^[A-Za-z0-9_.-]+:[A-Za-z0-9_./-]+$#D', $id)) {
            throw new InvalidArgumentException('Item id must be a namespaced id such as minecraft:diamond.');
        }
    }

    private static function enchantmentId(string $id): ?int
    {
        $names = ['minecraft:protection' => 0, 'minecraft:fire_protection' => 1, 'minecraft:feather_falling' => 2, 'minecraft:blast_protection' => 3, 'minecraft:projectile_protection' => 4, 'minecraft:respiration' => 5, 'minecraft:aqua_affinity' => 6, 'minecraft:thorns' => 7, 'minecraft:depth_strider' => 8, 'minecraft:frost_walker' => 9, 'minecraft:mending' => 70, 'minecraft:binding_curse' => 75, 'minecraft:vanishing_curse' => 73, 'minecraft:sharpness' => 16, 'minecraft:smite' => 17, 'minecraft:bane_of_arthropods' => 18, 'minecraft:knockback' => 19, 'minecraft:fire_aspect' => 20, 'minecraft:looting' => 21, 'minecraft:efficiency' => 32, 'minecraft:unbreaking' => 34, 'minecraft:fortune' => 35, 'minecraft:power' => 48, 'minecraft:punch' => 49, 'minecraft:flame' => 50, 'minecraft:infinity' => 51, 'minecraft:luck_of_the_sea' => 61, 'minecraft:lure' => 62];

        return $names[$id] ?? null;
    }

    private static function enchantmentName(int $id): string
    {
        $names = [0 => 'minecraft:protection', 16 => 'minecraft:sharpness', 32 => 'minecraft:efficiency', 34 => 'minecraft:unbreaking', 48 => 'minecraft:power', 51 => 'minecraft:infinity', 70 => 'minecraft:mending'];

        return $names[$id] ?? 'minecraft:custom_'.$id;
    }
}
