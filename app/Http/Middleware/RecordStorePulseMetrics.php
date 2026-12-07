<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Monitoring\StorePulseMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordStorePulseMetrics
{
    private const STARTED_AT_ATTRIBUTE = 'pulse.store_request_started_at';

    public function __construct(private readonly StorePulseMetrics $metrics) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::STARTED_AT_ATTRIBUTE, hrtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $startedAt = $request->attributes->get(self::STARTED_AT_ATTRIBUTE);
        $user = $request->user();

        if (! is_int($startedAt) || ! $user instanceof User) {
            return;
        }

        $tiendaId = filter_var($user->tienda_id, FILTER_VALIDATE_INT);

        if (! is_int($tiendaId) || $tiendaId < 1) {
            return;
        }

        $durationMilliseconds = max(1, (int) ceil((hrtime(true) - $startedAt) / 1_000_000));

        $this->metrics->record($tiendaId, $response->getStatusCode(), $durationMilliseconds);
    }
}
