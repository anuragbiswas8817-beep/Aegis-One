<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Fields;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Extensions\Fields;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * Stores the reseller ownership on the server row inside the core action transaction.
 * Only a root administrator may submit this field through the panel's extension-field API.
 */
final class ServerFields extends Fields
{
    public function authorize(#[CurrentUser] User $admin): bool
    {
        return (bool) $admin->root_admin;
    }

    public function rules(): array
    {
        return [
            'reseller_id' => ['sometimes', 'nullable', 'integer', 'exists:resellers,id'],
        ];
    }

    /** @return array{reseller_id: int|null} */
    public function values(Server $server): array
    {
        $id = $server->getAttribute('reseller_id');

        return ['reseller_id' => $id === null ? null : (int) $id];
    }

    /** @param array<string, mixed> $values */
    public function save(Server $server, array $values, ChecksResellerPools $pools): void
    {
        if (! array_key_exists('reseller_id', $values)) {
            return;
        }

        $id = $values['reseller_id'];
        $id = $id === null ? null : (int) $id;
        $reseller = $id === null ? null : Reseller::query()->find($id);
        if ($id !== null && ! $reseller instanceof Reseller) {
            throw new DisplayException('The selected reseller does not exist.');
        }

        $current = $server->getAttribute('reseller_id');
        $current = $current === null ? null : (int) $current;
        if ($current === $id) {
            return;
        }

        // Core calls this hook after inserting the server and before its transaction
        // commits or Wings is asked to provision it. Only that creation path may assign
        // ownership; an existing server can never be moved between resellers here.
        if ($current !== null || ! $server->wasRecentlyCreated || $reseller === null) {
            throw new DisplayException('Reseller ownership cannot be changed after server creation.');
        }
        if ($reseller->isSuspended()) {
            throw new DisplayException('A suspended reseller cannot own a new server.');
        }

        $owner = User::query()->find($server->owner_id);
        if (! $owner instanceof User) {
            throw new DisplayException('The server owner does not exist.');
        }
        $pools->assertOwner($reseller, $owner);

        $server->forceFill(['reseller_id' => $id]);
        if (! $server->save()) {
            throw new DisplayException('Reseller ownership could not be saved.');
        }
    }
}
