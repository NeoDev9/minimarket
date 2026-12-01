<?php

namespace App\Jobs;

use App\Models\Venta;
use App\Services\Nubefact\NubefactService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class EmitirComprobanteJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    public int $uniqueFor = 300;

    public function __construct(
        public int $ventaId,
        public int $tiendaId,
    ) {
        $this->onQueue('nubefact');
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function uniqueId(): string
    {
        return "{$this->tiendaId}:{$this->ventaId}";
    }

    public function handle(NubefactService $nubefact): void
    {
        $venta = Venta::withoutGlobalScopes()
            ->where('tienda_id', $this->tiendaId)
            ->findOrFail($this->ventaId);

        if ($venta->estado === 'cancelled' || $venta->estado_sunat === 'accepted') {
            return;
        }

        $result = $nubefact->emit($venta);

        if (! $result['ok'] && $venta->fresh()?->estado_sunat === 'error') {
            throw new RuntimeException($result['message']);
        }
    }

    public function failed(?Throwable $exception): void
    {
        Venta::withoutGlobalScopes()
            ->where('tienda_id', $this->tiendaId)
            ->whereKey($this->ventaId)
            ->whereNotIn('estado_sunat', ['accepted', 'rejected'])
            ->update([
                'estado_sunat' => 'error',
                'descripcion_sunat' => $exception?->getMessage() ?? 'No se pudo emitir el comprobante.',
            ]);
    }
}
