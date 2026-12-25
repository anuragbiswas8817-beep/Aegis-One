<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Schedules;

use AegisOne\Actions\Schedules\CreateSchedule;
use AegisOne\Enum\Permissions;

class StoreScheduleRequest extends ViewScheduleRequest
{
    public function permission(): string
    {
        return Permissions::ScheduleCreate->value;
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateSchedule::rules();
    }
}
