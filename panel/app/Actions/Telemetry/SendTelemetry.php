<?php

declare(strict_types=1);

namespace AegisOne\Actions\Telemetry;

use Exception;
use Illuminate\Support\Facades\Http;
use AegisOne\Contracts\Telemetry\SendsTelemetry;
use AegisOne\Services\Telemetry\TelemetryCollectionService;

final readonly class SendTelemetry implements SendsTelemetry
{
    public function __construct(private TelemetryCollectionService $telemetry) {}

    public function send(): void
    {
        try {
            $data = $this->telemetry->collect();
        } catch (Exception) {
            return;
        }

        try {
            Http::timeout(5)->post('https://telemetry.aegisone.io', $data);
        } catch (Exception) {
            return;
        }
    }
}
