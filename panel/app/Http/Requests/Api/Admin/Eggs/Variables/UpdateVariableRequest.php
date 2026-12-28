<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Eggs\Variables;

use AegisOne\Actions\Eggs\Variables\CreateEggVariable;
use AegisOne\Enum\Permissions;
use AegisOne\Models\Egg;
use AegisOne\Models\EggVariable;

class UpdateVariableRequest extends StoreVariableRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminEggVariablesUpdate];
    }

    /**
     * Validation rules for updating an egg variable, which keeps its own environment
     * variable name without a uniqueness clash.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateEggVariable::rules($this->parameter('egg', Egg::class), $this->parameter('variable', EggVariable::class));
    }
}
