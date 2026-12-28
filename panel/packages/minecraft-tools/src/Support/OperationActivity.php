<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use AegisOne\Facades\Activity;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Models\MinecraftOperation;

/** Writes operation changes to the server activity feed without exposing download URLs. */
final class OperationActivity
{
    public static function log(
        MinecraftOperation $operation,
        string $event,
        ?User $actor = null,
        ?string $description = null,
    ): void {
        $actor ??= $operation->requestedBy;
        $entry = Activity::event('server:minecraft-tools.'.$event)
            ->subject($operation->server)
            ->description($description ?? sprintf(
                'Minecraft Tools %s %s (%s).',
                $event,
                $operation->file_name,
                $operation->status,
            ))
            ->property([
                'operation_id' => (string) $operation->id,
                'provider' => $operation->provider,
                'project' => $operation->project_name,
                'version' => $operation->version_name,
                'file' => $operation->file_name,
                'directory' => $operation->directory,
                'status' => $operation->status,
            ]);

        if ($actor instanceof User) {
            $entry->actor($actor);
        } else {
            $entry->anonymous();
        }

        $entry->log();
    }
}
