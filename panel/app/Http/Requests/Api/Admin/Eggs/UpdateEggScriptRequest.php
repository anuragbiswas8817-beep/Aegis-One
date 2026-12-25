<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Eggs;

use AegisOne\Actions\Eggs\Scripts\UpdateInstallScript;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class UpdateEggScriptRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminEggsUpdate];
    }

    /**
     * Validation rules for updating an egg's install script.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return UpdateInstallScript::rules();
    }
}
