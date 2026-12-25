<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Users;

use AegisOne\Models\UserSSHKey;

interface DeletesSshKeys
{
    public function delete(UserSSHKey $key): void;
}
