<?php

declare(strict_types=1);

/*
 * Pterodactyl 2 extensions were written against the panel's original namespace.
 * The AegisOne rename changed that namespace, but the extension API is the same.
 * Alias old core names lazily to the AegisOne class they came from. In particular,
 * an extension provider extending Pterodactyl\Extensions\ExtensionProvider then
 * extends the very same base class as one extending the AegisOne name.
 *
 * This file is loaded by bootstrap/app.php after Composer's autoloader. Register
 * it ahead of the other loaders so an extension cannot accidentally provide a
 * different class under the old core namespace.
 */
if (! defined('AEGISONE_PTERODACTYL_COMPATIBILITY_LOADED')) {
    define('AEGISONE_PTERODACTYL_COMPATIBILITY_LOADED', true);

    spl_autoload_register(
        static function (string $class): void {
            $prefix = 'Pterodactyl\\';
            if (! str_starts_with($class, $prefix)) {
                return;
            }

            $aegisOne = 'AegisOne\\'.substr($class, strlen($prefix));
            $exists = class_exists($aegisOne)
                || interface_exists($aegisOne)
                || trait_exists($aegisOne)
                || enum_exists($aegisOne);

            if ($exists) {
                class_alias($aegisOne, $class, false);
            }
        },
        true,
        true,
    );
}
