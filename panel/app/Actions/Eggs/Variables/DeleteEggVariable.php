<?php

declare(strict_types=1);

namespace AegisOne\Actions\Eggs\Variables;

use AegisOne\Contracts\Eggs\DeletesEggVariables;
use AegisOne\Models\EggVariable;

final readonly class DeleteEggVariable implements DeletesEggVariables
{
    public function delete(EggVariable $variable): void
    {
        $variable->delete();
    }
}
