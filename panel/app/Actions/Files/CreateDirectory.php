<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\CreatesDirectories;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class CreateDirectory implements CreatesDirectories
{
    public function create(Server $server, string $name, string $root): void
    {
        Daemon::server($server)->files()->createDirectory($name, $root);

        Activity::event('server:file.create-directory')->subject($server)->property(['name' => $name, 'directory' => $root])->log();
    }
}
