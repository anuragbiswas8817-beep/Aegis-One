<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Servers;

use AegisOne\Contracts\Servers\UpdatesServerDetails;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOne\Services\Extensions\ValidatedExtensionValues;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;

final readonly class UpdateServerDetailsDecorator implements UpdatesServerDetails
{
    public function __construct(
        private UpdatesServerDetails $inner,
        private ChecksResellerPools $pools,
    ) {}

    public function update(Server $server, array $input): Server
    {
        $currentId = $server->getAttribute('reseller_id');
        $extensions = ValidatedExtensionValues::of($input['extensions'] ?? null);
        $values = $extensions->all()['reseller-billing'] ?? [];
        $requestedId = array_key_exists('reseller_id', $values) ? $values['reseller_id'] : $currentId;
        $requestedId = $requestedId === null ? null : (int) $requestedId;
        $currentId = $currentId === null ? null : (int) $currentId;

        if ($requestedId !== $currentId) {
            throw new DisplayException('Reseller ownership cannot be changed after server creation.');
        }
        if ($currentId === null) {
            return $this->inner->update($server, $input);
        }

        $reseller = Reseller::query()->findOrFail($currentId);
        if ($reseller->isSuspended()) {
            throw new DisplayException('A suspended reseller server cannot change ownership.');
        }
        return $this->pools->lock($reseller, function () use ($server, $input, $reseller): Server {
            $owner = User::query()->findOrFail($input['owner_id'] ?? $server->owner_id);
            $this->pools->assertOwner($reseller, $owner);

            return $this->inner->update($server, $input);
        });
    }
}
