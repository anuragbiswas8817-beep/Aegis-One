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

namespace App\Helpers;

/**
 * AegisOneQuilld daemon defaults and setup command builder (Calagopus-style join-data + Wings curl fallback).
 */
class AegisOneQuilldCapabilities
{
    /**
     * @return array{daemon_base: string, config_dir: string, config_path: string, systemd_unit: string, display_name: string, github_owner: string, github_repo: string}
     */
    public static function defaults(): array
    {
        return [
            'daemon_base' => '/var/lib/aegisonequilld',
            'config_dir' => '/etc/aegisonequilld',
            'config_path' => '/etc/aegisonequilld/config.yml',
            'systemd_unit' => 'aegisonequilld',
            'display_name' => 'AegisOneQuilld',
            'github_owner' => 'anuragbiswas8817-beep',
            'github_repo' => 'aegisonequilld',
        ];
    }

    /**
     * Build install + config setup shell commands for AegisOneQuilld.
     *
     * Prefers Calagopus-style --join-data with minimal bootstrap YAML; daemon fetches runtime config from the panel.
     *
     * @return array{install_command: string, setup_command: string, config_path_hint: string, join_data?: string}
     */
    public static function buildSetupCommands(string $configUrl, string $bearer, ?string $configYaml = null): array
    {
        $defaults = self::defaults();
        $configDir = $defaults['config_dir'];
        $configPath = $defaults['config_path'];
        $unit = $defaults['systemd_unit'];

        // Match Wings: non-interactive daemon install only; configure/join-data is setup_command (step 2).
        $installCommand = 'curl -sSL https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/installer/install.bash | env AEGISONE_COMPONENT=aegisonequilld AEGISONE_ACTION=install AEGISONE_QUILLD_SKIP_CONFIGURE=true bash';

        $joinData = '';
        if ($configYaml !== null && $configYaml !== '') {
            $joinData = base64_encode($configYaml);
        }

        $setupCommand = $joinData !== ''
            ? 'aegisonequilld configure --join-data ' . escapeshellarg($joinData) . ' --override && systemctl enable --now ' . $unit
            : 'mkdir -p ' . $configDir
                . ' && curl -s -H "Authorization: Bearer ' . $bearer . '" "' . $configUrl . '" -o ' . $configPath
                . ' && systemctl enable --now ' . $unit;

        $payload = [
            'install_command' => $installCommand,
            'setup_command' => $setupCommand,
            'config_path_hint' => $configPath,
        ];

        if ($joinData !== '') {
            $payload['join_data'] = $joinData;
        }

        return $payload;
    }
}
