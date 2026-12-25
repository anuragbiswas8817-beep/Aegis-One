<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Eggs;

use AegisOne\Models\EggVariable;

interface DeletesEggVariables
{
    public function delete(EggVariable $variable): void;
}
