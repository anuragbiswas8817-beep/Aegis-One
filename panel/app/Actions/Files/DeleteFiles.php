<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\DeletesFiles;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class DeleteFiles implements DeletesFiles
{
    public function delete(Server $server, ?string $root, array $files): void
    {
        Daemon::server($server)->files()->deleteFiles($root, $files);

        Activity::event('server:file.delete')->subject($server)->property(['directory' => $root, 'files' => $files])->log();
    }
}
