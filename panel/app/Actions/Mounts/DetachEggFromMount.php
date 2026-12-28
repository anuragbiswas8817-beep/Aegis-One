<?php

declare(strict_types=1);

namespace AegisOne\Actions\Mounts;

use AegisOne\Contracts\Mounts\DetachesEggsFromMounts;
use AegisOne\Models\Egg;
use AegisOne\Models\Mount;

final readonly class DetachEggFromMount implements DetachesEggsFromMounts
{
    public function detach(Mount $mount, Egg $egg): void
    {
        $mount->eggs()->detach($egg->id);
    }
}
