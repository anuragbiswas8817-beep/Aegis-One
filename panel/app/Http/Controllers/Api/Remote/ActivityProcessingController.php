<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Remote;

use AegisOne\Contracts\Activity\IngestsActivityLogs;
use AegisOne\Http\Controllers\Controller;
use AegisOne\Http\Requests\Api\Remote\ActivityEventRequest;

class ActivityProcessingController extends Controller
{
    public function __invoke(ActivityEventRequest $request, IngestsActivityLogs $ingestion): void
    {
        $ingestion->ingest($request->node(), $request->actionInput());
    }
}
