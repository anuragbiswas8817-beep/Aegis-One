<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Resources\Api\Admin;

use AegisOne\Http\Resources\Api\Admin\AdminResource;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Http\Request;

/** @extends AdminResource<Reseller> */
final class ResellerResource extends AdminResource
{
    protected array $eagerLoads = ['user'];

    protected array $eagerLoadCounts = ['clients', 'servers'];

    public function resourceName(): string
    {
        return Reseller::RESOURCE_NAME;
    }

    public function toArray(Request $request): array
    {
        $reseller = $this->resource;
        $usage = $reseller->getAttribute('usage');
        if (! is_array($usage)) {
            $usage = app(ChecksResellerPools::class)->usage($reseller);
        }
        $user = $reseller->user;

        return [
            'id' => (int) $reseller->id,
            'user_id' => (int) $reseller->user_id,
            'name' => $reseller->name,
            'status' => $reseller->status,
            'suspended_at' => $reseller->suspended_at === null ? null : $this->formatTimestamp($reseller->suspended_at),
            'suspension_reason' => $reseller->suspension_reason,
            'user' => $user === null ? null : [
                'id' => (int) $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'first_name' => $user->name_first,
                'last_name' => $user->name_last,
            ],
            'limits' => [
                'memory' => (int) $reseller->memory_limit,
                'disk' => (int) $reseller->disk_limit,
                'cpu' => (int) $reseller->cpu_limit,
                'servers' => (int) $reseller->server_limit,
                'databases' => (int) $reseller->database_limit,
                'backups' => (int) $reseller->backup_limit,
                'allocations' => (int) $reseller->allocation_limit,
            ],
            'allowed_node_ids' => array_map('intval', $reseller->allowed_node_ids ?? []),
            'allowed_egg_tags' => array_values($reseller->allowed_egg_tags ?? []),
            'access' => [
                'console' => (bool) $reseller->allow_console,
                'files' => (bool) $reseller->allow_files,
                'sftp' => (bool) $reseller->allow_sftp,
            ],
            'usage' => [
                'servers' => (int) ($usage['servers'] ?? 0),
                'memory' => (int) ($usage['memory'] ?? 0),
                'disk' => (int) ($usage['disk'] ?? 0),
                'cpu' => (int) ($usage['cpu'] ?? 0),
                'databases' => (int) ($usage['databases'] ?? 0),
                'backups' => (int) ($usage['backups'] ?? 0),
                'allocations' => (int) ($usage['allocations'] ?? 0),
            ],
            'clients_count' => (int) ($reseller->clients_count ?? 0),
            'servers_count' => (int) ($reseller->servers_count ?? 0),
            'created_at' => $this->formatTimestamp($reseller->created_at),
            'updated_at' => $this->formatTimestamp($reseller->updated_at),
            'relationships' => [],
        ];
    }
}
