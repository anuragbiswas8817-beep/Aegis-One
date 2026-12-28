<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Settings;

use Illuminate\Validation\Rule;
use AegisOne\Actions\Eggs\CreateEgg;
use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;
use AegisOne\Models\Server;
use UnexpectedValueException;

class SetDockerImageRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permissions::StartupDockerImage->value;
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        if (! $this->filled('docker_image')) {
            return ['docker_image' => CreateEgg::DOCKER_IMAGE];
        }

        $server = $this->parameter('server', Server::class);
        $egg = $server->egg ?? throw new UnexpectedValueException('The server does not have an egg relationship.');

        // Only one of the images the server's egg offers can be chosen.
        return ['docker_image' => [...CreateEgg::DOCKER_IMAGE, Rule::in(array_values($egg->docker_images))]];
    }
}
