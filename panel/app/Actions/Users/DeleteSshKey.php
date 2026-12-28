<?php

declare(strict_types=1);

namespace AegisOne\Actions\Users;

use AegisOne\Contracts\Users\DeletesSshKeys;
use AegisOne\Facades\Activity;
use AegisOne\Models\UserSSHKey;

final readonly class DeleteSshKey implements DeletesSshKeys
{
    public function delete(UserSSHKey $key): void
    {
        $key->delete();

        Activity::event('user:ssh-key.delete')->subject($key->user, $key)->property('fingerprint', $key->fingerprint)->log();
    }
}
