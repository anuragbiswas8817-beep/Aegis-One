<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Schedules;

use AegisOne\Enum\Permissions;

class DeleteScheduleRequest extends ViewScheduleRequest
{
    public function permission(): string
    {
        return Permissions::ScheduleDelete->value;
    }
}
