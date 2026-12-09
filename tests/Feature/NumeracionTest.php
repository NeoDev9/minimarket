<?php

use App\Models\Tienda;
use App\Services\Numeracion\NumeracionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('la numeración fiscal es consecutiva por tienda serie y tipo', function () {
    $tienda = Tienda::factory()->create();
    $numeracion = app(NumeracionService::class);

    $primero = $numeracion->siguiente($tienda->id, 'boleta', 'B001');
    $segundo = $numeracion->siguiente($tienda->id, 'boleta', 'B001');
    $otraSerie = $numeracion->siguiente($tienda->id, 'boleta', 'B002');

    expect($primero)->toBe(1)
        ->and($segundo)->toBe(2)
        ->and($otraSerie)->toBe(1);
});

test('cada tienda mantiene su propia numeración', function () {
    $primeraTienda = Tienda::factory()->create();
    $segundaTienda = Tienda::factory()->create();
    $numeracion = app(NumeracionService::class);

    $numeracion->siguiente($primeraTienda->id, 'factura', 'F001', 24);

    expect($numeracion->siguiente($primeraTienda->id, 'factura', 'F001'))->toBe(26)
        ->and($numeracion->siguiente($segundaTienda->id, 'factura', 'F001'))->toBe(1);
});
