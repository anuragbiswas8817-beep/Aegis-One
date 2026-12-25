<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Eggs\Variables;

use AegisOne\Actions\Eggs\Variables\CreateEggVariable;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;
use AegisOne\Models\Egg;

class StoreVariableRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminEggVariablesCreate];
    }

    /**
     * Validation rules for creating an egg variable.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateEggVariable::rules($this->parameter('egg', Egg::class));
    }
}
