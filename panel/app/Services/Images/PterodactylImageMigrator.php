<?php

declare(strict_types=1);

namespace AegisOne\Services\Images;

use RuntimeException;

/**
 * Exact image-reference replacements used by the one-time database migration.
 * Local (~-prefixed) and custom registry images are intentionally not matched.
 */
final class PterodactylImageMigrator
{
    /** @var array<string, string> */
    private const array REPLACEMENTS = [
        'ghcr.io/aegisone/games:rust' => 'ghcr.io/pterodactyl/games:rust',
        'ghcr.io/aegisone/games:source' => 'ghcr.io/pterodactyl/games:source',
        'ghcr.io/aegisone/installers:alpine' => 'ghcr.io/pterodactyl/installers:alpine',
        'ghcr.io/aegisone/installers:debian' => 'ghcr.io/pterodactyl/installers:debian',
        'ghcr.io/aegisone/yolks:debian' => 'ghcr.io/pterodactyl/yolks:debian',
        'ghcr.io/aegisone/yolks:java_8' => 'ghcr.io/pterodactyl/yolks:java_8',
        'ghcr.io/aegisone/yolks:java_11' => 'ghcr.io/pterodactyl/yolks:java_11',
        'ghcr.io/aegisone/yolks:java_16' => 'ghcr.io/pterodactyl/yolks:java_16',
        'ghcr.io/aegisone/yolks:java_17' => 'ghcr.io/pterodactyl/yolks:java_17',
        'ghcr.io/aegisone/yolks:java_21' => 'ghcr.io/pterodactyl/yolks:java_21',
        'ghcr.io/aegisone/yolks:java_23' => 'ghcr.io/pterodactyl/yolks:java_23',
        'ghcr.io/aegisone/yolks:java_25' => 'ghcr.io/pterodactyl/yolks:java_25',
    ];

    public function image(string $image): string
    {
        return self::REPLACEMENTS[$image] ?? $image;
    }

    /**
     * Rewrite image values and image-valued labels without changing other labels.
     * Both list and label-keyed egg image formats are supported.
     *
     * @param mixed $images decoded docker_images value
     * @return mixed
     */
    public function dockerImages(mixed $images): mixed
    {
        if (! is_array($images)) {
            return $images;
        }

        $migrated = [];
        foreach ($images as $label => $image) {
            $migratedLabel = is_string($label) ? $this->image($label) : $label;
            $migratedImage = is_string($image) ? $this->image($image) : $image;

            // Do not silently discard an explicitly configured entry if a
            // half-migrated database contains both spellings of the same label.
            if (array_key_exists($migratedLabel, $migrated)) {
                throw new RuntimeException(sprintf('Cannot migrate duplicate docker image label "%s".', $migratedLabel));
            }

            $migrated[$migratedLabel] = $migratedImage;
        }

        return $migrated;
    }
}
