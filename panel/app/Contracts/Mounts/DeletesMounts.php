<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Mounts;

use AegisOne\Models\Mount;

interface DeletesMounts
{
    public function delete(Mount $mount): void;
}
