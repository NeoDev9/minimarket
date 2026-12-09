<?php

namespace App\Services\Devoluciones;

use App\Models\DetalleVenta;
use Illuminate\Support\Collection;
use stdClass;

class CalculadoraDevolucion
{
    /**
     * Copy the fiscal values of the original line proportionally.
     *
     * @param  Collection<int, stdClass>  $devolucionesPrevias
     * @return array<string, int|float|string>
     */
    public function calcular(DetalleVenta $detalle, int $cantidad, Collection $devolucionesPrevias): array
    {
        $cantidadDevuelta = (int) $devolucionesPrevias->sum('cantidad');
        $cantidadDisponible = (int) $detalle->cantidad - $cantidadDevuelta;

        if ($cantidad <= 0 || $cantidad > $cantidadDisponible) {
            throw new \InvalidArgumentException('La cantidad a devolver no está disponible.');
        }

        $esSaldoFinal = $cantidad === $cantidadDisponible;

        return [
            'cantidad' => $cantidad,
            'tipo_afectacion_igv' => (string) $detalle->tipo_afectacion_igv,
            'unidad_medida' => (string) $detalle->unidad_medida,
            'porcentaje_igv' => (float) $detalle->porcentaje_igv,
            'valor_unitario' => (float) $detalle->valor_unitario,
            'precio_unitario' => (float) $detalle->precio_unitario,
            'valor_venta' => $this->importe($detalle, $devolucionesPrevias, 'valor_venta', $cantidad, $esSaldoFinal),
            'igv' => $this->importe($detalle, $devolucionesPrevias, 'igv', $cantidad, $esSaldoFinal),
            'descuento' => $this->importe($detalle, $devolucionesPrevias, 'descuento', $cantidad, $esSaldoFinal),
            'total' => $this->importe($detalle, $devolucionesPrevias, 'total', $cantidad, $esSaldoFinal),
        ];
    }

    /** @param Collection<int, stdClass> $devolucionesPrevias */
    private function importe(
        DetalleVenta $detalle,
        Collection $devolucionesPrevias,
        string $campo,
        int $cantidad,
        bool $esSaldoFinal,
    ): float {
        $importeOriginal = (float) $detalle->{$campo};
        $importeDevuelto = (float) $devolucionesPrevias->sum($campo);

        if ($esSaldoFinal) {
            return round(max(0, $importeOriginal - $importeDevuelto), 2);
        }

        return round($importeOriginal * $cantidad / (int) $detalle->cantidad, 2);
    }
}
