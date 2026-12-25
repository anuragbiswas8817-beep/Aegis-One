<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Mounts;

use AegisOne\Models\Egg;
use AegisOne\Models\Mount;

interface DetachesEggsFromMounts
{
    public function detach(Mount $mount, Egg $egg): void;
}
