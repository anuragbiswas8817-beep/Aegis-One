<?php

declare(strict_types=1);

namespace AegisOne\Exceptions\Service\Database;

use AegisOne\Exceptions\AegisOneException;

class DatabaseClientFeatureNotEnabledException extends AegisOneException
{
    public function __construct()
    {
        parent::__construct('Client database creation is not enabled in this Panel.');
    }
}
