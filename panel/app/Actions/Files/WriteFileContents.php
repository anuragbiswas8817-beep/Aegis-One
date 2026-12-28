<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\WritesFileContents;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class WriteFileContents implements WritesFileContents
{
    public function write(Server $server, string $path, string $contents): void
    {
        Daemon::server($server)->files()->putContent($path, $contents);

        Activity::event('server:file.write')->subject($server)->property('file', $path)->log();
    }
}
