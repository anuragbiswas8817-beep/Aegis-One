<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Mounts;

use AegisOne\Models\Mount;

interface AttachesNodesToMounts
{
    /**
     * Nodes already attached stay attached. The ids are validated here; errors are reported
     * under `nodes` and `nodes.N`.
     *
     * @param  list<mixed>  $nodeIds  ids of existing nodes, as integers or numeric strings
     */
    public function attach(Mount $mount, array $nodeIds): void;
}
