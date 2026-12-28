<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;

/** Implemented by each extension feature that uses the shared task queue. */
interface TaskHandler
{
    public function execute(MinecraftTask $task): void;

    public function reconcile(MinecraftTask $task): void;
}
