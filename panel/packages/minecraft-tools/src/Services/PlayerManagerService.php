<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Support\NbtDocument;
use AegisOneExtensions\MinecraftTools\Support\PlayerItem;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;
use AegisOneExtensions\MinecraftTools\Support\UrlPolicy;

/** Player lists, console-only online actions, and backed-up offline NBT editing. */
final class PlayerManagerService implements TaskHandler
{
    private const string BACKUPS = '/minecraft-tools/backups';
    private const string TEMP = '/minecraft-tools/incoming';

    public function __construct(private readonly MinecraftTaskService $tasks) {}

    /** @return array<string, mixed> */
    public function list(Server $server): array
    {
        $state = $this->state($server);
        $running = $state === 'running';
        $offline = in_array($state, ['offline', 'stopped'], true);
        $online = $running ? $this->onlineFromLogs(Daemon::server($server)->logs(100)) : ['known' => $offline, 'players' => [], 'count' => 0, 'peak' => 0];
        $records = $this->records($server);
        $banned = $this->configUuids($server, 'banned-players.json');
        $whitelisted = $this->configUuids($server, 'whitelist.json');
        $operators = $this->configUuids($server, 'ops.json');
        foreach ($records as &$record) {
            $record['online'] = $online['known'] ? in_array($record['name'], $online['players'], true) : null;
            $record['banned'] = in_array($record['uuid'], $banned, true);
            $record['whitelisted'] = in_array($record['uuid'], $whitelisted, true);
            $record['op'] = in_array($record['uuid'], $operators, true);
        }
        unset($record);

        return [
            'players' => $records,
            'online' => $online['players'],
            'online_count' => $online['count'],
            'online_known' => $online['known'],
            'peak_count' => max($online['peak'] ?? 0, $online['count'] ?? 0),
            'message' => $online['known'] ? null : ($running
                ? 'The server is running but no current list response was found. Use Refresh online list and wait for the console response.'
                : 'The current server state or online list could not be confirmed.'),
        ];
    }

    /** @return array<string, mixed> */
    public function refreshOnline(Server $server, ?User $actor = null): array
    {
        $this->assertRunning($server);
        Daemon::server($server)->commands('list');
        $this->log($server, 'online_refresh', ['actor' => $actor?->id], $actor);

        return ['known' => false, 'message' => 'The list command was sent. Poll Players again after the console responds.'];
    }

    /** @return array<string, mixed> */
    public function view(Server $server, string $player): array
    {
        if ($this->isRunning($server)) {
            return [
                'offline_edit_available' => false,
                'message' => 'Online player data is available only through console commands. Stop the server before viewing or editing playerdata NBT.',
            ];
        }
        $this->assertOffline($server);
        $record = $this->resolvePlayer($server, $player);
        $document = NbtDocument::parse(ServerFiles::for($server)->read($record['path'], 64 * 1024 * 1024));
        $base = $this->basePath($document);
        $inventory = $this->items($document, $base, 'inventory');
        $ender = $this->items($document, $base, 'ender_chest');

        return [
            'offline_edit_available' => true,
            'player' => $record,
            'inventory' => array_map(PlayerItem::summary(...), $inventory),
            'ender_chest' => array_map(PlayerItem::summary(...), $ender),
            'health' => $this->number($document, [...$base, 'Health']),
            'hunger' => $this->number($document, [...$base, 'foodLevel']),
            'saturation' => $this->number($document, [...$base, 'foodSaturationLevel']),
            'xp' => [
                'level' => $this->number($document, [...$base, 'XpLevel']),
                'progress' => $this->number($document, [...$base, 'XpP']),
                'total' => $this->number($document, [...$base, 'XpTotal']),
            ],
            'stats' => NbtDocument::export($document->get([...$base, 'Stats']) ?? NbtDocument::node(NbtDocument::COMPOUND, [])),
            'advancements' => NbtDocument::export($document->get([...$base, 'advancements']) ?? NbtDocument::node(NbtDocument::COMPOUND, [])),
            'unknown_data_preserved' => true,
        ];
    }

    /** @return array<string, mixed> */
    public function skin(string $player): array
    {
        $uuid = $this->uuid($player);
        try {
            $response = Http::timeout(10)->get('https://sessionserver.mojang.com/session/minecraft/profile/'.$uuid);
            if (! $response->successful()) {
                throw new InvalidArgumentException('Mojang did not return a profile for this UUID.');
            }
            $profile = $response->json();
            $encoded = null;
            foreach ($profile['properties'] ?? [] as $property) {
                if (($property['name'] ?? null) === 'textures' && is_string($property['value'] ?? null)) {
                    $encoded = $property['value'];
                    break;
                }
            }
            if ($encoded === null) {
                throw new InvalidArgumentException('The profile has no texture property.');
            }
            $textures = json_decode(base64_decode($encoded, true) ?: '', true);
            if (! is_array($textures)) {
                throw new InvalidArgumentException('The profile texture data is invalid.');
            }
            $result = ['uuid' => $uuid, 'name' => $profile['name'] ?? null, 'skin_url' => null, 'cape_url' => null, 'model' => 'default'];
            foreach ($textures['textures'] ?? [] as $type => $texture) {
                $url = is_array($texture) ? ($texture['url'] ?? null) : null;
                if (! is_string($url)) {
                    continue;
                }
                UrlPolicy::assertHttps($url, ['textures.minecraft.net'], true);
                if ($type === 'SKIN') {
                    $result['skin_url'] = $url;
                    $result['model'] = ($texture['metadata'] ?? [])['model'] ?? 'default';
                } elseif ($type === 'CAPE') {
                    $result['cape_url'] = $url;
                }
            }
            if ($result['skin_url'] === null) {
                throw new InvalidArgumentException('The profile has no skin texture.');
            }

            return $result;
        } catch (InvalidArgumentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new InvalidArgumentException('The official skin service could not be reached; try again later.');
        }
    }

    /** Execute a fixed online console action; arbitrary console input is not accepted. */
    public function command(Server $server, array $input, ?User $actor = null): array
    {
        $this->assertRunning($server);
        $action = (string) ($input['action'] ?? '');
        $target = (string) ($input['target'] ?? '');
        $reason = trim((string) ($input['reason'] ?? $input['message'] ?? ''));
        if ($action !== 'list') {
            $this->safeText($target, 64);
        }
        if ($reason !== '') {
            $this->safeText($reason, 500);
        }
        if (in_array($action, ['ban_ip', 'unban_ip'], true) && filter_var($target, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException('A valid IP address is required for IP ban commands.');
        }
        if ($action === 'message' && $reason === '') {
            throw new InvalidArgumentException('A message is required.');
        }
        $command = match ($action) {
            'list' => 'list',
            'op' => 'op '.$target,
            'deop' => 'deop '.$target,
            'whitelist' => 'whitelist add '.$target,
            'unwhitelist' => 'whitelist remove '.$target,
            'kick' => 'kick '.$target.($reason !== '' ? ' '. $reason : ''),
            'ban' => 'ban '.$target.($reason !== '' ? ' '. $reason : ''),
            'unban' => 'pardon '.$target,
            'ban_ip' => 'ban-ip '.$target.($reason !== '' ? ' '. $reason : ''),
            'unban_ip' => 'pardon-ip '.$target,
            'message' => 'tell '.$target.' '.$reason,
            'teleport' => 'tp '.$target.' '.(string) ($input['destination'] ?? ''),
            'gamemode' => 'gamemode '.(string) ($input['mode'] ?? 'survival').' '.$target,
            'kill' => 'kill '.$target,
            'effects' => 'effect give '.$target.' '.(string) ($input['effect'] ?? '').' '.(int) ($input['duration'] ?? 60).' '.(int) ($input['amplifier'] ?? 0),
            default => throw new InvalidArgumentException('Unknown online player action.'),
        };
        if ($action === 'teleport') {
            $this->safeText((string) ($input['destination'] ?? ''), 256);
            if (trim((string) ($input['destination'] ?? '')) === '') {
                throw new InvalidArgumentException('A teleport destination is required.');
            }
        }
        if ($action === 'gamemode') {
            $mode = (string) ($input['mode'] ?? 'survival');
            if (! in_array($mode, ['survival', 'creative', 'adventure', 'spectator'], true)) {
                throw new InvalidArgumentException('Invalid gamemode.');
            }
        }
        if ($action === 'effects') {
            $this->safeText((string) ($input['effect'] ?? ''), 64);
            if ((int) ($input['duration'] ?? 60) < 1 || (int) ($input['duration'] ?? 60) > 1000000 || (int) ($input['amplifier'] ?? 0) < 0 || (int) ($input['amplifier'] ?? 0) > 255) {
                throw new InvalidArgumentException('Effect duration or amplifier is outside the supported range.');
            }
        }
        Daemon::server($server)->commands($command);
        $this->log($server, 'online_'.$action, ['target' => $target, 'command' => $command], $actor);

        return ['command' => $command, 'sent' => true];
    }

    /** @return array<string, mixed> */
    public function start(Server $server, array $input, ?User $actor = null): MinecraftTask
    {
        $this->assertOffline($server);
        $action = (string) ($input['action'] ?? '');
        if (! in_array($action, ['op', 'deop', 'whitelist', 'unwhitelist', 'ban', 'unban', 'ban_ip', 'unban_ip', 'give', 'remove', 'move', 'edit', 'stats', 'advancements', 'wipe'], true)) {
            throw new InvalidArgumentException('Unknown offline player action. Online actions use the console endpoint.');
        }
        $payload = ['action' => $action];
        if ($action === 'ban_ip' || $action === 'unban_ip') {
            $ip = (string) ($input['ip'] ?? $input['target'] ?? '');
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                throw new InvalidArgumentException('A valid IP address is required for IP ban actions.');
            }
            $payload['ip'] = $ip;
        } else {
            $configurationAction = in_array($action, ['op', 'deop', 'whitelist', 'unwhitelist', 'ban', 'unban'], true);
            $record = $this->resolvePlayer(
                $server,
                (string) ($input['player'] ?? $input['target'] ?? ''),
                $configurationAction,
            );
            $payload += ['uuid' => $record['uuid'], 'name' => $record['name'], 'path' => $record['path']];
        }
        foreach (['container', 'item', 'options', 'stats', 'advancements'] as $key) {
            if (isset($input[$key])) {
                if (! is_array($input[$key])) {
                    throw new InvalidArgumentException($key.' must be an object or list.');
                }
                $payload[$key] = $input[$key];
            }
        }
        foreach (['slot', 'to_slot', 'from_slot', 'to_container', 'reason'] as $key) {
            if (isset($input[$key])) {
                if (! is_scalar($input[$key])) {
                    throw new InvalidArgumentException($key.' must be a scalar value.');
                }
                $payload[$key] = (string) $input[$key];
            }
        }
        if ($action === 'wipe') {
            $confirmation = (string) ($input['confirmation'] ?? '');
            if (! hash_equals('WIPE '.$payload['uuid'], $confirmation)) {
                throw new InvalidArgumentException('Type WIPE followed by the player UUID to confirm data wipe.');
            }
            $payload['confirmation_verified'] = true;
        }
        $key = $action.':'.hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        return $this->tasks->start($server, 'player_manager', $payload, $actor, $key);
    }

    public function execute(MinecraftTask $task): void
    {
        if ($task->status !== MinecraftTask::RUNNING || ! $task->server instanceof Server) {
            return;
        }
        $server = $task->server;
        $this->assertOffline($server);
        $payload = $task->payload ?? [];
        $action = (string) ($payload['action'] ?? '');
        if (! in_array($action, ['op', 'deop', 'whitelist', 'unwhitelist', 'ban', 'unban', 'ban_ip', 'unban_ip', 'give', 'remove', 'move', 'edit', 'stats', 'advancements', 'wipe'], true)) {
            throw new InvalidArgumentException('The queued player action is invalid.');
        }
        if ($action === 'wipe' && ($payload['confirmation_verified'] ?? false) !== true) {
            throw new InvalidArgumentException('The queued player wipe was not confirmed.');
        }
        if (in_array($action, ['op', 'deop', 'whitelist', 'unwhitelist', 'ban', 'unban', 'ban_ip', 'unban_ip'], true)) {
            $this->changeConfig($task, $payload);
            $this->tasks->complete($task, ['action' => $action, 'backup' => $task->payload['backup_path'] ?? null], 'Offline player list updated; any rollback archive is retained.');

            return;
        }
        $record = $this->resolvePlayer($server, $payload['uuid'] ?? $payload['name'] ?? '');
        $backup = $this->backupPaths($task, [$record['path']]);
        $this->tasks->updatePayload($task, ['backup_path' => $backup]);
        if ($action === 'wipe') {
            ServerFiles::for($server)->delete($record['path'], $task->requestedBy);
            $this->tasks->complete($task, ['uuid' => $record['uuid'], 'backup' => $backup], 'Player data wiped; backup retained.');

            return;
        }
        $this->editPlayer($task, $record, $payload, $action);
        $this->tasks->complete($task, ['uuid' => $record['uuid'], 'backup' => $backup], 'Offline player NBT updated; unknown tags were preserved.');
    }

    public function reconcile(MinecraftTask $task): void
    {
        // Offline NBT jobs are short queue jobs and do not use Wings pull polling.
    }

    private function editPlayer(MinecraftTask $task, array $record, array $payload, string $action): void
    {
        $server = $task->server;
        $files = ServerFiles::for($server);
        $document = NbtDocument::parse($files->read($record['path'], 64 * 1024 * 1024));
        $base = $this->basePath($document);
        switch ($action) {
            case 'give':
                $this->give($document, $base, $payload);
                break;
            case 'remove':
                $this->remove($document, $base, $payload);
                break;
            case 'move':
                $this->move($document, $base, $payload);
                break;
            case 'edit':
                $this->edit($document, $base, $payload);
                break;
            case 'stats':
                $this->editStats($document, $base, $payload['stats'] ?? []);
                break;
            case 'advancements':
                $this->editAdvancements($document, $base, $payload['advancements'] ?? []);
                break;
            default:
                throw new InvalidArgumentException('Unknown offline NBT action.');
        }
        $encoded = $document->encode();
        // Parse the encoded result before touching the original file.
        NbtDocument::parse($encoded);
        $this->assertOffline($server);
        $this->writeAtomic($task, $record['path'], $encoded);
    }

    private function give(NbtDocument $document, array $base, array $payload): void
    {
        $container = (string) ($payload['container'] ?? 'inventory');
        $this->assertContainer($container);
        $data = $payload['item'] ?? null;
        if (! is_array($data) || ! is_string($data['id'] ?? null)) {
            throw new InvalidArgumentException('Give requires an item id and count.');
        }
        $options = $payload['options'] ?? $data;
        if (! is_array($options)) {
            throw new InvalidArgumentException('Item options must be an object.');
        }
        $requestedSlot = isset($payload['slot'])
            ? $this->slotValue($payload['slot'])
            : (isset($data['slot']) ? $this->slotValue($data['slot']) : -1);
        $items = $this->itemNodes($document, $base, $container);
        $used = array_map(function (array $item): int {
            $slot = $item['value']['Slot'] ?? $item['value']['slot'] ?? null;
            if (is_array($slot)) {
                $slot = NbtDocument::scalar($slot);
            }

            if ($slot === null) {
                return -1;
            }
            $slot = is_array($slot) ? NbtDocument::scalar($slot) : $slot;

            return $this->slotValue($slot);
        }, $items);
        $limit = $container === 'ender_chest' ? 27 : 36;
        if ($requestedSlot < 0) {
            for ($slot = 0; $slot < $limit; $slot++) {
                if (! in_array($slot, $used, true)) {
                    $requestedSlot = $slot;
                    break;
                }
            }
        }
        $this->assertContainerSlot($container, $requestedSlot);
        $count = $data['count'] ?? 1;
        if ((! is_int($count) && ! (is_string($count) && preg_match('/^\d+$/D', $count)))
            || (int) $count < 1 || (int) $count > 99) {
            throw new InvalidArgumentException('Item count must be between 1 and 99.');
        }
        $count = (int) $count;
        $options['slot'] = $requestedSlot;
        $existingIndex = $this->itemIndex($items, $requestedSlot, true);
        if ($existingIndex !== null) {
            $item = $items[$existingIndex];
            $currentNode = $item['value']['Count'] ?? $item['value']['count'] ?? null;
            $currentValue = is_array($currentNode) ? NbtDocument::scalar($currentNode) : ($currentNode ?? 1);
            if ((! is_int($currentValue) && ! is_float($currentValue) && ! (is_string($currentValue) && preg_match('/^\d+$/D', $currentValue) === 1))
                || ! is_finite((float) $currentValue) || floor((float) $currentValue) !== (float) $currentValue) {
                throw new InvalidArgumentException('The existing item count is not a whole number.');
            }
            $current = (int) $currentValue;
            if ($current < 0 || $current + $count > 99) {
                throw new InvalidArgumentException('The item stack would exceed the supported count; choose another slot.');
            }
            PlayerItem::apply($item, [...$options, 'count' => $current + $count]);
            $items[$existingIndex] = $item;
        } else {
            $items[] = PlayerItem::create($data['id'], $count, $requestedSlot, $options);
        }
        $this->putItems($document, $base, $container, $items);
    }

    private function remove(NbtDocument $document, array $base, array $payload): void
    {
        $container = (string) ($payload['container'] ?? 'inventory');
        $this->assertContainer($container);
        $slot = isset($payload['slot']) ? $this->slotValue($payload['slot']) : null;
        if ($slot !== null) {
            $this->assertContainerSlot($container, $slot);
        }
        $items = $this->itemNodes($document, $base, $container);
        $index = $this->itemIndex($items, $slot, $slot !== null);
        if ($index === null) {
            throw new InvalidArgumentException('The requested inventory item does not exist.');
        }
        unset($items[$index]);
        $this->putItems($document, $base, $container, array_values($items));
    }

    private function move(NbtDocument $document, array $base, array $payload): void
    {
        $fromContainer = (string) ($payload['container'] ?? 'inventory');
        $toContainer = (string) ($payload['to_container'] ?? $fromContainer);
        $this->assertContainer($fromContainer);
        $this->assertContainer($toContainer);
        $from = $this->itemNodes($document, $base, $fromContainer);
        $to = $fromContainer === $toContainer ? $from : $this->itemNodes($document, $base, $toContainer);
        $hasFromSlot = isset($payload['from_slot']) || isset($payload['slot']);
        $fromSlot = isset($payload['from_slot'])
            ? $this->slotValue($payload['from_slot'])
            : (isset($payload['slot']) ? $this->slotValue($payload['slot']) : null);
        $toSlot = isset($payload['to_slot']) ? $this->slotValue($payload['to_slot']) : null;
        if (! $hasFromSlot || $fromSlot === null || $toSlot === null) {
            throw new InvalidArgumentException('Move requires source and destination slots.');
        }
        $this->assertContainerSlot($fromContainer, $fromSlot);
        $this->assertContainerSlot($toContainer, $toSlot);
        $fromIndex = $this->itemIndex($from, $fromSlot, true);
        if ($fromIndex === null) {
            throw new InvalidArgumentException('The source inventory item does not exist.');
        }
        $toIndex = $this->itemIndex($to, $toSlot, true);
        $moving = $from[$fromIndex];
        $movingSlot = $moving['value']['Slot'] ?? $moving['value']['slot'] ?? $fromSlot;
        $movingSlot = is_array($movingSlot) ? NbtDocument::scalar($movingSlot) : $movingSlot;
        $fromSlot = $this->slotValue($movingSlot);
        if ($fromContainer === $toContainer && $fromIndex === $toIndex) {
            return;
        }
        $movingIsModern = NbtDocument::getNode($moving, ['components']) !== null;
        NbtDocument::put($moving, $movingIsModern ? ['slot'] : ['Slot'], NbtDocument::BYTE, $toSlot);
        if ($fromContainer === $toContainer) {
            $destination = $toIndex !== null ? $from[$toIndex] : null;
            unset($from[$fromIndex]);
            if ($toIndex !== null) {
                unset($from[$toIndex]);
                if ($destination !== null) {
                    $destinationIsModern = NbtDocument::getNode($destination, ['components']) !== null;
                    NbtDocument::put($destination, $destinationIsModern ? ['slot'] : ['Slot'], NbtDocument::BYTE, $fromSlot);
                    $from[] = $destination;
                }
            }
            $from[] = $moving;
            $this->putItems($document, $base, $fromContainer, array_values($from));
        } else {
            unset($from[$fromIndex]);
            if ($toIndex !== null) {
                $old = $to[$toIndex];
                $oldIsModern = NbtDocument::getNode($old, ['components']) !== null;
                NbtDocument::put($old, $oldIsModern ? ['slot'] : ['Slot'], NbtDocument::BYTE, $fromSlot);
                unset($to[$toIndex]);
                $from[] = $old;
            }
            $to[] = $moving;
            $this->putItems($document, $base, $fromContainer, array_values($from));
            $this->putItems($document, $base, $toContainer, array_values($to));
        }
    }

    private function edit(NbtDocument $document, array $base, array $payload): void
    {
        $container = (string) ($payload['container'] ?? 'inventory');
        $this->assertContainer($container);
        $slot = isset($payload['slot']) ? $this->slotValue($payload['slot']) : null;
        if ($slot !== null) {
            $this->assertContainerSlot($container, $slot);
        }
        $items = $this->itemNodes($document, $base, $container);
        $index = $this->itemIndex($items, $slot, $slot !== null);
        if ($index === null) {
            throw new InvalidArgumentException('The requested inventory item does not exist.');
        }
        $options = $payload['options'] ?? $payload['item'] ?? [];
        if (! is_array($options)) {
            throw new InvalidArgumentException('Item edit options must be an object.');
        }
        PlayerItem::apply($items[$index], $options);
        $this->putItems($document, $base, $container, $items);
    }

    private function editStats(NbtDocument $document, array $base, array $stats): void
    {
        $fields = [
            'health' => ['Health', NbtDocument::FLOAT],
            'hunger' => ['foodLevel', NbtDocument::INT],
            'saturation' => ['foodSaturationLevel', NbtDocument::FLOAT],
            'xp_level' => ['XpLevel', NbtDocument::INT],
            'xp_progress' => ['XpP', NbtDocument::FLOAT],
            'xp_total' => ['XpTotal', NbtDocument::INT],
        ];
        $changed = false;
        foreach ($fields as $key => [$name, $type]) {
            if (! array_key_exists($key, $stats)) {
                continue;
            }
            $value = $stats[$key];
            if (! is_numeric($value) || ! is_finite((float) $value)) {
                throw new InvalidArgumentException('Player stat values must be finite numbers.');
            }
            if ($type === NbtDocument::FLOAT) {
                $value = (float) $value;
                if ($key === 'health' && ($value < 0 || $value > 1024)) {
                    throw new InvalidArgumentException('Health is outside the supported range.');
                }
                if (in_array($key, ['saturation', 'xp_progress'], true) && ($value < 0 || $value > 1024)) {
                    throw new InvalidArgumentException('This player stat is outside the supported range.');
                }
            } else {
                if ((float) $value !== floor((float) $value) || (float) $value > 2147483647) {
                    throw new InvalidArgumentException('Player integer stats must be whole numbers.');
                }
                $value = (int) $value;
                if ($value < 0) {
                    throw new InvalidArgumentException('Player stats cannot be negative.');
                }
            }
            $document->set([...$base, $name], $type, $value);
            $changed = true;
        }
        if (! $changed) {
            throw new InvalidArgumentException('No supported player stats were supplied.');
        }
    }

    private function editAdvancements(NbtDocument $document, array $base, array $advancements): void
    {
        foreach ($advancements as $name => $done) {
            if (! is_string($name) || ! preg_match('/^[A-Za-z0-9_.-]+:[A-Za-z0-9_.-]+$/D', $name)) {
                throw new InvalidArgumentException('Invalid advancement id.');
            }
            if (! is_bool($done)) {
                throw new InvalidArgumentException('Advancement values must be boolean.');
            }
            if ($done) {
                $document->set([...$base, 'advancements', $name], NbtDocument::BYTE, 1);
            } else {
                $document->remove([...$base, 'advancements', $name]);
            }
        }
        if ($advancements === []) {
            throw new InvalidArgumentException('No advancement changes were supplied.');
        }
    }

    private function changeConfig(MinecraftTask $task, array $payload): void
    {
        $server = $task->server;
        $action = (string) $payload['action'];
        $isIp = in_array($action, ['ban_ip', 'unban_ip'], true);
        $file = match (true) {
            $isIp => '/banned-ips.json',
            in_array($action, ['ban', 'unban'], true) => '/banned-players.json',
            in_array($action, ['whitelist', 'unwhitelist'], true) => '/whitelist.json',
            default => '/ops.json',
        };
        $backup = $this->backupPaths($task, [$file]);
        if ($backup !== null) {
            $this->tasks->updatePayload($task, ['backup_path' => $backup]);
        }
        $rows = $this->readJson($server, $file);
        $match = function (array $row) use ($payload, $isIp): bool {
            if ($isIp) {
                return ($row['ip'] ?? null) === $payload['ip'];
            }

            if (is_string($row['uuid'] ?? null) && is_string($payload['uuid'] ?? null)) {
                try {
                    if ($this->uuid($row['uuid']) === $this->uuid($payload['uuid'])) {
                        return true;
                    }
                } catch (InvalidArgumentException) {
                    // A malformed existing row must not match a valid target.
                }
            }

            return ($row['name'] ?? null) === ($payload['name'] ?? null);
        };
        $exists = false;
        foreach ($rows as $row) {
            $exists = $exists || $match($row);
        }
        $remove = in_array($action, ['deop', 'unwhitelist', 'unban', 'unban_ip'], true);
        if ($remove) {
            $rows = array_values(array_filter($rows, fn (array $row): bool => ! $match($row)));
        } elseif (! $exists) {
            if ($isIp) {
                $rows[] = ['ip' => $payload['ip'], 'created' => now()->toISOString(), 'source' => 'Minecraft Tools', 'expires' => 'forever', 'reason' => (string) ($payload['reason'] ?? 'Banned by administrator')];
            } else {
                $rows[] = ['uuid' => $payload['uuid'], 'name' => $payload['name'], ...(in_array($action, ['ban'], true) ? ['created' => now()->toISOString(), 'source' => 'Minecraft Tools', 'expires' => 'forever', 'reason' => (string) ($payload['reason'] ?? 'Banned by administrator')] : [])];
            }
        }
        $this->writeAtomic($task, $file, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }

    /** @return list<array> */
    private function itemNodes(NbtDocument $document, array $base, string $container): array
    {
        $this->assertContainer($container);
        $key = $container === 'ender_chest' ? 'EnderItems' : 'Inventory';
        $list = $document->get([...$base, $key]);
        if ($list === null) {
            return [];
        }
        $items = $list['value']['items'] ?? null;
        if (($list['type'] ?? null) !== NbtDocument::LIST || ! is_array($items)
            || ($items !== [] && ($list['value']['item_type'] ?? null) !== NbtDocument::COMPOUND)) {
            throw new InvalidArgumentException('Player inventory NBT has an invalid item list.');
        }
        foreach ($items as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== NbtDocument::COMPOUND) {
                throw new InvalidArgumentException('Player inventory NBT contains a non-compound item; no edit was made.');
            }
        }

        return array_values($items);
    }

    private function putItems(NbtDocument $document, array $base, string $container, array $items): void
    {
        $key = $container === 'ender_chest' ? 'EnderItems' : 'Inventory';
        foreach ($items as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== NbtDocument::COMPOUND) {
                throw new InvalidArgumentException('Refusing to write an invalid player inventory item.');
            }
        }
        $document->set([...$base, $key], NbtDocument::LIST, ['item_type' => NbtDocument::COMPOUND, 'items' => array_values($items)]);
    }

    private function itemIndex(array $items, ?int $slot, bool $bySlot): ?int
    {
        if (! $bySlot || $slot === null) {
            return $slot === null ? (array_key_exists(0, $items) ? 0 : null) : (array_key_exists($slot, $items) ? $slot : null);
        }
        foreach ($items as $index => $item) {
            $itemSlot = $item['value']['Slot'] ?? $item['value']['slot'] ?? null;
            $itemSlot = is_array($itemSlot) ? NbtDocument::scalar($itemSlot) : $itemSlot;
            if ((int) $itemSlot === $slot) {
                return $index;
            }
        }

        return null;
    }

    private function basePath(NbtDocument $document): array
    {
        $root = $document->root();

        return isset($root['value']['Data']) && ($root['value']['Data']['type'] ?? null) === NbtDocument::COMPOUND ? ['Data'] : [];
    }

    private function number(NbtDocument $document, array $path): float|int|null
    {
        $node = $document->get($path);
        if ($node === null) {
            return null;
        }
        $value = NbtDocument::scalar($node);

        return is_numeric($value) ? $value + 0 : null;
    }

    private function backupPaths(MinecraftTask $task, array $paths): ?string
    {
        $files = ServerFiles::for($task->server);
        $paths = array_values(array_filter($paths, fn (string $path): bool => $files->exists($path)));
        if ($paths === []) {
            return null;
        }
        $archive = $files->compress($paths, $task->requestedBy);
        $files->ensureDirectory(self::BACKUPS, $task->requestedBy);
        $name = 'player-'.$task->id.'-'.now()->format('Ymd-His').'.tar.gz';
        $destination = ServerPath::join(self::BACKUPS, $name);
        $files->rename('/'.ServerPath::name((string) $archive['name']), $destination, $task->requestedBy);

        return $destination;
    }

    private function writeAtomic(MinecraftTask $task, string $path, string $contents): void
    {
        $files = ServerFiles::for($task->server);
        $suffix = bin2hex(random_bytes(6));
        $temporary = ServerPath::join(self::TEMP.'/'.$task->uuid, basename($path).'.'.$suffix.'.tmp');
        $quarantine = ServerPath::join(self::TEMP.'/'.$task->uuid, basename($path).'.'.$suffix.'.original');
        $files->ensureDirectory(dirname($temporary), $task->requestedBy);
        if ($files->exists($quarantine)) {
            throw new InvalidArgumentException('A temporary player-data quarantine already exists.');
        }
        $files->write($temporary, $contents, $task->requestedBy);
        $this->assertOffline($task->server);
        $hadOriginal = $files->exists($path);
        if ($hadOriginal) {
            $original = $files->find($path);
            if ($original === null || ! ($original['file'] ?? false) || ($original['symlink'] ?? false)) {
                throw new InvalidArgumentException('The original player file is not a regular file.');
            }
        }

        $failure = null;
        try {
            if ($hadOriginal) {
                $files->rename($path, $quarantine, $task->requestedBy);
            }
            $files->rename($temporary, $path, $task->requestedBy);
        } catch (Throwable $exception) {
            $failure = $exception;
        }
        if ($failure !== null) {
            $errors = [];
            $originalMoved = $hadOriginal && $files->exists($quarantine);
            // If Wings returned an error after a successful rename, reconcile
            // from the filesystem rather than trusting the local flag.
            if (($originalMoved || ! $hadOriginal) && $files->exists($path) && ! $files->exists($temporary)) {
                try { $files->rename($path, $temporary, $task->requestedBy); } catch (Throwable) { $errors[] = $path; }
            }
            if ($originalMoved && $files->exists($quarantine)) {
                if ($files->exists($path)) {
                    $errors[] = $path;
                } else {
                    try { $files->rename($quarantine, $path, $task->requestedBy); } catch (Throwable) { $errors[] = $quarantine; }
                }
            }
            if ($files->exists($temporary)) {
                try { $files->delete($temporary, $task->requestedBy); } catch (Throwable) { $errors[] = $temporary; }
            }
            if ($errors !== []) {
                throw new \RuntimeException('The player file update failed and automatic rollback was incomplete. Inspect the extension incoming directory and retained rollback archive.', 0, $failure);
            }
            throw $failure;
        }

        if ($hadOriginal && $files->exists($quarantine)) {
            try { $files->delete($quarantine, $task->requestedBy); } catch (Throwable) { }
        }
        if ($files->exists($temporary)) {
            try { $files->delete($temporary, $task->requestedBy); } catch (Throwable) { }
        }
    }

    /** @return array{uuid:string,name:string,path:?string} */
    private function resolvePlayer(Server $server, string $player, bool $allowMissing = false): array
    {
        $player = trim($player);
        if ($player === '') {
            throw new InvalidArgumentException('A player name or UUID is required.');
        }
        foreach ($this->records($server) as $record) {
            if (strcasecmp($record['uuid'], $player) === 0 || strcasecmp($record['name'], $player) === 0 || strcasecmp(str_replace('-', '', $record['uuid']), str_replace('-', '', $player)) === 0) {
                return $record;
            }
        }
        if (preg_match('/^[A-Fa-f0-9-]{32,36}$/D', $player) === 1) {
            $uuid = $this->uuid($player);
            foreach (['/playerdata/'.$uuid.'.dat', '/players/'.$uuid.'.dat'] as $path) {
                $entry = ServerFiles::for($server)->find($path);
                if ($entry !== null && ($entry['file'] ?? false) && ! ($entry['symlink'] ?? false)) {
                    return ['uuid' => $uuid, 'name' => $uuid, 'path' => $path];
                }
            }
            if ($allowMissing) {
                return ['uuid' => $uuid, 'name' => $uuid, 'path' => null];
            }
        }
        throw new InvalidArgumentException('The player was not found in usercache.json or playerdata.');
    }

    /** @return list<array{uuid:string,name:string,path:string}> */
    private function records(Server $server): array
    {
        $files = ServerFiles::for($server);
        $names = [];
        foreach ($this->readJson($server, '/usercache.json') as $row) {
            if (is_array($row) && is_string($row['uuid'] ?? null) && is_string($row['name'] ?? null)) {
                try {
                    $names[$this->uuid($row['uuid'])] = $row['name'];
                } catch (InvalidArgumentException) {
                    // Ignore malformed cache rows rather than issuing writes to them.
                }
            }
        }
        $uuidByName = [];
        foreach ($names as $uuid => $name) {
            $uuidByName[mb_strtolower($name)] = $uuid;
        }
        $records = [];
        foreach (['/playerdata', '/players'] as $directory) {
            try {
                $entries = $files->list($directory);
            } catch (Throwable) {
                continue;
            }
            foreach ($entries as $entry) {
                if (! ($entry['file'] ?? false) || ($entry['symlink'] ?? false) || ! str_ends_with((string) $entry['name'], '.dat')) {
                    continue;
                }
                $base = basename((string) $entry['name'], '.dat');
                $uuid = preg_match('/^[A-Fa-f0-9-]{32,36}$/D', $base) === 1
                    ? $this->uuid($base) : ($uuidByName[mb_strtolower($base)] ?? null);
                if ($uuid === null) {
                    continue;
                }
                $uuid = $this->uuid($uuid);
                $records[$uuid] = ['uuid' => $uuid, 'name' => $names[$uuid] ?? $base, 'path' => $entry['path']];
            }
        }
        ksort($records);

        return array_values($records);
    }

    /** @return list<string> */
    private function configUuids(Server $server, string $file): array
    {
        $result = [];
        foreach ($this->readJson($server, $file) as $row) {
            if (! is_string($row['uuid'] ?? null)) {
                continue;
            }
            try {
                $result[] = $this->uuid($row['uuid']);
            } catch (InvalidArgumentException) {
                // A malformed existing row must not make every player unreadable.
            }
        }

        return $result;
    }

    /** @return list<array> */
    private function readJson(Server $server, string $path): array
    {
        $files = ServerFiles::for($server);
        if (! $files->exists($path)) {
            return [];
        }
        $data = json_decode($files->read($path, 16 * 1024 * 1024), true);
        if (! is_array($data) || ! array_is_list($data)) {
            throw new InvalidArgumentException($path.' does not contain a valid JSON list.');
        }
        foreach ($data as $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException($path.' contains a non-object row; no edit was made.');
            }
        }

        return array_values($data);
    }

    private function assertContainer(string $container): void
    {
        if (! in_array($container, ['inventory', 'ender_chest'], true)) {
            throw new InvalidArgumentException('Container must be inventory or ender_chest.');
        }
    }

    private function assertContainerSlot(string $container, int $slot): void
    {
        $limit = $container === 'ender_chest' ? 27 : 36;
        if ($slot < 0 || $slot >= $limit) {
            throw new InvalidArgumentException('The slot is outside this inventory container.');
        }
    }

    private function slotValue(mixed $value): int
    {
        $valid = is_int($value)
            || (is_string($value) && preg_match('/^\d+$/D', $value) === 1)
            || (is_float($value) && is_finite($value) && floor($value) === $value);
        if (! $valid) {
            throw new InvalidArgumentException('Inventory slots must be whole numbers.');
        }
        $slot = (int) $value;
        if ($slot < 0 || $slot > 255) {
            throw new InvalidArgumentException('The inventory slot is outside the supported range.');
        }

        return $slot;
    }

    private function uuid(string $value): string
    {
        $value = strtolower(str_replace('-', '', trim($value)));
        if (preg_match('/^[a-f0-9]{32}$/D', $value) !== 1) {
            throw new InvalidArgumentException('A valid Minecraft UUID is required.');
        }

        return substr($value, 0, 8).'-'.substr($value, 8, 4).'-'.substr($value, 12, 4).'-'.substr($value, 16, 4).'-'.substr($value, 20);
    }

    private function safeText(string $value, int $max): void
    {
        if ($value === '' || mb_strlen($value) > $max || str_contains($value, "\r") || str_contains($value, "\n") || str_contains($value, "\0")) {
            throw new InvalidArgumentException('Console values must be non-empty single-line text within the length limit.');
        }
    }

    private function state(Server $server): string
    {
        $details = Daemon::server($server)->details();

        return (string) ($details['state'] ?? $details['data']['state'] ?? '');
    }

    private function isRunning(Server $server): bool
    {
        return $this->state($server) === 'running';
    }

    private function assertOffline(Server $server): void
    {
        if (! in_array($this->state($server), ['offline', 'stopped'], true)) {
            throw new InvalidArgumentException('Player NBT edits require a confirmed offline server. Online changes must use console commands.');
        }
    }

    private function assertRunning(Server $server): void
    {
        if (! $this->isRunning($server)) {
            throw new InvalidArgumentException('This action requires a running server and console permission.');
        }
    }

    /** @return array{known:bool,players:list<string>,count:int,peak:int} */
    private function onlineFromLogs(array $logs): array
    {
        $known = false;
        $players = [];
        $count = 0;
        $peak = 0;
        foreach ($logs as $line) {
            if (preg_match('/There are\s+(\d+)\s+of a max of\s+\d+\s+players online:?\s*(.*)$/i', $line, $matches) !== 1) {
                continue;
            }
            $known = true;
            $count = (int) $matches[1];
            $peak = max($peak, $count);
            $players = $count === 0 ? [] : array_values(array_filter(array_map('trim', explode(',', $matches[2])), fn (string $name): bool => $name !== ''));
        }

        return ['known' => $known, 'players' => $players, 'count' => $count, 'peak' => $peak];
    }

    private function log(Server $server, string $event, array $properties, ?User $actor): void
    {
        $entry = Activity::event('server:minecraft-tools.player.'.$event)->subject($server)->property($properties);
        if ($actor instanceof User) {
            $entry->actor($actor);
        } else {
            $entry->anonymous();
        }
        $entry->log();
    }
}
