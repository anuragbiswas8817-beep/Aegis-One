<?php

declare(strict_types=1);

namespace AegisOne\Actions\Schedules;

use AegisOne\Contracts\Schedules\DeletesSchedules;
use AegisOne\Facades\Activity;
use AegisOne\Models\Schedule;

final class DeleteSchedule implements DeletesSchedules
{
    public function delete(Schedule $schedule): void
    {
        $schedule->delete();

        Activity::event('server:schedule.delete')->subject($schedule->server, $schedule)->property('name', $schedule->name)->log();
    }
}
