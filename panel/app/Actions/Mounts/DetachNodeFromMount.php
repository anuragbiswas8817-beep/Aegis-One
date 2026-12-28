<?php

declare(strict_types=1);

namespace AegisOne\Actions\Mounts;

use AegisOne\Contracts\Mounts\DetachesNodesFromMounts;
use AegisOne\Models\Mount;
use AegisOne\Models\Node;

final readonly class DetachNodeFromMount implements DetachesNodesFromMounts
{
    public function detach(Mount $mount, Node $node): void
    {
        $mount->nodes()->detach($node->id);
    }
}
