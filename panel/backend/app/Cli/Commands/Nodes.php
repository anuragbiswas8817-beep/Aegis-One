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

namespace App\Cli\Commands;

use App\Cli\App;
use App\Cli\CommandBuilder;
use App\Cli\Support\Output;
use App\Cli\Support\Arguments;
use App\Cli\Services\NodeFleet;
use App\Cli\Support\Subcommands;
use App\Cli\Support\CliException;

class Nodes extends App implements CommandBuilder
{
    private const COLUMNS = ['id', 'name', 'location', 'address', 'software', 'workloads', 'maintenance'];

    public static function execute(array $args): void
    {
        Subcommands::run('nodes', $args, self::getSubCommands(), [
            'list' => self::list(...),
            'show' => self::show(...),
            'health' => self::health(...),
            'logs' => self::logs(...),
            'maintenance' => self::maintenance(...),
        ], ['search', 'type', 'file', 'lines'], ['json']);
    }

    public static function getDescription(): string
    {
        return 'Manage game, VDS and web hosting nodes: full-screen UI, or subcommands for scripts';
    }

    public static function getSubCommands(): array
    {
        return [
            'list' => 'List nodes of every type [--type=game|vds|web] [--search=text] [--json]',
            'show' => 'Show one node: nodes show <node> [--json]. A node is a name or an id such as game:1, vds:1 or web:1',
            'health' => 'Test nodes, exit code 1 if one is down: nodes health [node] [--type=game|vds|web] [--json]',
            'logs' => 'Read the log of a node: nodes logs <node> [--file=name] [--lines=100]',
            'maintenance' => 'Turn maintenance mode on or off (game and web nodes): nodes maintenance <node> <on|off>',
            'create' => 'Create a game node: nodes create <name> --location-id=N|--location="Name" [--fqdn=host] [--scheme=http|https] [--daemon-port=8080] [--sftp-port=2022] [--public-ip-v4=] [--public-ip-v6=] [--json]',
        ];
    }

    private static function list(Arguments $args): void
    {
        $rows = array_map(NodeFleet::describe(...), NodeFleet::all($args->get('type'), $args->get('search') ?? ''));
        if ($args->has('json')) {
            Output::json($rows);
        } elseif ($rows === []) {
            Output::line('No nodes found.');
        } else {
            Output::table(self::COLUMNS, array_map(
                static fn (array $row): array => array_map(static fn (string $column): mixed => $row[$column], self::COLUMNS),
                $rows
            ));
        }
    }

    private static function show(Arguments $args): void
    {
        $node = NodeFleet::describe(NodeFleet::find($args->requirePositional(0, 'node')));
        $args->has('json') ? Output::json($node) : Output::details($node);
    }

    private static function health(Arguments $args): void
    {
        $single = $args->positional(0) !== null;
        $reports = array_map(
            NodeFleet::health(...),
            $single ? [NodeFleet::find($args->requirePositional(0, 'node'))] : NodeFleet::all($args->get('type'))
        );
        if ($args->has('json')) {
            Output::json($single ? $reports[0] : $reports);
        } elseif ($reports === []) {
            Output::line('No nodes found.');
        } elseif ($single) {
            Output::details(array_diff_key($reports[0], ['checks' => true]));
            if ($reports[0]['checks'] !== []) {
                Output::line();
                Output::table(['check', 'status', 'message'], array_map(array_values(...), $reports[0]['checks']));
            }
        } else {
            Output::table(['id', 'name', 'status', 'version', 'ms', 'details'], array_map(static fn (array $report): array => [
                $report['id'], $report['name'], $report['status'], $report['version'], $report['latency_ms'], self::summary($report),
            ], $reports));
        }
        if (array_intersect(array_column($reports, 'status'), NodeFleet::DOWN) !== []) {
            exit(1);
        }
    }

    /** @param array{error: string|null, checks: list<array{name: string, status: string, message: string|null}>} $report */
    private static function summary(array $report): string
    {
        $failing = array_column(array_filter($report['checks'], static fn (array $check): bool => $check['status'] !== 'ok'), 'name');

        return $report['error'] ?? ($failing === [] ? '' : 'Failing: ' . implode(', ', $failing));
    }

    private static function logs(Arguments $args): void
    {
        $node = NodeFleet::find($args->requirePositional(0, 'node'));
        $lines = $args->int('lines', 100, 1, 500);
        $files = NodeFleet::logFiles($node);
        $file = $args->get('file') ?? (count($files) === 1 ? $files[0] : null);
        if ($file !== null && !in_array($file, $files, true)) {
            throw new CliException("No log file \"$file\" on this node" . ($files === [] ? '' : '. Available: ' . implode(', ', $files)));
        }
        if ($file === null && $files !== []) {
            Output::line('Choose one with --file:');
            Output::log($files);

            return;
        }
        Output::log(NodeFleet::logs($node, $file, $lines));
    }

    /**
     * Create a game (AegisOneWings) node with fresh daemon credentials.
     * Used by the installer local node initializer; --json prints the
     * decrypted token_id/token so the caller can build wings join-data.
     * Local CLI only: creating nodes over HTTP still needs an admin session.
     */
    private static function create(Arguments $args): void
    {
        $name = trim($args->rest(0));
        if ($name === '' || mb_strlen($name) > 100) {
            throw new CliException('The node name must be 1 to 100 characters');
        }

        $locationId = self::resolveLocationId($args);

        $fqdn = trim((string) ($args->get('fqdn') ?? 'localhost'));
        if (str_contains($fqdn, '://')) {
            $fqdn = trim((string) parse_url($fqdn, PHP_URL_HOST));
        }
        $fqdn = trim(rtrim($fqdn, '/'));
        // Stored unbracketed; WingsUrlHelper brackets IPv6 literals for URLs.
        if (str_starts_with($fqdn, '[') && str_ends_with($fqdn, ']')) {
            $fqdn = substr($fqdn, 1, -1);
        }
        if ($fqdn === '' || mb_strlen($fqdn) > 255 || preg_match('/\s/', $fqdn) === 1) {
            throw new CliException('Invalid --fqdn (use a hostname, localhost, IPv4 or IPv6 address)');
        }
        if (Node::getNodeByFqdn($fqdn) !== null) {
            throw new CliException("A node with fqdn \"$fqdn\" already exists");
        }

        $scheme = strtolower(trim((string) ($args->get('scheme') ?? 'https')));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new CliException('--scheme must be http or https');
        }

        $caps = DaemonCapabilities::forType(DaemonCapabilities::TYPE_AEGISONEWINGS);
        $data = [
            'name' => $name,
            'fqdn' => $fqdn,
            'location_id' => $locationId,
            'scheme' => $scheme,
            'daemonListen' => $args->int('daemon-port', 8080, 1, 65535),
            'daemonSFTP' => $args->int('sftp-port', 2022, 1, 65535),
            'daemon_type' => DaemonCapabilities::TYPE_AEGISONEWINGS,
            'daemonBase' => trim((string) ($args->get('daemon-base') ?: $caps->defaults()['daemon_base'])),
            'uuid' => Node::generateUuid(),
            'daemon_token_id' => Node::generateDaemonTokenId(),
            'daemon_token' => Node::generateDaemonToken(),
            'behind_proxy' => $args->has('behind-proxy') ? 1 : 0,
        ];
        foreach (['public-ip-v4' => 'public_ip_v4', 'public-ip-v6' => 'public_ip_v6', 'description' => 'description'] as $option => $field) {
            $value = $args->get($option);
            if ($value !== null && trim($value) !== '') {
                $data[$field] = trim($value);
            }
        }

        $errors = Node::validateNodeData($data, ['name', 'fqdn', 'location_id']);
        if ($errors !== []) {
            throw new CliException(implode('; ', $errors));
        }

        $id = Node::createNode($data);
        if (!$id) {
            throw new CliException('Failed to create the node');
        }
        $node = Node::getNodeById($id);
        Events::emit(NodesEvent::onNodeCreated(), ['node' => $node, 'created_by' => null]);

        $subset = [
            'id' => (int) ($node['id'] ?? $id),
            'uuid' => $node['uuid'] ?? $data['uuid'],
            'name' => $node['name'] ?? $name,
            'fqdn' => $node['fqdn'] ?? $fqdn,
            'scheme' => $node['scheme'] ?? $scheme,
            'daemonListen' => (int) ($node['daemonListen'] ?? $data['daemonListen']),
            'daemonSFTP' => (int) ($node['daemonSFTP'] ?? $data['daemonSFTP']),
            'daemonBase' => $node['daemonBase'] ?? $data['daemonBase'],
            'location_id' => (int) ($node['location_id'] ?? $locationId),
            'daemon_token_id' => $node['daemon_token_id'] ?? $data['daemon_token_id'],
            'daemon_token' => $node['daemon_token'] ?? $data['daemon_token'],
        ];
        if ($args->has('json')) {
            Output::json(['node' => $subset]);
            return;
        }
        Output::success("Created node $name (id {$subset['id']}, {$subset['scheme']}://{$subset['fqdn']}:{$subset['daemonListen']})");
        Output::line('Run with --json to print the daemon credentials for wings join-data.');
    }

    private static function resolveLocationId(Arguments $args): int
    {
        if ($args->get('location-id') !== null) {
            $id = $args->int('location-id', 0, 1, 2147483647);
        } elseif (($locationName = trim((string) ($args->get('location') ?? ''))) !== '') {
            $id = 0;
            foreach (Location::getAll($locationName, 1000, 0, 'game') as $row) {
                if (strcasecmp((string) ($row['name'] ?? ''), $locationName) === 0) {
                    $id = (int) $row['id'];
                    break;
                }
            }
            if ($id === 0) {
                throw new CliException("No game location named \"$locationName\" (see: php cli locations list)");
            }
        } else {
            throw new CliException('--location-id or --location is required (see: php cli locations list)');
        }

        $location = Location::getById($id);
        if ($location === null) {
            throw new CliException("Location does not exist: $id");
        }
        if (($location['type'] ?? 'game') !== 'game') {
            throw new CliException('Location must be a game server location');
        }

        return $id;
    }

    private static function maintenance(Arguments $args): void
    {
        $node = NodeFleet::find($args->requirePositional(0, 'node'));
        $state = $args->requirePositional(1, 'on|off');
        if (!in_array($state, ['on', 'off'], true)) {
            throw new CliException('Use "on" or "off"');
        }
        NodeFleet::setMaintenance($node, $state === 'on');
        Output::success("Maintenance mode is $state for {$node['node']['name']}");
    }
}
