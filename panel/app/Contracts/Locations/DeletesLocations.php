<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Locations;

use AegisOne\Exceptions\Service\Location\HasActiveNodesException;
use AegisOne\Models\Location;

interface DeletesLocations
{
    /**
     * A location with nodes assigned to it is not deleted.
     *
     * @throws HasActiveNodesException
     */
    public function delete(Location $location): void;
}
