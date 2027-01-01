<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 MythicalSystems Studios
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

namespace App\Tests\Services\NodeAlerts;

use PHPUnit\Framework\TestCase;
use App\Helpers\AegisOneQuilldProbe;
use App\Services\NodeAlerts\WebspaceUptimeService;

class WebspaceUptimePureTest extends TestCase
{
    public function testClassify(): void
    {
        $this->assertSame('up', WebspaceUptimeService::classify(['ok' => true]));
        $this->assertSame('down', WebspaceUptimeService::classify(['ok' => false]));
        $this->assertSame('unknown', WebspaceUptimeService::classify(['ok' => null]));
        $this->assertSame('paused', WebspaceUptimeService::classify(['ok' => false, 'suspended' => true]));
        $this->assertSame('paused', WebspaceUptimeService::classify(['ok' => false, 'status' => 'installing']));
        $this->assertSame('paused', WebspaceUptimeService::classify(['ok' => false, 'expected_state' => 'stopped']));
    }

    public function testPercentNeverHidesAnOutage(): void
    {
        $this->assertNull(WebspaceUptimeService::percent(0, 0));
        $this->assertSame(100.0, WebspaceUptimeService::percent(10, 0));
        $this->assertSame(99.99, WebspaceUptimeService::percent(999999, 1));
        $this->assertSame(0.0, WebspaceUptimeService::percent(0, 3));
    }

    public function testDaemonResponses(): void
    {
        $this->assertTrue(AegisOneQuilldProbe::parseWebspaceHealth(200, '[]')['online']);
        $old = AegisOneQuilldProbe::parseWebspaceHealth(404, '');
        $this->assertTrue($old['online']);
        $this->assertFalse($old['supported']);
        foreach ([[401, ''], [500, ''], [200, '<html>'], [200, '{"error":"x"}']] as [$status, $body]) {
            $this->assertFalse(AegisOneQuilldProbe::parseWebspaceHealth($status, $body)['online']);
        }
    }
}
