<?php

namespace App\Services\Ventas;

use App\Models\Producto;
use InvalidArgumentException;

class CalculadoraVenta
{
    /**
     * @return array{
     *     producto_id: int,
     *     cantidad: int,
     *     tipo_afectacion_igv: string,
     *     unidad_medida: string,
     *     porcentaje_igv: float,
     *     valor_unitario: float,
     *     precio_unitario: float,
     *     valor_venta: float,
     *     igv: float,
     *     descuento: float,
     *     total: float
     * }
     */
    public function calcularDetalle(Producto $producto, int $cantidad, float $descuento = 0): array
    {
        if ($cantidad < 1) {
            throw new InvalidArgumentException('La cantidad debe ser al menos uno.');
        }

        $precioUnitario = round((float) $producto->precio, 2);
        $importeBruto = round($precioUnitario * $cantidad, 2);
        $descuento = round($descuento, 2);

        if ($descuento < 0 || $descuento > $importeBruto) {
            throw new InvalidArgumentException('El descuento debe estar entre cero y el importe bruto.');
        }

        $tipoAfectacion = (string) $producto->tipo_afectacion_igv;
        $porcentajeIgv = $tipoAfectacion === 'gravado'
            ? (float) $producto->porcentaje_igv
            : 0.0;
        $tasaIgv = $porcentajeIgv / 100;
        $total = round($importeBruto - $descuento, 2);
        $valorUnitario = $tipoAfectacion === 'gravado'
            ? round($precioUnitario / (1 + $tasaIgv), 6)
            : $precioUnitario;
        $valorVenta = $tipoAfectacion === 'gravado'
            ? round($total / (1 + $tasaIgv), 2)
            : $total;
        $igv = $tipoAfectacion === 'gravado'
            ? round($total - $valorVenta, 2)
            : 0.0;

        return [
            'producto_id' => $producto->id,
            'cantidad' => $cantidad,
            'tipo_afectacion_igv' => $tipoAfectacion,
            'unidad_medida' => (string) $producto->unidad_medida,
            'porcentaje_igv' => $porcentajeIgv,
            'valor_unitario' => $valorUnitario,
            'precio_unitario' => $precioUnitario,
            'valor_venta' => $valorVenta,
            'igv' => $igv,
            'descuento' => $descuento,
            'total' => $total,
        ];
    }
}
