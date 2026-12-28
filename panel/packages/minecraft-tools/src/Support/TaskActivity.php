<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use AegisOne\Facades\Activity;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;

/** Activity entries contain no credentials, signed URLs, payloads, or queue tokens. */
final class TaskActivity
{
    public static function log(MinecraftTask $task, string $event, ?User $actor = null, ?string $message = null): void
    {
        $actor ??= $task->requestedBy;
        $entry = Activity::event('server:minecraft-tools.task.'.$event)
            ->subject($task->server)
            ->description($message ?? sprintf('Minecraft extension task %s is %s.', $task->type, $task->status))
            ->property([
                'task_id' => (string) $task->id,
                'task_uuid' => $task->uuid,
                'type' => $task->type,
                'status' => $task->status,
            ]);
        if ($actor instanceof User) {
            $entry->actor($actor);
        } else {
            $entry->anonymous();
        }
        $entry->log();
    }
}
