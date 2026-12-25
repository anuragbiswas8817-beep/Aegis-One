<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Eggs;

use AegisOne\Exceptions\Service\Egg\HasChildrenException;
use AegisOne\Exceptions\Service\HasActiveServersException;
use AegisOne\Models\Egg;

interface DeletesEggs
{
    /**
     * An egg that servers use, or that other eggs inherit their configuration from, is not
     * deleted.
     *
     * @throws HasActiveServersException
     * @throws HasChildrenException
     */
    public function delete(Egg $egg): void;
}
