<?php

declare(strict_types=1);

namespace AegisOne\Actions\Mounts;

use AegisOne\Contracts\Mounts\DeletesMounts;
use AegisOne\Models\Mount;

final readonly class DeleteMount implements DeletesMounts
{
    public function delete(Mount $mount): void
    {
        $mount->delete();
    }
}
