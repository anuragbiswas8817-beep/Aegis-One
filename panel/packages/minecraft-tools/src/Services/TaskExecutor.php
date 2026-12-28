<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;

/** Extension-local handler registry; no core task or queue changes are required. */
final class TaskExecutor
{
    /** @var array<string, class-string<TaskHandler>> */
    private array $handlers = [];

    /** @param class-string<TaskHandler> $handler */
    public function register(string $type, string $handler): void
    {
        if (! is_subclass_of($handler, TaskHandler::class)) {
            throw new \InvalidArgumentException('Task handlers must implement TaskHandler.');
        }
        $this->handlers[$type] = $handler;
    }

    public function execute(MinecraftTask $task): void
    {
        $this->handler($task->type)->execute($task);
    }

    public function reconcile(MinecraftTask $task): void
    {
        $this->handler($task->type)->reconcile($task);
    }

    private function handler(string $type): TaskHandler
    {
        $class = $this->handlers[$type] ?? null;
        if ($class === null) {
            throw new \RuntimeException('No extension handler is registered for this queued task.');
        }

        return app($class);
    }
}
