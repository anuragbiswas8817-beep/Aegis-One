<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\ReadsFileContents;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class ReadFileContents implements ReadsFileContents
{
    public function read(Server $server, string $path, ?int $maxBytes = null): string
    {
        return Daemon::server($server)->files()->getContent(
            $path,
            $maxBytes ?? config('aegisone.files.max_edit_size')
        );
    }
}
