<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Servers;

use AegisOne\Contracts\Servers\CreatesServers;
use AegisOne\Contracts\Servers\DeletesServers;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Objects\DeploymentObject;
use AegisOne\Models\Server;
use AegisOne\Services\Extensions\ValidatedExtensionValues;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Throwable;

final readonly class CreateServerDecorator implements CreatesServers
{
    public function __construct(
        private CreatesServers $inner,
        private ChecksResellerPools $pools,
        private DeletesServers $deleteServer,
    ) {}

    public function create(array $input, ?DeploymentObject $deployment = null): Server
    {
        $extensions = ValidatedExtensionValues::of($input['extensions'] ?? null);
        $values = $extensions->all()['reseller-billing'] ?? [];
        if (! array_key_exists('reseller_id', $values) || $values['reseller_id'] === null) {
            return $this->inner->create($input, $deployment);
        }

        $reseller = Reseller::query()->findOrFail($values['reseller_id']);

        // Keep the validated value in the input. ServerFields saves it through the
        // core action's own transaction, before Wings provisioning starts.
        if ($deployment !== null && ($reseller->allowed_node_ids ?? []) !== []) {
            throw new DisplayException('Automatic deployment cannot be used with reseller node restrictions; select an allowed allocation explicitly.');
        }
        if ($deployment !== null && (isset($input['allocation_id']) || isset($input['allocation_additional']))) {
            throw new DisplayException('Do not combine an automatic deployment with explicit allocation IDs.');
        }

        return $this->pools->lock($reseller, function () use ($input, $deployment, $reseller): Server {
            // Core deployment fields are administrator input. Pool limits remain enforced.
            $check = $this->pools->checkServer($reseller, $input, adminOverride: true, overridePools: false);
            $server = $this->inner->create($check->input, $deployment);

            try {
                $current = $server->getAttribute('reseller_id');
                if ($current === null || (int) $current !== (int) $reseller->id) {
                    throw new DisplayException('The created server has missing or conflicting reseller ownership.');
                }
            } catch (Throwable $throwable) {
                // Do not leave an untracked server if ownership cannot be persisted.
                try {
                    $this->deleteServer->withForce()->delete($server);
                } catch (Throwable $cleanup) {
                    report($cleanup);
                }
                throw $throwable;
            }

            return $server;
        });
    }
}
