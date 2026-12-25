<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Schedules\CreatesScheduleTasks;
use AegisOne\Contracts\Schedules\DeletesScheduleTasks;
use AegisOne\Contracts\Schedules\UpdatesScheduleTasks;
use AegisOne\Exceptions\Service\ServiceLimitExceededException;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Http\Controllers\Api\Client\ClientApiController;
use AegisOne\Http\Requests\Api\Client\Servers\Schedules\DeleteTaskRequest;
use AegisOne\Http\Requests\Api\Client\Servers\Schedules\StoreTaskRequest;
use AegisOne\Http\Resources\Api\Client\TaskResource;
use AegisOne\Models\Schedule;
use AegisOne\Models\Server;
use AegisOne\Models\Task;

#[Group('Client API', 'Endpoints authenticated as a panel user using a client API token.')]
#[Subgroup('Server Schedules', 'Create, update, execute, delete, and manage scheduled server tasks.')]
class ScheduleTaskController extends ClientApiController
{
    private const array LIMIT_ERROR = [
        'errors' => [
            [
                'code' => 'ServiceLimitExceededException',
                'status' => '400',
                'detail' => 'Schedules may not have more than 10 tasks associated with them. Creating this task would put this schedule over the limit.',
            ],
        ],
    ];

    /**
     * Create a new task for a given schedule and store it in the database.
     *
     * @throws ServiceLimitExceededException
     */
    #[Endpoint('Create schedule task', 'Creates a task in a server schedule.')]
    #[ResponseFromResource(TaskResource::class, Task::class, description: 'Schedule task created.', resourceKey: 'schedule_task')]
    #[ScribeResponse(self::LIMIT_ERROR, status: 400, description: 'The schedule has reached its configured task limit.')]
    public function store(StoreTaskRequest $request, CreatesScheduleTasks $tasks, Server $server, Schedule $schedule): TaskResource
    {
        $task = $tasks->create($schedule, $request->actionInput());

        return TaskResource::make($task);
    }

    /**
     * Updates a given task for a server.
     */
    #[Endpoint('Update schedule task', 'Updates a task in a server schedule, including its sequence position.')]
    #[ResponseFromResource(TaskResource::class, Task::class, description: 'Schedule task updated.', resourceKey: 'schedule_task')]
    public function update(StoreTaskRequest $request, UpdatesScheduleTasks $tasks, Server $server, Schedule $schedule, Task $task): TaskResource
    {
        $task = $tasks->update($schedule, $task, $request->actionInput());

        return TaskResource::make($task);
    }

    /**
     * Delete a given task for a schedule. If there are subsequent tasks stored in the database
     * for this schedule their sequence IDs are decremented properly.
     */
    #[Endpoint('Delete schedule task', 'Deletes a task from a server schedule and compacts subsequent sequence IDs.')]
    #[ScribeResponse(status: 204, description: 'Schedule task deleted.')]
    public function delete(DeleteTaskRequest $request, DeletesScheduleTasks $tasks, Server $server, Schedule $schedule, Task $task): JsonResponse
    {
        $tasks->delete($schedule, $task);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
