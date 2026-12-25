<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use Illuminate\Http\Request;
use AegisOne\Models\Server;

interface RecordsServerInstallResults
{
    public function record(Request $request, string $uuid, bool $successful, bool $reinstall): Server;
}
