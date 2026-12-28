<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Services;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Allocation;
use AegisOne\Models\Egg;
use AegisOne\Models\Node;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOne\Services\Servers\VariableValidatorService;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Data\PoolCheck;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use AegisOneExtensions\ResellerBilling\Models\ResellerClient;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

final class ResellerPoolService implements ChecksResellerPools
{
    private const array RESOURCE_FIELDS = ['memory', 'disk', 'cpu'];

    private const array FEATURE_FIELDS = [
        'databases' => 'database_limit',
        'backups' => 'backup_limit',
        'allocations' => 'allocation_limit',
    ];

    /** Fields which a non-administrator reseller must not supply directly. */
    private const array RESELLER_ONLY_FIELDS = [
        'startup',
        'skip_scripts',
        'io',
        'swap',
        'threads',
        'oom_disabled',
        'external_id',
        'allocation_id',
        'allocation_additional',
        'add_allocations',
        'remove_allocations',
        'node_id',
    ];

    public function __construct(private readonly VariableValidatorService $variables) {}

    public function usage(Reseller $reseller): array
    {
        return $this->usageFor([$reseller])[(int) $reseller->getKey()] ?? $this->emptyUsage();
    }

    public function usageFor(array $resellers): array
    {
        $ids = array_values(array_unique(array_map(
            fn (Reseller $reseller): int => (int) $reseller->getKey(),
            $resellers,
        )));
        $usage = array_fill_keys($ids, $this->emptyUsage());
        if ($ids === []) {
            return $usage;
        }

        // Read the server rows rather than maintaining counters. Failed Wings creation and
        // administrator build changes therefore cannot leave a stale pool counter behind.
        $servers = Server::query()
            ->whereIn('reseller_id', $ids)
            ->withCount([
                'databases',
                // Match InitiateBackup: failed and soft-deleted attempts do not consume
                // the reseller's backup allowance.
                'backups' => fn ($query) => $query->nonFailed(),
                'allocations',
            ])
            ->get(['id', 'reseller_id', 'memory', 'disk', 'cpu']);

        foreach ($servers as $server) {
            $id = (int) $server->reseller_id;
            $usage[$id]['servers']++;
            foreach (self::RESOURCE_FIELDS as $field) {
                $usage[$id][$field] += (int) $server->{$field};
            }
            $usage[$id]['databases'] += (int) $server->databases_count;
            $usage[$id]['backups'] += (int) $server->backups_count;
            // Match the core allocation action: the primary allocation counts too.
            $usage[$id]['allocations'] += (int) $server->allocations_count;
        }

        return $usage;
    }

    public function checkServer(
        Reseller $reseller,
        array $input,
        ?Server $server = null,
        bool $adminOverride = false,
        ?bool $overridePools = null,
    ): PoolCheck {
        if ($reseller->isSuspended()) {
            throw new DisplayException('This reseller is suspended and cannot create or resize servers.');
        }
        if ($server !== null && (int) $server->reseller_id !== (int) $reseller->getKey()) {
            throw new DisplayException('The server does not belong to this reseller.');
        }
        if (isset($input['reseller_id']) && (int) $input['reseller_id'] !== (int) $reseller->getKey()) {
            throw new DisplayException('The reseller identifier does not match the server owner.');
        }

        $overridePools ??= $adminOverride;
        $warnings = [];
        $forbidden = array_values(array_intersect(array_keys($input), self::RESELLER_ONLY_FIELDS));
        if ($forbidden !== [] && ! $adminOverride) {
            throw new DisplayException('Reseller server input contains fields that require an administrator: '.implode(', ', $forbidden));
        }
        if ($forbidden !== []) {
            $warnings[] = 'Administrator input accepted restricted server fields: '.implode(', ', $forbidden).'.';
        }

        $eggId = $input['egg_id'] ?? $server?->egg_id;
        if ($eggId === null) {
            throw ValidationException::withMessages(['egg_id' => 'An egg is required.']);
        }
        if ($server !== null && (int) $eggId !== (int) $server->egg_id) {
            throw new DisplayException('A reseller server egg cannot be changed through a build update.');
        }
        $egg = Egg::query()->with(['tags', 'variables'])->find($eggId);
        if (! $egg instanceof Egg) {
            throw ValidationException::withMessages(['egg_id' => 'The selected egg does not exist.']);
        }

        $ownerId = $input['owner_id'] ?? $server?->owner_id;
        if ($ownerId === null) {
            throw ValidationException::withMessages(['owner_id' => 'A server owner is required.']);
        }
        $owner = User::query()->find($ownerId);
        if (! $owner instanceof User) {
            throw ValidationException::withMessages(['owner_id' => 'The selected owner does not exist.']);
        }
        $this->assertOwner($reseller, $owner);

        $allocation = null;
        if (isset($input['allocation_id'])) {
            $allocation = Allocation::query()->find($input['allocation_id']);
            if (! $allocation instanceof Allocation) {
                throw ValidationException::withMessages(['allocation_id' => 'The selected allocation does not exist.']);
            }
            if ($allocation->server_id !== null && ($server === null || (int) $allocation->server_id !== (int) $server->id)) {
                throw new DisplayException('The selected allocation is already assigned to another server.');
            }
        }

        $nodeId = $input['node_id'] ?? $allocation?->node_id ?? $server?->node_id;
        $node = $nodeId === null ? null : Node::query()->with('eggTags')->find($nodeId);
        if ($nodeId !== null && ! $node instanceof Node) {
            throw ValidationException::withMessages(['node_id' => 'The selected node does not exist.']);
        }
        if ($allocation !== null && $node !== null && (int) $allocation->node_id !== (int) $node->id) {
            throw new DisplayException('The selected allocation is not on the selected node.');
        }
        if ($server !== null && $node !== null && (int) $node->id !== (int) $server->node_id) {
            throw new DisplayException('A reseller server cannot be moved to another node through a build update.');
        }

        $memory = $this->positiveInteger($input['memory'] ?? $server?->memory, 'memory');
        $disk = $this->positiveInteger($input['disk'] ?? $server?->disk, 'disk');
        $cpu = $this->positiveInteger($input['cpu'] ?? $server?->cpu, 'cpu');
        $databaseLimit = $this->integerLimit($input, 'database_limit', $this->currentLimit($server, 'database_limit'), $adminOverride, $warnings);
        $backupLimit = $this->integerLimit($input, 'backup_limit', $this->currentLimit($server, 'backup_limit'), $adminOverride, $warnings);
        $allocationLimit = $this->integerLimit($input, 'allocation_limit', $this->currentLimit($server, 'allocation_limit'), $adminOverride, $warnings);

        $this->assertEggAllowed($reseller, $egg);
        if ($node !== null) {
            $this->assertDeployment($reseller, $node, $egg, $memory, $disk, $server);
        } elseif ($this->hasRestriction($reseller, 'allowed_node_ids')) {
            throw new DisplayException('A node must be selected for this reseller.');
        }

        $normalized = $input;
        $normalized['reseller_id'] = (int) $reseller->getKey();
        $normalized['owner_id'] = (int) $owner->id;
        $normalized['egg_id'] = (int) $egg->id;
        $normalized['memory'] = $memory;
        $normalized['disk'] = $disk;
        $normalized['cpu'] = $cpu;
        // Never turn an omitted or blank reseller feature limit into core's unlimited null.
        $normalized['database_limit'] = $databaseLimit;
        $normalized['backup_limit'] = $backupLimit;
        $normalized['allocation_limit'] = $allocationLimit;

        if ($server === null) {
            $normalized['environment'] = $this->environment($egg, $input['environment'] ?? [], $adminOverride);
            $normalized['startup'] ??= $egg->startup;
            $normalized['image'] ??= array_values($egg->docker_images)[0] ?? null;
            $normalized['skip_scripts'] ??= false;
            $normalized['io'] ??= 500;
            $normalized['swap'] ??= 0;
            $normalized['threads'] ??= null;
            $normalized['oom_disabled'] ??= true;
            $normalized['external_id'] ??= null;
            $normalized['allocation_additional'] = $this->integerList($input['allocation_additional'] ?? [], 'allocation_additional');
        } else {
            $normalized['add_allocations'] = $this->integerList($input['add_allocations'] ?? [], 'add_allocations');
            $normalized['remove_allocations'] = $this->integerList($input['remove_allocations'] ?? [], 'remove_allocations');
        }

        if (isset($normalized['image']) && ! in_array($normalized['image'], array_values($egg->docker_images), true)) {
            throw new DisplayException('The selected Docker image is not declared by this egg.');
        }
        if (($normalized['image'] ?? null) === null && $server === null) {
            throw ValidationException::withMessages(['image' => 'The egg has no Docker image to use as a default.']);
        }
        if ($server === null) {
            $this->assertAdditionalAllocations($allocation, $normalized['allocation_additional']);
        }

        $currentUsage = $server === null ? $this->emptyUsage() : $this->serverUsage($server);
        $baseUsage = $server === null ? $this->usage($reseller) : $this->usageWithoutServer($reseller, $server);
        $projected = $baseUsage;
        $projected['servers']++;
        $projected['memory'] += $memory;
        $projected['disk'] += $disk;
        $projected['cpu'] += $cpu;

        if ($server === null) {
            $projected['allocations'] += 1 + count($normalized['allocation_additional']);
        } else {
            $projected['databases'] += $currentUsage['databases'];
            $projected['backups'] += $currentUsage['backups'];
            $projected['allocations'] += $this->projectedAllocationCount($server, $normalized);
        }

        $this->assertPool('servers', $projected['servers'], (int) $reseller->server_limit, $overridePools, $warnings);
        foreach (self::RESOURCE_FIELDS as $field) {
            $this->assertPool($field, $projected[$field], (int) $reseller->{$field.'_limit'}, $overridePools, $warnings);
        }
        foreach (self::FEATURE_FIELDS as $feature => $limitField) {
            $this->assertPool($feature, $projected[$feature], (int) $reseller->{$limitField}, $overridePools, $warnings);
        }

        return new PoolCheck($normalized, $warnings);
    }

    public function assertFeatureCapacity(Reseller $reseller, string $feature, int $amount = 1, bool $adminOverride = false): array
    {
        if (! isset(self::FEATURE_FIELDS[$feature]) || $amount < 0) {
            throw new \InvalidArgumentException('Unsupported reseller feature capacity check.');
        }
        if ($reseller->isSuspended()) {
            throw new DisplayException('This reseller is suspended and cannot create or resize servers.');
        }

        $warnings = [];
        $used = $this->usage($reseller)[$feature];
        $limitField = self::FEATURE_FIELDS[$feature];
        $this->assertPool($feature, $used + $amount, (int) $reseller->{$limitField}, $adminOverride, $warnings);

        return $warnings;
    }

    public function assertOwner(Reseller $reseller, User $owner): void
    {
        $resellerUser = User::query()->find($reseller->user_id);
        if ($resellerUser === null || $resellerUser->root_admin) {
            throw new DisplayException('A reseller account must be a non-administrator user.');
        }
        if ((int) $owner->id === (int) $reseller->user_id) {
            return;
        }
        if ($owner->root_admin || ! ResellerClient::query()
            ->where('reseller_id', $reseller->getKey())
            ->where('user_id', $owner->id)
            ->exists()) {
            throw new DisplayException('The server owner must be the reseller or one of its clients.');
        }
    }

    public function lock(Reseller $reseller, Closure $callback): mixed
    {
        // The callback contains the core action, whose own DB transaction commits before
        // Wings creation/sync. Do not add an outer DB transaction around that action.
        return Cache::lock('reseller-billing:pool:'.(int) $reseller->getKey(), 300)->block(5, $callback);
    }

    /** @return array<string, int> */
    private function emptyUsage(): array
    {
        return [
            'servers' => 0,
            'memory' => 0,
            'disk' => 0,
            'cpu' => 0,
            'databases' => 0,
            'backups' => 0,
            'allocations' => 0,
        ];
    }

    /** @return array<string, int> */
    private function serverUsage(Server $server): array
    {
        $server->loadCount([
            'databases',
            'backups' => fn ($query) => $query->nonFailed(),
            'allocations',
        ]);

        return [
            'servers' => 1,
            'memory' => (int) $server->memory,
            'disk' => (int) $server->disk,
            'cpu' => (int) $server->cpu,
            'databases' => (int) $server->databases_count,
            'backups' => (int) $server->backups_count,
            'allocations' => (int) $server->allocations_count,
        ];
    }

    /** @return array<string, int> */
    private function usageWithoutServer(Reseller $reseller, Server $server): array
    {
        $usage = $this->usage($reseller);
        $current = $this->serverUsage($server);
        foreach ($usage as $field => $value) {
            $usage[$field] = max(0, $value - $current[$field]);
        }

        return $usage;
    }

    private function assertEggAllowed(Reseller $reseller, Egg $egg): void
    {
        $allowedTags = $reseller->allowed_egg_tags ?? [];
        if ($allowedTags !== [] && array_intersect($allowedTags, $egg->tagSlugs()) === []) {
            throw new DisplayException('The selected egg is not allowed for this reseller.');
        }
    }

    private function assertDeployment(Reseller $reseller, Node $node, Egg $egg, int $memory, int $disk, ?Server $current): void
    {
        $allowedNodes = array_map('intval', $reseller->allowed_node_ids ?? []);
        if ($allowedNodes !== [] && ! in_array((int) $node->id, $allowedNodes, true)) {
            throw new DisplayException('This reseller is not allowed to deploy to the selected node.');
        }
        if (! $node->acceptsEgg($egg)) {
            throw new DisplayException('The selected node does not accept this egg.');
        }

        $used = $node->allocatedResources();
        if ($current !== null && (int) $current->node_id === (int) $node->id) {
            $used['memory'] = max(0, $used['memory'] - (int) $current->memory);
            $used['disk'] = max(0, $used['disk'] - (int) $current->disk);
        }
        $memoryCapacity = $node->memory * (1 + ($node->memory_overallocate / 100));
        $diskCapacity = $node->disk * (1 + ($node->disk_overallocate / 100));
        if ($used['memory'] + $memory > $memoryCapacity || $used['disk'] + $disk > $diskCapacity) {
            throw new DisplayException('The selected node does not have enough memory or disk capacity.');
        }
    }

    private function hasRestriction(Reseller $reseller, string $field): bool
    {
        return ($reseller->{$field} ?? []) !== [];
    }

    private function currentLimit(?Server $server, string $field): int
    {
        if ($server === null) {
            return 0;
        }

        // Core uses null for an unlimited database/allocation limit. Reseller-owned
        // servers deliberately use zero instead, which blocks new feature writes.
        return (int) ($server->{$field} ?? 0);
    }

    private function positiveInteger(mixed $value, string $field): int
    {
        if ((! is_int($value) && ! (is_string($value) && ctype_digit($value))) || (int) $value <= 0) {
            throw ValidationException::withMessages([$field => 'Reseller-owned servers require a positive integer '.$field.'.']);
        }

        return (int) $value;
    }

    /** @param array<string, mixed> $input @param list<string> $warnings */
    private function integerLimit(array $input, string $field, int $default, bool $adminOverride, array &$warnings): int
    {
        $value = array_key_exists($field, $input) ? $input[$field] : $default;
        if ($value === null) {
            if (! $adminOverride) {
                throw ValidationException::withMessages([$field => 'The '.$field.' must be an integer, not null.']);
            }
            $warnings[] = 'Administrator input converted a null '.$field.' to 0.';

            return 0;
        }
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            throw ValidationException::withMessages([$field => 'The '.$field.' must be an integer.']);
        }
        $value = (int) $value;
        if ($value < 0) {
            throw ValidationException::withMessages([$field => 'The '.$field.' cannot be negative.']);
        }

        return $value;
    }

    /** @param list<int|string> $values @return list<int> */
    private function integerList(mixed $values, string $field): array
    {
        if (! is_array($values) || ! array_is_list($values)) {
            throw ValidationException::withMessages([$field => 'The '.$field.' must be a list.']);
        }
        $result = [];
        foreach ($values as $value) {
            if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
                throw ValidationException::withMessages([$field => 'The '.$field.' must contain integer IDs.']);
            }
            $result[] = (int) $value;
        }
        if (count(array_unique($result)) !== count($result)) {
            throw ValidationException::withMessages([$field => 'The '.$field.' must not contain duplicate IDs.']);
        }

        return $result;
    }

    /** @param list<int> $ids */
    private function assertAdditionalAllocations(?Allocation $primary, array $ids): void
    {
        if ($ids === []) {
            return;
        }
        if ($primary === null) {
            throw ValidationException::withMessages(['allocation_id' => 'A primary allocation is required when additional allocations are selected.']);
        }
        if (in_array((int) $primary->id, $ids, true)) {
            throw ValidationException::withMessages(['allocation_additional' => 'The primary allocation cannot also be an additional allocation.']);
        }

        $allocations = Allocation::query()->whereIn('id', $ids)->get(['id', 'node_id', 'server_id']);
        if ($allocations->count() !== count($ids)) {
            throw ValidationException::withMessages(['allocation_additional' => 'One or more selected allocations do not exist.']);
        }
        foreach ($allocations as $allocation) {
            if ((int) $allocation->node_id !== (int) $primary->node_id || $allocation->server_id !== null) {
                throw new DisplayException('Additional allocations must be unassigned and on the primary allocation node.');
            }
        }
    }

    /** @param array<string, mixed> $input */
    private function projectedAllocationCount(Server $server, array $input): int
    {
        $current = $server->allocations()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $remove = $input['remove_allocations'];
        $add = $input['add_allocations'];
        $removed = array_flip($remove);
        $final = array_values(array_filter($current, fn (int $id): bool => ! isset($removed[$id])));

        if ($add !== []) {
            $allocations = Allocation::query()->whereIn('id', $add)->get(['id', 'node_id', 'server_id']);
            if ($allocations->count() !== count($add)) {
                throw ValidationException::withMessages(['add_allocations' => 'One or more selected allocations do not exist.']);
            }
            foreach ($allocations as $allocation) {
                if ((int) $allocation->node_id !== (int) $server->node_id || $allocation->server_id !== null) {
                    throw new DisplayException('Additional allocations must be unassigned and on the server node.');
                }
                $final[] = (int) $allocation->id;
            }
        }
        if ($remove !== []) {
            $missing = array_diff($remove, $current);
            if ($missing !== []) {
                throw ValidationException::withMessages(['remove_allocations' => 'One or more selected allocations do not belong to this server.']);
            }
        }

        return count(array_unique($final));
    }

    /** @param array<string, mixed> $submitted @return array<string, mixed> */
    private function environment(Egg $egg, mixed $submitted, bool $adminOverride): array
    {
        if (! is_array($submitted)) {
            throw ValidationException::withMessages(['environment' => 'Environment variables must be an object.']);
        }

        $variables = $egg->variables()->get();
        $byName = $variables->keyBy('env_variable');
        foreach (array_keys($submitted) as $name) {
            if (! $byName->has($name)) {
                throw ValidationException::withMessages(['environment' => 'Unknown egg variable ['.$name.'].']);
            }
            $variable = $byName->get($name);
            if (! $adminOverride && (! $variable->user_editable || ! $variable->user_viewable)) {
                throw new DisplayException('The egg variable ['.$name.'] is not editable by resellers.');
            }
        }

        $editable = $variables->filter(fn ($variable): bool => $adminOverride || ($variable->user_editable && $variable->user_viewable));
        $values = [];
        foreach ($editable as $variable) {
            $name = $variable->env_variable;
            $values[$name] = array_key_exists($name, $submitted) ? $submitted[$name] : $variable->default_value;
        }
        $this->variables->validate($egg, $values, $adminOverride ? User::USER_LEVEL_ADMIN : User::USER_LEVEL_USER);

        $environment = [];
        foreach ($variables as $variable) {
            $name = $variable->env_variable;
            $environment[$name] = array_key_exists($name, $values) ? $values[$name] : $variable->default_value;
        }

        return $environment;
    }

    /** @param list<string> $warnings */
    private function assertPool(string $feature, int $used, int $limit, bool $override, array &$warnings): void
    {
        // Pool quotas use zero for unlimited; this is intentionally different from a
        // per-server feature limit, where zero blocks new writes in the core actions.
        if ($limit === 0 || $used <= $limit) {
            return;
        }

        $message = sprintf('%s usage %d exceeds the reseller limit of %d.', ucfirst($feature), $used, $limit);
        if (! $override) {
            throw new DisplayException($message);
        }
        $warnings[] = $message.' Administrator override applied.';
    }
}
