<?php

namespace App\Services\Inventario;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleDevolucion;
use App\Models\Devolucion;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    /**
     * Register the stock entry of a received purchase line.
     */
    public function entradaCompra(Compra $compra, DetalleCompra $detalle, int $cantidad, ?float $costoUnitario = null): void
    {
        if ($cantidad <= 0) {
            return;
        }

        DB::transaction(function () use ($compra, $detalle, $cantidad, $costoUnitario) {
            $producto = Producto::withoutGlobalScopes()
                ->where('tienda_id', $compra->tienda_id)
                ->lockForUpdate()
                ->findOrFail($detalle->producto_id);
            $costo = $costoUnitario ?? (float) $detalle->precio_unitario;
            $stockAnterior = (int) $producto->stock;
            $nuevoStock = $stockAnterior + $cantidad;
            $costoAnterior = (float) ($producto->costo ?? 0);
            $nuevoCosto = $nuevoStock > 0
                ? round((($stockAnterior * $costoAnterior) + ($cantidad * $costo)) / $nuevoStock, 2)
                : $costo;

            $producto->forceFill([
                'stock' => $nuevoStock,
                'costo' => $nuevoCosto,
            ])->save();

            $this->crearMovimiento(
                $producto,
                'entrada_compra',
                'entrada',
                $cantidad,
                $costo,
                'compra',
                $compra->id,
                'Recepción de compra',
            );
        });
    }

    public function entradaDevolucion(Devolucion $devolucion, DetalleDevolucion $detalle): void
    {
        $this->ajustar(
            (int) $devolucion->tienda_id,
            (int) $detalle->producto_id,
            (int) $detalle->cantidad,
            'entrada_devolucion',
            'entrada',
            null,
            'devolucion',
            $devolucion->id,
            'Devolución de cliente',
        );
    }

    public function revertirEntradaDevolucion(Devolucion $devolucion, DetalleDevolucion $detalle): void
    {
        $this->ajustar(
            (int) $devolucion->tienda_id,
            (int) $detalle->producto_id,
            -(int) $detalle->cantidad,
            'salida_reversion_devolucion',
            'salida',
            null,
            'devolucion',
            $devolucion->id,
            'Anulación de devolución',
        );
    }

    public function entradaManual(Producto $producto, int $cantidad, string $motivo, ?string $notas = null): void
    {
        $this->ajustar($producto->tienda_id, $producto->id, $cantidad, 'entrada_manual', 'entrada', null, 'ajuste', null, $motivo, $notas);
    }

    public function salidaManual(Producto $producto, int $cantidad, string $motivo, ?string $notas = null): void
    {
        $this->ajustar($producto->tienda_id, $producto->id, -$cantidad, 'salida_manual', 'salida', null, 'ajuste', null, $motivo, $notas);
    }

    public function salidaVenta(Venta $venta): void
    {
        $this->sincronizarVenta($venta, true);
    }

    public function tieneSalidaVenta(Venta $venta): bool
    {
        return MovimientoInventario::query()
            ->withoutGlobalScopes()
            ->where('tienda_id', $venta->tienda_id)
            ->where('referencia_tipo', 'venta')
            ->where('referencia_id', $venta->id)
            ->where('tipo', 'salida_venta')
            ->exists();
    }

    public function entradaAnulacion(Venta $venta): void
    {
        $this->sincronizarVenta($venta, false);
    }

    /**
     * Reconcile the inventory ledger with the current sale items.
     */
    public function sincronizarVenta(Venta $venta, bool $descontarStock): void
    {
        $venta->load('detalles');

        /** @var array<int, int> $impactoDeseado */
        $impactoDeseado = [];

        if ($descontarStock) {
            foreach ($venta->detalles as $detalle) {
                $productoId = (int) $detalle->producto_id;
                $impactoDeseado[$productoId] = ($impactoDeseado[$productoId] ?? 0) - (int) $detalle->cantidad;
            }
        }

        /** @var array<int, int> $impactoActual */
        $impactoActual = DB::table('movimientos_inventario')
            ->where('tienda_id', $venta->tienda_id)
            ->where('referencia_tipo', 'venta')
            ->where('referencia_id', $venta->id)
            ->select('producto_id')
            ->selectRaw("SUM(CASE WHEN direccion = 'entrada' THEN cantidad ELSE -cantidad END) AS impacto")
            ->groupBy('producto_id')
            ->pluck('impacto', 'producto_id')
            ->map(fn (mixed $impacto): int => (int) $impacto)
            ->all();

        $productoIds = array_values(array_unique([
            ...array_keys($impactoDeseado),
            ...array_keys($impactoActual),
        ]));
        sort($productoIds, SORT_NUMERIC);

        foreach ($productoIds as $productoId) {
            $diferencia = ($impactoDeseado[$productoId] ?? 0) - ($impactoActual[$productoId] ?? 0);

            if ($diferencia === 0) {
                continue;
            }

            $detalle = $venta->detalles->firstWhere('producto_id', $productoId);
            $esEntrada = $diferencia > 0;

            $this->ajustar(
                (int) $venta->tienda_id,
                (int) $productoId,
                $diferencia,
                $esEntrada ? 'entrada_reversion_venta' : 'salida_venta',
                $esEntrada ? 'entrada' : 'salida',
                $detalle !== null ? (float) $detalle->precio_unitario : null,
                'venta',
                $venta->id,
                $esEntrada ? 'Reversión o ajuste de venta' : 'Venta',
            );
        }
    }

    private function ajustar(
        int $tiendaId,
        int $productoId,
        int $cantidad,
        string $tipo,
        string $direccion,
        ?float $costoUnitario,
        ?string $referenciaTipo,
        ?int $referenciaId,
        ?string $motivo,
        ?string $notas = null,
    ): void {
        DB::transaction(function () use ($tiendaId, $productoId, $cantidad, $tipo, $direccion, $costoUnitario, $referenciaTipo, $referenciaId, $motivo, $notas) {
            $producto = Producto::withoutGlobalScopes()
                ->where('tienda_id', $tiendaId)
                ->lockForUpdate()
                ->findOrFail($productoId);
            $nuevoStock = (int) $producto->stock + $cantidad;

            if ($nuevoStock < 0) {
                throw ValidationException::withMessages([
                    'stock' => "Stock insuficiente de {$producto->nombre}.",
                ]);
            }

            $producto->forceFill(['stock' => $nuevoStock])->save();

            $this->crearMovimiento(
                $producto,
                $tipo,
                $direccion,
                abs($cantidad),
                $costoUnitario,
                $referenciaTipo,
                $referenciaId,
                $motivo,
                $notas,
            );
        });
    }

    private function crearMovimiento(
        Producto $producto,
        string $tipo,
        string $direccion,
        int $cantidad,
        ?float $costoUnitario,
        ?string $referenciaTipo,
        ?int $referenciaId,
        ?string $motivo,
        ?string $notas = null,
    ): void {
        MovimientoInventario::create([
            'tienda_id' => $producto->tienda_id,
            'producto_id' => $producto->id,
            'tipo' => $tipo,
            'direccion' => $direccion,
            'cantidad' => $cantidad,
            'costo_unitario' => $costoUnitario,
            'referencia_tipo' => $referenciaTipo,
            'referencia_id' => $referenciaId,
            'motivo' => $motivo,
            'notas' => $notas,
            'user_id' => auth()->id(),
        ]);
    }
}
