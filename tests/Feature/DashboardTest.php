<?php

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the store dashboard exposes chart data for the current month', function () {
    $tienda = Tienda::factory()->create();

    $user = User::factory()->create([
        'rol' => User::ROLE_ADMIN,
        'tienda_id' => $tienda->id,
    ]);

    $categoria = Categoria::factory()->create([
        'tienda_id' => $tienda->id,
        'nombre' => 'Bebidas',
    ]);

    $producto = Producto::factory()->create([
        'tienda_id' => $tienda->id,
        'categoria_id' => $categoria->id,
        'nombre' => 'Agua',
    ]);

    Producto::factory()->create([
        'tienda_id' => $tienda->id,
        'categoria_id' => $categoria->id,
    ]);

    $cliente = Cliente::factory()->create([
        'tienda_id' => $tienda->id,
    ]);

    $venta = Venta::factory()->create([
        'tienda_id' => $tienda->id,
        'cliente_id' => $cliente->id,
        'fecha_emision' => today(),
        'estado' => 'paid',
        'metodo_pago' => 'efectivo',
        'total' => 100,
    ]);

    DetalleVenta::factory()->create([
        'venta_id' => $venta->id,
        'producto_id' => $producto->id,
        'cantidad' => 3,
        'precio_unitario' => 10,
        'total' => 30,
    ]);

    Venta::factory()->create([
        'tienda_id' => $tienda->id,
        'cliente_id' => $cliente->id,
        'fecha_emision' => today(),
        'estado' => 'cancelled',
        'total' => 999,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('dailySalesChart.dates', today()->day)
            ->has('dailySalesChart.amounts', today()->day)
            ->where('dailySalesChart.amounts.'.(today()->day - 1), 100)
            ->has('categoryDistribution.categories', 1)
            ->where('categoryDistribution.categories.0.name', 'Bebidas')
            ->where('categoryDistribution.categories.0.value', 30)
            ->has('paymentMethodsChart.categories', 1)
            ->where('paymentMethodsChart.categories.0.name', 'Efectivo')
            ->where('paymentMethodsChart.categories.0.value', 100)
            ->has('topProductsChart.products', 1)
            ->where('topProductsChart.products.0', 'Agua')
            ->where('topProductsChart.quantities.0', 3)
        );
});

test('the category chart groups everything beyond ten categories into others', function () {
    $tienda = Tienda::factory()->create();

    $user = User::factory()->create([
        'rol' => User::ROLE_ADMIN,
        'tienda_id' => $tienda->id,
    ]);

    $cliente = Cliente::factory()->create([
        'tienda_id' => $tienda->id,
    ]);

    $venta = Venta::factory()->create([
        'tienda_id' => $tienda->id,
        'cliente_id' => $cliente->id,
        'fecha_emision' => today(),
        'estado' => 'paid',
        'total' => 2100,
    ]);

    foreach (range(1, 21) as $index) {
        $categoria = Categoria::factory()->create([
            'tienda_id' => $tienda->id,
            'nombre' => 'Categoria '.$index,
        ]);

        $producto = Producto::factory()->create([
            'tienda_id' => $tienda->id,
            'categoria_id' => $categoria->id,
            'sku' => 'SKU-'.$index,
        ]);

        DetalleVenta::factory()->create([
            'venta_id' => $venta->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'total' => 100,
        ]);
    }

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('categoryDistribution.categories', 11)
            ->where('categoryDistribution.categories.10.name', 'Otros')
            ->where('categoryDistribution.categories.10.value', 1100)
        );
});
