<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Locations;

use AegisOne\Models\Location;

interface UpdatesLocations
{
    /**
     * The input is validated here. Extension field values go under `extensions` as
     * ValidatedExtensionValues.
     *
     * @param  array<string, mixed>  $input  short and long
     */
    public function update(Location $location, array $input): Location;
}
