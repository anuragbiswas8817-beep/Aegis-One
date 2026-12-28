<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Eggs;

use JsonException;
use AegisOne\Models\Egg;

interface ExportsEggs
{
    /**
     * Return a JSON representation of an egg and its variables.
     *
     * @throws JsonException
     */
    public function export(Egg $egg): string;
}
