<?php

namespace App\Services\Monitoring;

use Laravel\Pulse\Facades\Pulse;

class StorePulseMetrics
{
    public const REQUESTS = 'store_request';

    public const SERVER_ERRORS = 'store_server_error';

    public const DURATION = 'store_request_duration_ms';

    public function record(int $tiendaId, int $statusCode, int $durationMilliseconds): void
    {
        $key = (string) $tiendaId;

        Pulse::record(self::REQUESTS, $key, 1)
            ->count();

        Pulse::record(self::DURATION, $key, $durationMilliseconds)
            ->avg()
            ->max();

        if ($statusCode >= 500) {
            Pulse::record(self::SERVER_ERRORS, $key, 1)
                ->count();
        }
    }
}
