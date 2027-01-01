<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 MythicalSystems Studios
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

namespace App\Services\AegisOneZeroTrust;

use App\App;

/**
 * AegisOneZeroTrust Configuration Manager.
 *
 * Manages configuration for AegisOneZeroTrust scanner from database settings.
 */
class Configuration
{
    private App $app;
    private array $cache = [];

    /**
     * Create a new Configuration instance.
     */
    public function __construct()
    {
        $this->app = App::getInstance(true);
    }

    /**
     * Get all configuration with defaults.
     *
     * @return array<string, mixed> Configuration array
     */
    public function getAll(): array
    {
        $config = $this->app->getConfig();

        return [
            'enabled' => $config->getSetting('aegisonezerotrust.enabled', 'false') === 'true',
            'scan_interval' => (int) $config->getSetting('aegisonezerotrust.scan_interval', '15'), // minutes
            'max_file_size' => (int) $config->getSetting('aegisonezerotrust.max_file_size', '10485760'), // bytes (10MB)
            'max_depth' => (int) $config->getSetting('aegisonezerotrust.max_depth', '10'),
            'auto_suspend' => $config->getSetting('aegisonezerotrust.auto_suspend', 'false') === 'true',
            'webhook_enabled' => $config->getSetting('aegisonezerotrust.webhook_enabled', 'false') === 'true',
            'webhook_url' => $config->getSetting('aegisonezerotrust.webhook_url', ''),
            'malwarebazaar_enabled' => $config->getSetting('aegisonezerotrust.malwarebazaar_enabled', 'false') === 'true',
            'malwarebazaar_api_key' => $config->getSetting('aegisonezerotrust.malwarebazaar_api_key', ''),
            'malwarebazaar_selector' => $config->getSetting('aegisonezerotrust.malwarebazaar_selector', '100'),
            'malwarebazaar_import_limit' => (int) $config->getSetting('aegisonezerotrust.malwarebazaar_import_limit', '100'),
            'malwarebazaar_confirm_imported' => $config->getSetting('aegisonezerotrust.malwarebazaar_confirm_imported', 'true') === 'true',
            'malwarebazaar_require_signature' => $config->getSetting('aegisonezerotrust.malwarebazaar_require_signature', 'false') === 'true',
            'malwarebazaar_default_detection_type' => $config->getSetting('aegisonezerotrust.malwarebazaar_default_detection_type', 'malware'),
            'malwarebazaar_max_age_hours' => (int) $config->getSetting('aegisonezerotrust.malwarebazaar_max_age_hours', '0'),
            'malwarebazaar_allowed_file_types' => $this->getJsonSetting('aegisonezerotrust.malwarebazaar_allowed_file_types', []),
            'malwarebazaar_blocked_tags' => $this->getJsonSetting('aegisonezerotrust.malwarebazaar_blocked_tags', []),
            'ignored_extensions' => $this->getJsonSetting('aegisonezerotrust.ignored_extensions', [
                '.jar',
                '.phar',
                '.rar',
                '.zip',
                '.tar.gz',
                '.7z',
                '.gz',
                '.xz',
                '.bz2',
                '.log',
                '.logs',
                '.txt',
                '.yml',
                '.yaml',
                '.json',
                '.properties',
                '.db',
                '.toml',
                '.mca',
            ]),
            'ignored_files' => $this->getJsonSetting('aegisonezerotrust.ignored_files', [
                'velocity.toml',
                'server.jar.old',
                'latest.log',
                'debug.log',
                'error.log',
                'access.log',
                'server.log',
                'usermap.bin',
                'forbidden-players.txt',
                'help.yml',
                'commands.yml',
                'permissions.yml',
            ]),
            'ignored_paths' => $this->getJsonSetting('aegisonezerotrust.ignored_paths', [
                'proxy.log.0',
                'proxy.log',
                'plugins/.paper-remapped',
                'plugins/CoreProtect/database.db',
                'plugins/PlaceholderAPI/javascripts/example.js',
                'plugins/Geyser-Spigot/locales',
                'plugins/Geyser-Velocity/locales',
                'plugins/Essentials',
                'plugins/ViaVersion/cache',
                'cache',
                'logs',
                'crash-reports',
                'world/playerdata',
                'world/stats',
                'world/advancements',
                'world/region',
            ]),
            'suspicious_extensions' => $this->getJsonSetting('aegisonezerotrust.suspicious_extensions', [
                '.sh',
                '.bat',
                '.cmd',
                '.exe',
                '.jar',
                '.dll',
                '.so',
            ]),
            'suspicious_names' => $this->getJsonSetting('aegisonezerotrust.suspicious_names', [
                'mine.sh',
                'proxies.txt',
                'proxy.txt',
                'whatsapp.js',
                'wa_bot.js',
                'start.sh',
                'run.sh',
                'crypto',
                'miner',
                'bot',
                'hack',
                'exploit',
            ]),
            'suspicious_cache' => $this->getJsonSetting('aegisonezerotrust.suspicious_cache', [
                'cpuminer',
                'cpuminer-avx2',
                'xmrig',
            ]),
            'max_jar_size' => (int) $config->getSetting('aegisonezerotrust.max_jar_size', '5242880'), // 5MB
            'suspicious_patterns' => $this->getJsonSetting('aegisonezerotrust.suspicious_patterns', [
                'stratum+tcp://',
                'pool.',
                'miningpool',
                'proxy.*=.*http',
                'socks.*=.*http',
                'eval(',
                'base64_decode(',
                'gzinflate(',
                'whatsapp',
                '@whastapp',
                'baileys',
            ]),
            'malicious_processes' => $this->getJsonSetting('aegisonezerotrust.malicious_processes', [
                'xmrig',
                'earnfm',
                'mcstorm.jar',
                'proot',
                'destine',
                'hashvault',
            ]),
            'whatsapp_indicators' => $this->getJsonSetting('aegisonezerotrust.whatsapp_indicators', [
                'whatsapp-web.js',
                'whatsapp-web-js',
                'webwhatsapi',
                'yowsup',
                'wa-automate',
                'baileys',
            ]),
            'miner_indicators' => $this->getJsonSetting('aegisonezerotrust.miner_indicators', [
                'xmrig',
                'ethminer',
                'cpuminer',
                'bfgminer',
                'cgminer',
                'minerd',
                'cryptonight',
                'stratum+tcp',
                'minexmr',
                'nanopool',
                'minergate',
            ]),
            'suspicious_ports' => $this->getJsonSetting('aegisonezerotrust.suspicious_ports', [
                1080,
                3128,
                8080,
                8118,
                9150,
                9001,
                9030,
                8043,
            ]),
            'suspicious_words' => $this->getJsonSetting('aegisonezerotrust.suspicious_words', [
                'new job from',
                'noVNC',
                'Downloading fresh proxies...',
                'FAILED TO APPLY MSR MOD',
                'Tor server\'s identity key',
                'Stratum - Connected',
                'eth.2miners.com:2020',
                'whatsapp',
                'wa-automate',
                'whatsapp-web.js',
                'baileys',
                'port 3000',
            ]),
            'suspicious_content' => $this->getJsonSetting('aegisonezerotrust.suspicious_content', [
                'stratum',
                'cryptonight',
                'proxies...',
                'const _0x1a1f74=',
                'app[\'listen\']',
                'minexmr.com',
                'herominers',
                'hashvault',
                'xmrig',
                'nanopool.org',
                'ethpool.org',
                '2miners.com',
            ]),
            'legitimate_log_patterns' => $this->getJsonSetting('aegisonezerotrust.legitimate_log_patterns', [
                'Done (',
                'Starting minecraft server version',
                'Preparing spawn area',
                'Loading libraries',
                'For help, type "help"',
                'Loaded ',
                'Preparing start region',
                'Time elapsed',
                'Startup script',
            ]),
            'high_cpu_threshold' => (float) $config->getSetting('aegisonezerotrust.high_cpu_threshold', '0.96'),
            'high_network_usage' => (int) $config->getSetting('aegisonezerotrust.high_network_usage', '4294967296'), // 4GB
            'small_volume_size' => (float) $config->getSetting('aegisonezerotrust.small_volume_size', '3.5'), // MB
            'recent_account_threshold' => (int) $config->getSetting('aegisonezerotrust.recent_account_threshold', '604800000'), // 7 days in ms
        ];
    }

    /**
     * Encode a config value for storage (arrays → JSON, bools → true/false strings).
     */
    public static function encodeSettingValue(mixed $value): string
    {
        if (is_array($value)) {
            return (string) json_encode($value);
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }

    /**
     * Decode a JSON setting string, falling back when null/invalid.
     *
     * @param array<mixed> $default
     *
     * @return array<mixed>
     */
    public static function decodeJsonSetting(?string $value, array $default): array
    {
        if ($value === null) {
            return $default;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * Update configuration.
     *
     * @param array<string, mixed> $config Configuration to update
     *
     * @return bool Success status
     */
    public function update(array $config): bool
    {
        $configManager = $this->app->getConfig();

        try {
            foreach ($config as $key => $value) {
                $settingKey = 'aegisonezerotrust.' . $key;
                $configManager->setSetting($settingKey, self::encodeSettingValue($value));
            }

            // Clear cache
            $this->cache = [];

            return true;
        } catch (\Exception $e) {
            $this->app->getLogger()->error('Failed to update AegisOneZeroTrust configuration: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Get a JSON setting and decode it.
     *
     * @param string $key Setting key
     * @param array<mixed> $default Default value
     *
     * @return array<mixed> Decoded JSON array
     */
    private function getJsonSetting(string $key, array $default): array
    {
        $value = $this->app->getConfig()->getSetting($key, null);

        return self::decodeJsonSetting($value, $default);
    }
}
