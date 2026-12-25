<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\CompressesFiles;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class CompressFiles implements CompressesFiles
{
    public function compress(Server $server, ?string $root, array $files): array
    {
        $archive = Daemon::server($server)->files()->compressFiles($root, $files);

        Activity::event('server:file.compress')->subject($server)->property(['directory' => $root, 'files' => $files])->log();

        return $archive;
    }
}
