<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Telemetry;

interface SendsTelemetry
{
    public function send(): void;
}
