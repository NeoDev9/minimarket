<?php

namespace App\Jobs;

use App\Models\Devolucion;
use App\Services\Nubefact\NubefactCreditNoteService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class EmitirNotaCreditoJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    public int $uniqueFor = 300;

    public function __construct(
        public int $devolucionId,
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
        return "{$this->tiendaId}:{$this->devolucionId}";
    }

    public function handle(NubefactCreditNoteService $nubefact): void
    {
        $devolucion = Devolucion::withoutGlobalScopes()
            ->where('tienda_id', $this->tiendaId)
            ->findOrFail($this->devolucionId);

        if ($devolucion->estado === 'cancelled' || $devolucion->estado_sunat === 'accepted') {
            return;
        }

        $result = $nubefact->emit($devolucion);

        if (! $result['ok'] && $devolucion->fresh()?->estado_sunat === 'error') {
            throw new RuntimeException($result['message']);
        }
    }

    public function failed(?Throwable $exception): void
    {
        Devolucion::withoutGlobalScopes()
            ->where('tienda_id', $this->tiendaId)
            ->whereKey($this->devolucionId)
            ->whereNotIn('estado_sunat', ['accepted', 'rejected'])
            ->update([
                'estado_sunat' => 'error',
                'descripcion_sunat' => $exception?->getMessage() ?? 'No se pudo emitir la nota de crédito.',
            ]);
    }
}
