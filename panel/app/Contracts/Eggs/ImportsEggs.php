<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Eggs;

use Illuminate\Http\UploadedFile;
use AegisOne\Data\EggImportData;
use AegisOne\Exceptions\Service\InvalidFileUploadException;
use AegisOne\Models\Egg;
use Throwable;

interface ImportsEggs
{
    /** @throws InvalidFileUploadException|Throwable */
    public function import(UploadedFile $file): Egg;

    public function importParsed(EggImportData $parsed): Egg;
}
