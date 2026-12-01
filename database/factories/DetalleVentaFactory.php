<?php

namespace Database\Factories;

use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetalleVenta>
 */
class DetalleVentaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cantidad = $this->faker->numberBetween(1, 50);
        $precioUnitario = $this->faker->randomFloat(2, 10, 500);
        $total = round($cantidad * $precioUnitario, 2);
        $valorVenta = round($total / 1.18, 2);

        return [
            'venta_id' => Venta::factory(),
            'producto_id' => Producto::factory(),
            'cantidad' => $cantidad,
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
