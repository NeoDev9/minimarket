<?php

namespace App\Services\Devoluciones;

use App\Models\DetalleVenta;
use App\Models\Venta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class ReturnableSaleService
{
    public function buscar(int $tiendaId, string $tipoComprobante, string $comprobante): Venta
    {
        [$serie, $numero] = $this->normalizar($tipoComprobante, $comprobante);

        $venta = Venta::withoutGlobalScopes()
            ->with(['cliente', 'detalles.producto'])
            ->where('tienda_id', $tiendaId)
            ->where('tipo_comprobante', $tipoComprobante)
            ->where('serie', $serie)
            ->where('numero', $numero)
            ->first();

        if (! $venta) {
            throw ValidationException::withMessages([
                'comprobante' => 'No se encontró un comprobante que pueda devolverse.',
            ]);
        }

        $this->validarElegibilidad($venta);

        return $venta;
    }

    public function validarElegibilidad(Venta $venta): void
    {
        $this->validarComprobante($venta);

        if ($this->itemsDisponibles($venta)->isEmpty()) {
            $this->rechazar('El comprobante ya fue devuelto por completo.');
        }
    }

    public function validarComprobante(Venta $venta): void
    {
        if ($venta->estado !== 'paid') {
            $this->rechazar('La venta no está pagada.');
        }

        if (! in_array($venta->tipo_comprobante, ['factura', 'boleta'], true)) {
            $this->rechazar('Las ventas sin comprobante electrónico no generan nota de crédito.');
        }

        if ($venta->estado_sunat !== 'accepted') {
            $this->rechazar('El comprobante debe estar aceptado por SUNAT antes de devolverlo.');
        }
    }

    /** @return Collection<int, array{sale_item_id: int, product_id: int, product_name: string, quantity: int, returned_quantity: int, available_quantity: int<1, max>, unit_price: float, tax_affectation_type: string}> */
    public function itemsDisponibles(Venta $venta): Collection
    {
        $venta->loadMissing('detalles.producto');
        $devueltos = $this->detallesDevueltos($venta->id);

        return $venta->detalles->map(function (DetalleVenta $detalle) use ($devueltos): array {
            $cantidadDevuelta = (int) $devueltos->get($detalle->id, collect())->sum('cantidad');

            return [
                'sale_item_id' => $detalle->id,
                'product_id' => $detalle->producto_id,
                'product_name' => $detalle->producto->nombre,
                'quantity' => (int) $detalle->cantidad,
                'returned_quantity' => $cantidadDevuelta,
                'available_quantity' => max(0, (int) $detalle->cantidad - $cantidadDevuelta),
                'unit_price' => (float) $detalle->precio_unitario,
                'tax_affectation_type' => (string) $detalle->tipo_afectacion_igv,
            ];
        })->filter(fn (array $item): bool => $item['available_quantity'] > 0)->values();
    }

    /** @return Collection<int, Collection<int, stdClass>> */
    public function detallesDevueltos(int $ventaId): Collection
    {
        return collect(DB::table('detalle_devoluciones')
            ->join('devoluciones', 'devoluciones.id', '=', 'detalle_devoluciones.devolucion_id')
            ->where('devoluciones.venta_id', $ventaId)
            ->where('devoluciones.estado', '!=', 'cancelled')
            ->select('detalle_devoluciones.*')
            ->get())
            ->groupBy('detalle_venta_id')
            ->mapWithKeys(fn (Collection $detalles, int|string $detalleVentaId): array => [
                (int) $detalleVentaId => $detalles,
            ]);
    }

    /** @return array<string, mixed> */
    public function presentar(Venta $venta): array
    {
        return [
            'id' => $venta->id,
            'document_type' => $venta->tipo_comprobante,
            'invoice_number' => $venta->numero_comprobante,
            'invoice_date' => $venta->fecha_emision->format('Y-m-d'),
            'customer' => $venta->cliente_nombre,
            'payment_method' => $venta->metodo_pago,
            'currency' => $venta->moneda,
            'total' => (float) $venta->total,
            'items' => $this->itemsDisponibles($venta)->all(),
        ];
    }

    /** @return array{0: string, 1: int} */
    private function normalizar(string $tipoComprobante, string $comprobante): array
    {
        $normalizado = strtoupper(trim($comprobante));
        $normalizado = preg_replace('/\s+/', '', $normalizado) ?? '';

        if (! preg_match('/^([FB][A-Z0-9]{3})-?0*(\d{1,8})$/', $normalizado, $coincidencias)) {
            throw ValidationException::withMessages([
                'comprobante' => 'Usa el formato de serie y número, por ejemplo B001-25.',
            ]);
        }

        $prefijoEsperado = $tipoComprobante === 'factura' ? 'F' : 'B';

        if (! str_starts_with($coincidencias[1], $prefijoEsperado)) {
            throw ValidationException::withMessages([
                'comprobante' => 'La serie no corresponde al tipo de comprobante seleccionado.',
            ]);
        }

        return [$coincidencias[1], (int) $coincidencias[2]];
    }

    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['comprobante' => $mensaje]);
    }
}
