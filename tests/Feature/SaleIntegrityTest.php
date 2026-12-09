<?php

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use App\Services\Clientes\ClienteResolver;
use App\Services\Ventas\CalculadoraVenta;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('un comprobante aceptado por SUNAT requiere nota de crédito', function () {
    $tienda = Tienda::factory()->create();
    $admin = User::factory()->create([
        'tienda_id' => $tienda->id,
        'role' => User::ROLE_ADMIN,
    ]);
    $venta = Venta::factory()->create([
        'tienda_id' => $tienda->id,
        'estado' => 'paid',
        'estado_sunat' => 'accepted',
    ]);

    $this->actingAs($admin)
        ->patch("/ventas/{$venta->id}/anular")
        ->assertForbidden();

    expect($venta->refresh()->estado)->toBe('paid')
        ->and($venta->requiresCreditNote())->toBeTrue();
});

test('solo los borradores se pueden abrir para edición', function () {
    $tienda = Tienda::factory()->create();
    $admin = User::factory()->create([
        'tienda_id' => $tienda->id,
        'role' => User::ROLE_ADMIN,
    ]);
    $emitida = Venta::factory()->create([
        'tienda_id' => $tienda->id,
        'estado' => 'paid',
    ]);

    $this->actingAs($admin)
        ->get("/ventas/{$emitida->id}/borrador")
        ->assertForbidden();
});

test('calcula y conserva el desglose fiscal de un producto gravado', function () {
    $producto = Producto::factory()->make([
        'precio' => 118,
        'tipo_afectacion_igv' => 'gravado',
        'porcentaje_igv' => 18,
    ]);

    $detalle = app(CalculadoraVenta::class)->calcularDetalle($producto, 2, 18);

    expect($detalle['valor_unitario'])->toBe(100.0)
        ->and($detalle['valor_venta'])->toBe(184.75)
        ->and($detalle['igv'])->toBe(33.25)
        ->and($detalle['total'])->toBe(218.0)
        ->and($detalle['tipo_afectacion_igv'])->toBe('gravado');
});

test('un DNI y un RUC se registran como identidades fiscales separadas', function () {
    $tienda = Tienda::factory()->create();
    $resolver = app(ClienteResolver::class);

    $persona = $resolver->resolver($tienda->id, '12345678', 'Persona de prueba', null, '1');
    $empresa = $resolver->resolver($tienda->id, '20123456789', 'Empresa de prueba', null, '6');

    expect($persona->id)->not->toBe($empresa->id)
        ->and(Cliente::query()->count())->toBe(2);
});
