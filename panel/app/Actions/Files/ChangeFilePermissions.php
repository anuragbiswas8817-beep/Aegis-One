<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\ChangesFilePermissions;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class ChangeFilePermissions implements ChangesFilePermissions
{
    public function change(Server $server, ?string $root, array $files): void
    {
        Daemon::server($server)->files()->chmodFiles($root, $files);

        Activity::event('server:file.chmod')->subject($server)->property(['directory' => $root, 'files' => $files])->log();
    }
}
