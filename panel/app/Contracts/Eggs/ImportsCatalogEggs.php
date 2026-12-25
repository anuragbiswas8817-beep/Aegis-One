<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Eggs;

use AegisOne\Models\Egg;

interface ImportsCatalogEggs
{
    public function import(string $id): Egg;
}
