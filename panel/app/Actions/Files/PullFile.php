<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\PullsFiles;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class PullFile implements PullsFiles
{
    public function pull(Server $server, string $url, ?string $directory, array $options): void
    {
        Daemon::server($server)->files()->pull($url, $directory, $options);

        Activity::event('server:file.pull')->subject($server)->property(['directory' => $directory, 'url' => $url])->log();
    }
}
