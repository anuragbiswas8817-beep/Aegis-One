<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\DecompressesFiles;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class DecompressFile implements DecompressesFiles
{
    public function decompress(Server $server, ?string $root, string $file): void
    {
        set_time_limit(300);
        Daemon::server($server)->files()->decompressFile($root, $file);

        Activity::event('server:file.decompress')->subject($server)->property(['directory' => $root, 'files' => $file])->log();
    }
}
