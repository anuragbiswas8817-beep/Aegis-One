<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 AegisOne
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

namespace App\Plugins;

use App\App;
use App\Chat\Database;
use App\Runtime\WorkerRestart;

/**
 * Enable / disable state for installed addons.
 *
 * A missing row is treated as enabled so existing installs keep working.
 */
class PluginState
{
    /** @var array<string, bool>|null */
    private static ?array $cache = null;

    /**
     * Epoch of the last failed load attempt. Failures are retried at most
     * once a minute so a broken query cannot spam the log on every request
     * (a long-lived worker would otherwise retry + warn per request forever).
     */
    private static ?int $lastFailureAt = null;

    public static function resetCache(): void
    {
        self::$cache = null;
        self::$lastFailureAt = null;
    }

    /**
     * Create the addon state tables if they are missing.
     *
     * These tables normally come from storage/migrations/*.sql (applied by
     * the `migrate` CLI), but installs that never ran migrations end up with
     * every state query failing. Self-healing here keeps the panel working;
     * CREATE TABLE IF NOT EXISTS is a no-op once the tables exist. The DDL
     * mirrors 2025-07-23.10.00-plugins.sql (enabled default 'true' per
     * 2026-11-29.19.30) and 2026-11-29.21.10-plugin-server-settings.sql.
     */
    public static function ensureTables(\PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `aegisone_addons` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` text NOT NULL,
                `enabled` enum('false','true') NOT NULL DEFAULT 'true',
                `deleted` enum('false','true') NOT NULL DEFAULT 'false',
                `locked` enum('false','true') NOT NULL DEFAULT 'false',
                `date` datetime NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `aegisone_addons_settings` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `identifier` text NOT NULL,
                `key` text NOT NULL,
                `value` text NOT NULL,
                `locked` enum('false','true') NOT NULL DEFAULT 'false',
                `deleted` enum('false','true') NOT NULL DEFAULT 'false',
                `date` datetime NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `aegisone_addons_server_settings` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `identifier` VARCHAR(64) NOT NULL,
                `server_uuid` VARCHAR(36) NOT NULL,
                `key` VARCHAR(191) NOT NULL,
                `value` LONGTEXT NOT NULL,
                `deleted` ENUM('false','true') NOT NULL DEFAULT 'false',
                `date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_plugin_server_key` (`identifier`, `server_uuid`, `key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    /**
     * @return array<string, bool> identifier => enabled
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        if (self::$lastFailureAt !== null && (time() - self::$lastFailureAt) < 60) {
            return [];
        }

        try {
            $pdo = Database::getPdoConnection();
            try {
                $states = self::queryStates($pdo);
            } catch (\PDOException $e) {
                if (!self::isMissingTableError($e)) {
                    throw $e;
                }
                // Migration-created tables are absent on this install —
                // create them and retry the query once.
                self::ensureTables($pdo);
                $states = self::queryStates($pdo);
            }
            self::$lastFailureAt = null;
            self::$cache = $states;

            return self::$cache;
        } catch (\Throwable $e) {
            $firstFailure = self::$lastFailureAt === null;
            self::$lastFailureAt = time();
            if ($firstFailure) {
                try {
                    App::getInstance(true)->getLogger()->warning('Failed to load plugin enable states: ' . $e->getMessage());
                } catch (\Throwable $ignored) {
                    // Nothing sensible to do without a logger.
                }
            }

            return [];
        }
    }

    /**
     * @return array<string, bool>
     */
    private static function queryStates(\PDO $pdo): array
    {
        $stmt = $pdo->query("SELECT name, enabled FROM aegisone_addons WHERE deleted = 'false'");
        if ($stmt === false) {
            return [];
        }
        $states = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $name = (string) ($row['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $states[$name] = ($row['enabled'] ?? 'true') === 'true';
        }
        $stmt->closeCursor();

        return $states;
    }

    private static function isMissingTableError(\PDOException $e): bool
    {
        return (string) $e->getCode() === '42S02'
            || str_contains($e->getMessage(), "doesn't exist")
            || str_contains($e->getMessage(), '1146');
    }

    public static function isEnabled(string $identifier): bool
    {
        if ($identifier === '' || ObsoleteAddons::isObsolete($identifier)) {
            return false;
        }

        $states = self::all();

        return $states[$identifier] ?? true;
    }

    /**
     * Persist the enabled flag, optionally invoking lifecycle hooks.
     *
     * @return array{ok: bool, enabled: bool, message: string}
     */
    public static function setEnabled(string $identifier, bool $enabled, bool $invokeHooks = true): array
    {
        if ($identifier === '' || !PluginConfig::isValidIdentifier($identifier)) {
            return ['ok' => false, 'enabled' => false, 'message' => 'Invalid plugin identifier'];
        }
        if (ObsoleteAddons::isObsolete($identifier)) {
            return ['ok' => false, 'enabled' => false, 'message' => 'This addon is obsolete'];
        }

        $config = PluginHelper::getPluginConfig($identifier);
        if ($config === [] || !isset($config['plugin'])) {
            return ['ok' => false, 'enabled' => false, 'message' => 'Plugin not found'];
        }

        $previous = self::isEnabled($identifier);
        try {
            self::upsert($identifier, $enabled);
        } catch (\Throwable $e) {
            return ['ok' => false, 'enabled' => $previous, 'message' => 'Failed to save plugin state: ' . $e->getMessage()];
        }

        self::resetCache();

        if ($enabled) {
            PluginIsolation::clearFailures($identifier);
        }

        if ($invokeHooks && $previous !== $enabled) {
            self::invokeLifecycleHook($identifier, $enabled ? 'pluginEnable' : 'pluginDisable');
        }

        try {
            WorkerRestart::request($enabled ? 'plugin-enabled:' . $identifier : 'plugin-disabled:' . $identifier);
        } catch (\Throwable $e) {
            App::getInstance(true)->getLogger()->warning('Failed to request worker restart after plugin state change: ' . $e->getMessage());
        }

        return ['ok' => true, 'enabled' => $enabled, 'message' => $enabled ? 'Plugin enabled' : 'Plugin disabled'];
    }

    /**
     * @return list<string>
     */
    public static function listEnabledIdentifiers(?array $candidates = null): array
    {
        if ($candidates === null) {
            $candidates = PluginFrontendScanner::listPluginIdentifiers(true);
        }

        $out = [];
        foreach ($candidates as $identifier) {
            if (!is_string($identifier) || $identifier === '') {
                continue;
            }
            if (self::isEnabled($identifier)) {
                $out[] = $identifier;
            }
        }

        return $out;
    }

    private static function upsert(string $identifier, bool $enabled): void
    {
        $pdo = Database::getPdoConnection();
        $flag = $enabled ? 'true' : 'false';
        $stmt = $pdo->prepare('SELECT id FROM aegisone_addons WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $identifier]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            $update = $pdo->prepare("UPDATE aegisone_addons SET enabled = :enabled, deleted = 'false', date = CURRENT_TIMESTAMP WHERE name = :name");
            $update->execute([':enabled' => $flag, ':name' => $identifier]);

            return;
        }

        $insert = $pdo->prepare("INSERT INTO aegisone_addons (name, enabled, locked, deleted, date) VALUES (:name, :enabled, 'false', 'false', CURRENT_TIMESTAMP)");
        $insert->execute([':name' => $identifier, ':enabled' => $flag]);
    }

    private static function invokeLifecycleHook(string $identifier, string $method): void
    {
        try {
            $class = PluginProcessor::resolveEntryClass($identifier);
            if ($class === null || !method_exists($class, $method)) {
                return;
            }
            $class::$method();
        } catch (\Throwable $e) {
            App::getInstance(true)->getLogger()->error(
                'Plugin ' . $identifier . ' ' . $method . ' hook failed: ' . $e->getMessage()
            );
        }
    }
}
