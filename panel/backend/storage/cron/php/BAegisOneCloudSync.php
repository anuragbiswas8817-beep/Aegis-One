<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 AegisOne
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

namespace App\Cron;

use App\App;
use App\Helpers\DemoCloudHelper;
use App\Controllers\System\CloudV1Controller;
use App\Services\AegisOneCloud\AegisOneCloudClient;

class BAegisOneCloudSync implements TimeTask
{
    public function run(): void
    {
        $cron = new Cron('aegisone-cloud-sync', '5M');
        $cron->runIfDue(static function (): void {
            try {
                if (DemoCloudHelper::isBlocked() || !(new AegisOneCloudClient())->isConfigured()) {
                    return;
                }

                CloudV1Controller::runSync();
            } catch (\Throwable $e) {
                App::getInstance(false, true)->getLogger()->error('Scheduled AegisOne Cloud sync failed: ' . $e->getMessage());
            }
        }, getenv('AEGISONE_CRON_FORCE') === '1');
    }
}
