<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Mounts;

use AegisOne\Models\Mount;
use AegisOne\Models\Node;

interface DetachesNodesFromMounts
{
    public function detach(Mount $mount, Node $node): void;
}
