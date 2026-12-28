<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Client;

use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Users\CreatesSshKeys;
use AegisOne\Contracts\Users\DeletesSshKeys;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Http\Requests\Api\Client\Account\DeleteSSHKeyRequest;
use AegisOne\Http\Requests\Api\Client\Account\StoreSSHKeyRequest;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;
use AegisOne\Http\Resources\Api\ApiResourceCollection;
use AegisOne\Http\Resources\Api\Client\UserSSHKeyResource;
use AegisOne\Models\UserSSHKey;

#[Group('Client API', 'Endpoints authenticated as a panel user using a client API token.')]
#[Subgroup('Account SSH Keys', 'Manage SSH public keys for the authenticated user.')]
class SSHKeyController extends ClientApiController
{
    /**
     * Returns all the SSH keys that have been configured for the logged-in
     * user account.
     */
    #[Endpoint('List SSH keys', 'Returns all SSH public keys configured for the authenticated user.')]
    #[ResponseFromResource(UserSSHKeyResource::class, UserSSHKey::class, description: 'SSH keys returned.', collection: true, resourceKey: 'ssh_key')]
    public function index(ClientApiRequest $request): ApiResourceCollection
    {
        return UserSSHKeyResource::collection($request->user()->sshKeys);
    }

    /**
     * Stores a new SSH key for the authenticated user's account.
     */
    #[Endpoint('Create SSH key', 'Adds an SSH public key to the authenticated user account.')]
    #[ResponseFromResource(UserSSHKeyResource::class, UserSSHKey::class, description: 'SSH key created.', resourceKey: 'ssh_key')]
    public function store(StoreSSHKeyRequest $request, CreatesSshKeys $keys): UserSSHKeyResource
    {
        $model = $keys->create($request->user(), $request->string('name')->toString(), $request->getPublicKey(), $request->getKeyFingerprint());

        return UserSSHKeyResource::make($model);
    }

    /**
     * Deletes an SSH key from the user's account.
     */
    #[Endpoint('Delete SSH key', 'Deletes an SSH key from the authenticated user account by fingerprint. Missing keys are treated as already deleted.')]
    #[ScribeResponse(status: 204, description: 'SSH key deleted or already absent.')]
    public function delete(DeleteSSHKeyRequest $request, DeletesSshKeys $keys): JsonResponse
    {
        $key = $request->user()->sshKeys()
            ->where('fingerprint', $request->validated('fingerprint'))
            ->first();

        if (($key) !== null) {
            $keys->delete($key);
        }

        return new JsonResponse([], JsonResponse::HTTP_NO_CONTENT);
    }
}
