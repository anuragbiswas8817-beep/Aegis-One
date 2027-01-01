<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 MythicalSystems Studios
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

use App\App;
use App\Runtime\WorkerRestart;
use App\Runtime\RequestContext;
use App\Telemetry\SentryTelemetry;

/*
 * FrankenPHP worker entry point.
 *
 * Boots the application once and then serves requests in a loop
 * (https://frankenphp.dev/docs/worker/). This is the default in the Docker
 * images; FRANKENPHP_WORKER=false switches back to classic mode, which uses
 * public/index.php.
 *
 * Between requests the loop collects garbage and exits (FrankenPHP then starts
 * a fresh copy) when:
 *  - AEGISONE_WORKER_MAX_REQUESTS requests were served (memory-leak safety net),
 *  - a plugin install/update/remove or a .env/rate-limit change asked for a
 *    reload (see App\Runtime\WorkerRestart).
 */
if (!function_exists('frankenphp_handle_request')) {
    fwrite(STDERR, "boot/worker.php must run as a FrankenPHP worker script.\n");
    exit(1);
}

$aegisoneBootTime = microtime(true);

// Read before the first request: afterwards $_SERVER holds the request's values.
$aegisoneMaxRequests = $_SERVER['AEGISONE_WORKER_MAX_REQUESTS'] ?? getenv('AEGISONE_WORKER_MAX_REQUESTS');
$aegisoneMaxMemory = (string) ($_SERVER['AEGISONE_WORKER_MAX_MEMORY'] ?? getenv('AEGISONE_WORKER_MAX_MEMORY') ?: '256M');
$aegisoneMaxMemoryBytes = (static function (string $value): int {
    $value = strtoupper(trim($value));
    $number = (int) $value;

    return match (substr($value, -1)) {
        'G' => $number * 1024 * 1024 * 1024,
        'M' => $number * 1024 * 1024,
        'K' => $number * 1024,
        default => $number,
    };
})($aegisoneMaxMemory); // 0 = no memory based restart
$aegisoneMaxRequests = ($aegisoneMaxRequests === false || $aegisoneMaxRequests === '') ? 1000 : (int) $aegisoneMaxRequests; // 0 = unlimited

/**
 * @deprecated boot time of the worker, not of the request; use App\Runtime\RequestContext::startTime()
 */
define('APP_START', $aegisoneBootTime);

require __DIR__ . '/constants.php';
require_once APP_DIR . '/boot/kernel.php';

// Boot once. When the database is unreachable the boot is retried on the next request.
$aegisoneApp = new App(false, false, false, false);
WorkerRestart::markWorkerBoot($aegisoneBootTime);

$aegisoneHandler = static function () use ($aegisoneApp): void {
    try {
        $aegisoneApp->handle();
    } catch (Throwable $e) {
        // set_exception_handler() only runs when the worker script ends, so
        // anything that escaped App::handle() is answered here.
        $eventId = SentryTelemetry::captureException($e);
        error_log('Unhandled exception in FrankenPHP worker: ' . $e->getMessage());
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json');
            header('X-Request-ID: ' . RequestContext::id());
        }
        echo json_encode([
            'success' => false,
            'message' => 'Internal server error',
            'request_id' => RequestContext::id(),
            'event_id' => $eventId,
        ]);
    }
};

for ($aegisoneServed = 0; $aegisoneMaxRequests <= 0 || $aegisoneServed < $aegisoneMaxRequests; ++$aegisoneServed) {
    $aegisoneKeepRunning = frankenphp_handle_request($aegisoneHandler);

    // Collect cycles between requests rather than in the middle of one.
    gc_collect_cycles();

    // Recycle a worker whose heap keeps growing (leaks in plugins or large
    // responses); FrankenPHP starts a fresh one in its place.
    if ($aegisoneMaxMemoryBytes > 0 && memory_get_usage(true) > $aegisoneMaxMemoryBytes) {
        break;
    }

    if (!$aegisoneKeepRunning || WorkerRestart::isRestartRequested()) {
        break;
    }
}
