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

    $exists = static fn (string $class, bool $autoload = false): bool => class_exists($class, $autoload)
        || interface_exists($class, $autoload)
        || trait_exists($class, $autoload)
        || enum_exists($class, $autoload);

    $loading = [];
    $loader = static function (string $class) use ($exists, &$loading): void {
        $legacyPrefix = 'Pterodactyl\\';
        $canonicalPrefix = 'AegisOne\\';
        $legacy = str_starts_with($class, $legacyPrefix);
        $canonical = str_starts_with($class, $canonicalPrefix);

        if (! $legacy && ! $canonical) {
            return;
        }

        // Action contracts are resolved through the container's lazy hook.
        // Model contracts are not container bindings, so alias them when a
        // model loads; otherwise a legacy model contract type hint cannot
        // accept the canonical model.
        $modelContract = ! $legacy && str_starts_with($class, $canonicalPrefix.'Contracts\\Models\\');
        if (! $legacy && str_starts_with($class, $canonicalPrefix.'Contracts\\') && ! $modelContract) {
            return;
        }

        $canonicalClass = $legacy ? $canonicalPrefix.substr($class, strlen($legacyPrefix)) : $class;
        $legacyClass = $legacy ? $class : $legacyPrefix.substr($class, strlen($canonicalPrefix));

        if (isset($loading[$canonicalClass])) {
            return;
        }

        $loading[$canonicalClass] = true;
        try {
            if (! $exists($canonicalClass)) {
                // The autoloader for this class is already running. Explicitly
                // invoke the remaining loaders instead of recursively asking
                // PHP to autoload the same name.
                spl_autoload_call($canonicalClass);
            }
        } finally {
            unset($loading[$canonicalClass]);
        }

        if ($exists($canonicalClass) && ! $exists($legacyClass)) {
            class_alias($canonicalClass, $legacyClass, false);
        }
    };
    spl_autoload_register($loader, true, true);

    // A symbol declared before this file was required will not trigger an
    // autoloader again. Alias only those existing symbols; unloaded action
    // contracts remain lazy for the container hook.
    foreach (array_merge(get_declared_classes(), get_declared_interfaces(), get_declared_traits()) as $canonical) {
        $prefix = 'AegisOne\\';
        if (str_starts_with($canonical, $prefix)
            && (! str_starts_with($canonical, $prefix.'Contracts\\') || str_starts_with($canonical, $prefix.'Contracts\\Models\\'))
        ) {
            $legacy = 'Pterodactyl\\'.substr($canonical, strlen($prefix));
            if (! $exists($legacy)) {
                class_alias($canonical, $legacy, false);
            }
        }
    }
}
