<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Tests\Unit;

use PHPUnit\Framework\TestCase;
use AegisOneExtensions\MinecraftTools\Support\MoveRollback;

final class MoveRollbackTest extends TestCase
{
    public function testDestinationOnlyStateIsRenamedBack(): void
    {
        $nodes = ['/quarantine/world' => 'old'];

        $error = $this->rollback($nodes);

        self::assertNull($error);
        self::assertTrue(array_key_exists('/world', $nodes));
        self::assertFalse(array_key_exists('/quarantine/world', $nodes));
    }

    public function testBothEndpointsMissingIsAnError(): void
    {
        $nodes = [];

        self::assertSame('/quarantine/world', $this->rollback($nodes));
    }

    public function testBothEndpointsPresentIsRefusedWithoutOverwrite(): void
    {
        $nodes = ['/world' => 'new', '/quarantine/world' => 'old'];

        self::assertSame('/quarantine/world', $this->rollback($nodes));
        self::assertTrue(array_key_exists('/world', $nodes));
        self::assertTrue(array_key_exists('/quarantine/world', $nodes));
    }

    public function testUnmovedSourceIsLeftAlone(): void
    {
        $nodes = ['/world' => 'old'];
        $called = false;
        $rename = function () use (&$called): void { $called = true; };

        self::assertNull($this->rollback($nodes, $rename));
        self::assertFalse($called);
        self::assertTrue(array_key_exists('/world', $nodes));
    }

    public function testSuccessfulReturnFromNoOpRenameIsStillAnError(): void
    {
        $nodes = ['/quarantine/world' => 'old'];
        $rename = function (): void {};

        self::assertSame('/quarantine/world', $this->rollback($nodes, $rename));
        self::assertFalse(array_key_exists('/world', $nodes));
        self::assertTrue(array_key_exists('/quarantine/world', $nodes));
    }

    public function testWorldSwapStageLossIsNotHiddenByRestoringPreviousWorld(): void
    {
        self::assertTrue(MoveRollback::worldSwapRollbackIncomplete(true, true, false, true, false));
    }

    public function testWorldSwapAcceptsComplementaryEndpointStates(): void
    {
        self::assertFalse(MoveRollback::worldSwapRollbackIncomplete(true, true, true, true, false));
        self::assertFalse(MoveRollback::worldSwapRollbackIncomplete(true, true, false, true, true));
        self::assertFalse(MoveRollback::worldSwapRollbackIncomplete(false, true, true, false, false));
    }

    public function testWorldSwapPreviousOnlyLossIsAnError(): void
    {
        self::assertTrue(MoveRollback::worldSwapRollbackIncomplete(true, false, false, false, true));
        self::assertTrue(MoveRollback::worldSwapRollbackIncomplete(true, false, true, true, true));
    }

    /** @param array<string, string> $nodes @param callable|null $rename */
    private function rollback(array &$nodes, ?callable $rename = null): ?string
    {
        $exists = function (string $path) use (&$nodes): bool {
            return array_key_exists($path, $nodes);
        };
        $rename ??= function (string $from, string $to) use (&$nodes): void {
            $nodes[$to] = $nodes[$from];
            unset($nodes[$from]);
        };

        return MoveRollback::rollbackEntry('/world', '/quarantine/world', $exists, $rename);
    }
}
