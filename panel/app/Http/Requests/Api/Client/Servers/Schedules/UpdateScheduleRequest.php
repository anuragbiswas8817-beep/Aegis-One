<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Schedules;

use AegisOne\Enum\Permissions;

class UpdateScheduleRequest extends StoreScheduleRequest
{
    public function permission(): string
    {
        return Permissions::ScheduleUpdate->value;
    }
}
