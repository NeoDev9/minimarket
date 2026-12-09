<?php

namespace App\Livewire\Pulse;

use App\Models\Tienda;
use App\Services\Monitoring\StorePulseMetrics;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Laravel\Pulse\Livewire\Card;
use Livewire\Attributes\Lazy;

#[Lazy]
class StoreMetrics extends Card
{
    public function render(): Renderable
    {
        [$storeMetrics, $queryTime, $runAt] = $this->remember(
            fn (): Collection => $this->storeMetrics(),
            'stores',
        );

        return View::make('livewire.pulse.store-metrics', [
            'storeMetrics' => $storeMetrics,
            'queryTime' => $queryTime,
            'runAt' => $runAt,
        ]);
    }

    /**
     * @return Collection<int, array{
     *     id: int,
     *     name: string,
     *     requests: int,
     *     errors: int,
     *     error_rate: float|null,
     *     average_duration_ms: float|null,
     *     maximum_duration_ms: float|null
     * }>
     */
    private function storeMetrics(): Collection
    {
        $requests = $this->aggregate(StorePulseMetrics::REQUESTS, 'count')->keyBy('key');
        $errors = $this->aggregate(StorePulseMetrics::SERVER_ERRORS, 'count')->keyBy('key');
        $durations = $this->aggregate(StorePulseMetrics::DURATION, ['avg', 'max'])->keyBy('key');

        return Tienda::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(function (Tienda $store) use ($requests, $errors, $durations): array {
                $key = (string) $store->getKey();
                $requestCount = (int) ($requests->get($key)->count ?? 0);
                $errorCount = (int) ($errors->get($key)->count ?? 0);
                $duration = $durations->get($key);

                return [
                    'id' => (int) $store->getKey(),
                    'name' => $store->nombre,
                    'requests' => $requestCount,
                    'errors' => $errorCount,
                    'error_rate' => $requestCount > 0 ? round(($errorCount / $requestCount) * 100, 2) : null,
                    'average_duration_ms' => isset($duration->avg) ? (float) $duration->avg : null,
                    'maximum_duration_ms' => isset($duration->max) ? (float) $duration->max : null,
                ];
            })
            ->sortByDesc('requests')
            ->values();
    }
}
