<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use Throwable;

/** Shared endpoint-state checks for recoverable file moves. */
final class MoveRollback
{
    /**
     * Restore one recorded move without overwriting either endpoint.
     *
     * A source-only state means the original move did not happen. A
     * destination-only state is recoverable by renaming it back. Equal states
     * are ambiguous or destructive and must be surfaced to the caller.
     *
     * @param callable(string): bool $exists
     * @param callable(string, string): void $rename
     */
    public static function rollbackEntry(string $from, string $to, callable $exists, callable $rename): ?string
    {
        try {
            $fromExists = $exists($from);
            $toExists = $exists($to);
            if ($toExists && ! $fromExists) {
                $rename($to, $from);
                if (! $exists($from) || $exists($to)) {
                    return $to;
                }

                return null;
            }
            if ($fromExists === $toExists) {
                return $to;
            }
        } catch (Throwable) {
            return $to;
        }

        return null;
    }

    /** Return whether a two-phase world swap cannot be rolled back safely. */
    public static function worldSwapRollbackIncomplete(
        bool $movedPrevious,
        bool $movedStage,
        bool $targetExists,
        bool $previousExists,
        bool $stageExists,
    ): bool {
        if ($movedStage) {
            if ($movedPrevious) {
                // The old world must remain quarantined. Stage and target must
                // be complementary; restoring the old world must not hide a
                // stage that disappeared at both endpoints.
                return ! $previousExists || $stageExists === $targetExists;
            }

            return $stageExists === $targetExists;
        }
        if ($movedPrevious) {
            return $targetExists === $previousExists;
        }

        return false;
    }
}
