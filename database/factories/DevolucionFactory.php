<?php

namespace Database\Factories;

use App\Models\Devolucion;
use App\Models\Tienda;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Devolucion>
 */
class DevolucionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = $this->faker->unique()->numberBetween(1, 99999999);

        return [
            'tienda_id' => Tienda::factory(),
            'venta_id' => Venta::factory(),
            'numero_devolucion' => 'RET-'.strtoupper($this->faker->unique()->bothify('????-####')),
            'fecha_devolucion' => $this->faker->dateTimeBetween('-15 days', 'now'),
            'estado' => 'confirmed',
            'estado_sunat' => 'pending',
            'tipo_nota_credito' => '07',
            'serie' => 'BC01',
            'numero' => $numero,
            'numero_comprobante' => sprintf('BC01-%08d', $numero),
            'moneda' => 'PEN',
            'total' => 0,
            'motivo' => $this->faker->sentence(4),
            'metodo_reembolso' => 'yape',
            'estado_reembolso' => 'pending',
            'notas' => $this->faker->optional()->text(120),
        ];
    }
}
