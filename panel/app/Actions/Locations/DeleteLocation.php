<?php

declare(strict_types=1);

namespace AegisOne\Actions\Locations;

use AegisOne\Contracts\Locations\DeletesLocations;
use AegisOne\Exceptions\Service\Location\HasActiveNodesException;
use AegisOne\Models\Location;

final class DeleteLocation implements DeletesLocations
{
    public function delete(Location $location): void
    {
        if ($location->nodes()->exists()) {
            throw new HasActiveNodesException(trans('exceptions.locations.has_nodes'));
        }

        $location->delete();
    }
}
