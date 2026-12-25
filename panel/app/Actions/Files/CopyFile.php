<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\CopiesFiles;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class CopyFile implements CopiesFiles
{
    public function copy(Server $server, string $location): void
    {
        Daemon::server($server)->files()->copyFile($location);

        Activity::event('server:file.copy')->subject($server)->property('file', $location)->log();
    }
}
