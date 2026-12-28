<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Schedules;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Schedule;

interface UpdatesSchedules
{
    /**
     * The input is validated here, and cron fields that do not form a valid expression are
     * refused.
     *
     * @param  array<string, mixed>  $input  the same fields a schedule is created with
     *
     * @throws DisplayException
     */
    public function update(Schedule $schedule, array $input): Schedule;
}
