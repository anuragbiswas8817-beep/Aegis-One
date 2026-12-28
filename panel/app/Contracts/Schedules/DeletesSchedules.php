<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Schedules;

use AegisOne\Models\Schedule;

interface DeletesSchedules
{
    public function delete(Schedule $schedule): void;
}
