<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\RenamesFiles;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class RenameFiles implements RenamesFiles
{
    public function rename(Server $server, ?string $root, array $files): void
    {
        Daemon::server($server)->files()->renameFiles($root, $files);

        Activity::event('server:file.rename')->subject($server)->property(['directory' => $root, 'files' => $files])->log();
    }
}
