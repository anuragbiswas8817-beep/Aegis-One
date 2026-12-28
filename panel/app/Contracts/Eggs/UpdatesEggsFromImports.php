<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Eggs;

use Illuminate\Http\UploadedFile;
use AegisOne\Exceptions\Service\InvalidFileUploadException;
use AegisOne\Models\Egg;
use Throwable;

interface UpdatesEggsFromImports
{
    /** @throws InvalidFileUploadException|Throwable */
    public function update(Egg $egg, UploadedFile $file): Egg;
}
