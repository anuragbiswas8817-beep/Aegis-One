<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Nodes;

use AegisOne\Exceptions\Service\HasActiveServersException;
use AegisOne\Models\Node;

interface DeletesNodes
{
    /**
     * A node with servers on it is not deleted.
     *
     * @throws HasActiveServersException
     */
    public function delete(Node $node): void;
}
