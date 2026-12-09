<?php

namespace App\Services\Numeracion;

use App\Models\Consecutivo;
use Illuminate\Support\Facades\DB;

class NumeracionService
{
    public function siguiente(
        int $tiendaId,
        string $tipo,
        string $clave,
        int $valorInicial = 0,
    ): int {
        return DB::transaction(function () use ($tiendaId, $tipo, $clave, $valorInicial): int {
            DB::table('consecutivos')->insertOrIgnore([
                'tienda_id' => $tiendaId,
                'tipo' => $tipo,
                'clave' => $clave,
                'ultimo_numero' => $valorInicial,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $consecutivo = Consecutivo::query()
                ->where('tienda_id', $tiendaId)
                ->where('tipo', $tipo)
                ->where('clave', $clave)
                ->lockForUpdate()
                ->firstOrFail();

            $siguiente = max($consecutivo->ultimo_numero, $valorInicial) + 1;

            $consecutivo->forceFill([
                'ultimo_numero' => $siguiente,
            ])->save();

            return $siguiente;
        }, attempts: 5);
    }
}
