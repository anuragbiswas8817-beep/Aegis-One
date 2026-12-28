<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Contracts\Resellers;

use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\ResellerBilling\Data\PoolCheck;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Closure;
use Throwable;

interface ChecksResellerPools
{
    /** @return array<string, int> */
    public function usage(Reseller $reseller): array;

    /**
     * @param array<string, mixed> $input
     * @return array<int, array<string, int>> usage keyed by reseller ID
     */
    public function usageFor(array $resellers): array;

    /**
     * Validate and normalize a reseller-owned server create or resize. The input is not
     * executed here; callers must use the returned input with the core action.
     *
     * Administrator input may use core-only deployment fields and receive warnings. Pool
     * enforcement can be kept separate with $overridePools=false; the default preserves
     * the explicit administrator-override behavior of this service API.
     *
     * @param array<string, mixed> $input
     * @throws Throwable
     */
    public function checkServer(Reseller $reseller, array $input, ?Server $server = null, bool $adminOverride = false, ?bool $overridePools = null): PoolCheck;

    /** Ensure that a server owner is the reseller account or one of its clients. */
    public function assertOwner(Reseller $reseller, User $owner): void;

    /**
     * Check an actual database, backup, or additional-allocation write.
     *
     * @return list<string> warnings when an administrator overrides a quota
     * @throws Throwable
     */
    public function assertFeatureCapacity(Reseller $reseller, string $feature, int $amount = 1, bool $adminOverride = false): array;

    /**
     * Serialize check/write critical sections for one reseller. The callback must not
     * contain an outer database transaction around Wings server creation.
     *
     * @throws Throwable
     */
    public function lock(Reseller $reseller, Closure $callback): mixed;
}
