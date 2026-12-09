<?php

namespace Database\Factories;

use App\Models\DetalleDevolucion;
use App\Models\DetalleVenta;
use App\Models\Devolucion;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetalleDevolucion>
 */
class DetalleDevolucionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cantidad = $this->faker->numberBetween(1, 10);
        $precioUnitario = $this->faker->randomFloat(2, 10, 300);
        $total = round($cantidad * $precioUnitario, 2);
        $valorVenta = round($total / 1.18, 2);

        return [
            'devolucion_id' => Devolucion::factory(),
            'detalle_venta_id' => DetalleVenta::factory(),
            'producto_id' => Producto::factory(),
            'cantidad' => $cantidad,
            'destino_inventario' => 'stock',
            'tipo_afectacion_igv' => 'gravado',
            'unidad_medida' => 'NIU',
            'porcentaje_igv' => 18,
            'valor_unitario' => round($precioUnitario / 1.18, 6),
            'precio_unitario' => $precioUnitario,
            'valor_venta' => $valorVenta,
            'igv' => round($total - $valorVenta, 2),
            'descuento' => 0,
            'total' => $total,
        ];
    }
}
