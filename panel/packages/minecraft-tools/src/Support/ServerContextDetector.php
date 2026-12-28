<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use AegisOne\Models\Server;

/** Produces a small allowlisted DTO; raw egg variables never leave this class. */
final class ServerContextDetector
{
    /** @return array<string, mixed> */
    public function detect(Server $server): array
    {
        $server->loadMissing(['egg.tags', 'egg.variables', 'serverVariables']);
        $egg = $server->egg;
        $tags = $egg?->tags?->map(fn ($tag): string => (string) $tag->slug)->all() ?? [];
        $variables = [];
        foreach ($server->resolvedVariables() as $variable) {
            // Hidden egg values are not made visible through an extension DTO,
            // even when their names happen to be on the version allowlist.
            if (! $variable->user_viewable) {
                continue;
            }
            $name = (string) $variable->env_variable;
            $value = $variable->server_value ?? $variable->default_value;
            if (is_scalar($value)) {
                $variables[$name] = (string) $value;
            }
        }

        return $this->fromVariables((string) ($egg?->name ?? ''), $tags, $variables);
    }

    /**
     * Pure detection entry point for tests and future context sources. Only the
     * explicitly named variables below are ever read.
     *
     * @param list<string> $tags
     * @param array<string, mixed> $variables
     * @return array{detected: bool, edition: string, software: string, minecraft_version: ?string, software_version: ?string, loader: ?string, build_type: ?string}
     */
    public function fromVariables(string $eggName, array $tags, array $variables): array
    {
        $name = mb_strtolower($eggName);
        $tags = array_map('strtolower', $tags);
        $bedrock = in_array('bedrock', $tags, true) || str_contains($name, 'bedrock');
        $minecraft = in_array('minecraft', $tags, true) || $this->nameMatches($name);
        $software = $bedrock ? 'bedrock' : $this->softwareFromName($name);
        $detected = $bedrock || $minecraft || $software !== 'unknown';
        $edition = $bedrock ? 'bedrock' : ($detected ? 'java' : 'unknown');
        if (! $detected) {
            return $this->emptyContext();
        }
        if ($software === 'unknown' && $minecraft) {
            $software = 'unknown';
        }

        $minecraftKeys = $this->minecraftVersionKeys($software);
        $softwareKeys = $this->softwareVersionKeys($software);
        $loader = match ($software) {
            'vanilla' => null,
            'unknown' => null,
            default => $software,
        };
        $buildType = $software === 'forge' ? $this->versionValue($variables, ['BUILD_TYPE'], true) : null;

        return [
            'detected' => true,
            'edition' => $edition,
            'software' => $software,
            'minecraft_version' => $this->versionValue($variables, $minecraftKeys),
            'software_version' => $this->versionValue($variables, $softwareKeys),
            'loader' => $loader,
            'build_type' => $buildType,
        ];
    }

    /** @return array{detected: false, edition: 'unknown', software: 'unknown', minecraft_version: null, software_version: null, loader: null, build_type: null} */
    private function emptyContext(): array
    {
        return [
            'detected' => false,
            'edition' => 'unknown',
            'software' => 'unknown',
            'minecraft_version' => null,
            'software_version' => null,
            'loader' => null,
            'build_type' => null,
        ];
    }

    private function nameMatches(string $name): bool
    {
        return $this->softwareFromName($name) !== 'unknown' || str_contains($name, 'bedrock');
    }

    private function softwareFromName(string $name): string
    {
        // Egg names are not consistent about separators (BungeeCord and
        // SpongeVanilla are common examples), so use distinctive substrings in
        // specificity order rather than requiring word boundaries.
        $patterns = [
            'neoforge' => 'neoforge',
            'paper' => 'paper',
            'forge' => 'forge',
            'fabric' => 'fabric',
            'quilt' => 'quilt',
            'sponge' => 'sponge',
            'vanilla' => 'vanilla',
            'bungee' => 'bungee',
            'velocity' => 'velocity',
            'waterfall' => 'waterfall',
            'spigot' => 'spigot',
            'bukkit' => 'bukkit',
            'bedrock' => 'bedrock',
        ];
        foreach ($patterns as $needle => $software) {
            if (str_contains($name, $needle)) {
                return $software;
            }
        }

        return 'unknown';
    }

    /** @return list<string> */
    private function minecraftVersionKeys(string $software): array
    {
        return match ($software) {
            'paper', 'spigot', 'bukkit' => ['MINECRAFT_VERSION', 'MC_VERSION', 'VANILLA_VERSION'],
            'forge', 'neoforge', 'fabric', 'quilt' => ['MC_VERSION', 'MINECRAFT_VERSION'],
            'vanilla' => ['VANILLA_VERSION', 'MINECRAFT_VERSION', 'MC_VERSION'],
            'bedrock' => ['BEDROCK_VERSION', 'MINECRAFT_VERSION', 'VANILLA_VERSION'],
            'sponge' => ['MINECRAFT_VERSION', 'MC_VERSION'],
            default => [],
        };
    }

    /** @return list<string> */
    private function softwareVersionKeys(string $software): array
    {
        return match ($software) {
            'paper' => ['PAPER_VERSION', 'BUILD_NUMBER'],
            'forge' => ['FORGE_VERSION'],
            'neoforge' => ['NEOFORGE_VERSION'],
            'fabric' => ['FABRIC_VERSION'],
            'quilt' => ['QUILT_VERSION'],
            'vanilla' => ['VANILLA_VERSION'],
            'sponge' => ['SPONGE_VERSION'],
            'bungee' => ['BUNGEE_VERSION'],
            'velocity' => ['VELOCITY_VERSION'],
            'waterfall' => ['WATERFALL_VERSION', 'BUNGEE_VERSION'],
            'spigot', 'bukkit' => ['SPIGOT_VERSION', 'BUKKIT_VERSION'],
            'bedrock' => ['BEDROCK_VERSION'],
            default => [],
        };
    }

    /** @param list<string> $keys */
    private function versionValue(array $variables, array $keys, bool $buildType = false): ?string
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $variables) || ! is_scalar($variables[$key])) {
                continue;
            }
            $value = trim((string) $variables[$key]);
            if ($value === '') {
                continue;
            }
            if (! $buildType && in_array(mb_strtolower($value), ['latest', 'recommended', 'snapshot', 'dev', 'unknown'], true)) {
                continue;
            }
            if ($buildType && ! in_array(mb_strtolower($value), ['latest', 'recommended', 'stable', 'development'], true)) {
                continue;
            }
            if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', $value) !== 1) {
                continue;
            }

            return $value;
        }

        return null;
    }
}
