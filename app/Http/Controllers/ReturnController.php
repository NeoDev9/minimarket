<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelReturnRequest;
use App\Http\Requests\ConfirmReturnRefundRequest;
use App\Http\Requests\SaleReturnRequest;
use App\Jobs\EmitirNotaCreditoJob;
use App\Models\DetalleVenta;
use App\Models\Devolucion;
use App\Models\Venta;
use App\Services\Caja\CajaService;
use App\Services\Devoluciones\CalculadoraDevolucion;
use App\Services\Devoluciones\ReturnableSaleService;
use App\Services\Inventario\InventarioService;
use App\Services\Nubefact\NubefactCreditNoteService;
use App\Services\Numeracion\NumeracionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReturnController extends Controller
{
    use AuthorizesRequests;

    public function index(): Response
    {
        $this->authorize('viewAny', Devolucion::class);

        return Inertia::render('Returns/Index', [
            'returns' => Devolucion::query()
                ->with('venta')
                ->withCount('detalles')
                ->latest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Devolucion $devolucion): array => [
                    'id' => $devolucion->id,
                    'sale_id' => $devolucion->venta_id,
                    'return_number' => $devolucion->numero_devolucion,
                    'credit_note_number' => $devolucion->numero_comprobante,
                    'invoice_number' => $devolucion->venta->numero_comprobante,
                    'return_date' => $devolucion->fecha_devolucion->format('Y-m-d'),
                    'items_count' => $devolucion->detalles_count,
                    'total' => (float) $devolucion->total,
                    'reason' => $devolucion->motivo,
                    'refund_method' => $devolucion->metodo_reembolso,
                    'refund_status' => $devolucion->estado_reembolso,
                    'status' => $devolucion->estado,
                    'sunat_status' => $devolucion->estado_sunat,
                    'sunat_description' => $devolucion->descripcion_sunat,
                ]),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Devolucion::class);

        return Inertia::render('Returns/Create');
    }

    public function store(
        SaleReturnRequest $request,
        ReturnableSaleService $returnableSales,
        CalculadoraDevolucion $calculadora,
        InventarioService $inventario,
        CajaService $caja,
        NumeracionService $numeracion,
        NubefactCreditNoteService $notasCredito,
    ): RedirectResponse {
        $this->authorize('create', Devolucion::class);

        $data = $request->validated();
        $user = $request->user();
        $tiendaId = (int) $user->tienda_id;
        $metodoReembolso = (string) $data['metodo_reembolso'];
        $sesion = $metodoReembolso === 'efectivo'
            ? $caja->sesionAbierta($tiendaId, $user->id)
            : null;

        if ($metodoReembolso === 'efectivo' && ! $sesion) {
            throw ValidationException::withMessages([
                'metodo_reembolso' => 'Abre tu caja antes de entregar un reembolso en efectivo.',
            ]);
        }

        /** @var Collection<int, array{sale_item_id: int, quantity: int, inventory_destination: string}> $items */
        $items = collect($request->returnItems());

        $devolucion = DB::transaction(function () use (
            $data,
            $items,
            $tiendaId,
            $user,
            $metodoReembolso,
            $sesion,
            $returnableSales,
            $calculadora,
            $inventario,
            $numeracion,
            $notasCredito,
        ): Devolucion {
            $venta = Venta::withoutGlobalScopes()
                ->with('detalles.producto')
                ->where('tienda_id', $tiendaId)
                ->lockForUpdate()
                ->findOrFail((int) $data['sale_id']);

            $returnableSales->validarElegibilidad($venta);

            if (Carbon::parse($data['return_date'])->lt($venta->fecha_emision)) {
                throw ValidationException::withMessages([
                    'return_date' => 'La fecha de devolución no puede ser anterior a la fecha de la venta.',
                ]);
            }

            $devueltos = $returnableSales->detallesDevueltos($venta->id);
            $this->validarItems($venta, $items, $devueltos);
            $esDevolucionTotal = $devueltos->flatten()->isEmpty()
                && $venta->detalles->every(function (DetalleVenta $detalle) use ($items): bool {
                    $item = $items->firstWhere('sale_item_id', $detalle->id);

                    return $item !== null && (int) $item['quantity'] === (int) $detalle->cantidad;
                });

            $documento = $notasCredito->prepareDocument($tiendaId, (string) $venta->tipo_comprobante);
            $prefix = 'DEV-'.now()->format('Ymd');
            $sequence = $numeracion->siguiente($tiendaId, 'devolucion', $prefix);
            $reembolsoCompletado = $metodoReembolso === 'efectivo';

            $devolucion = Devolucion::create([
                'tienda_id' => $tiendaId,
                'venta_id' => $venta->id,
                'sesion_caja_id' => $sesion?->id,
                'registrado_por_id' => $user->id,
                'numero_devolucion' => sprintf('%s-%04d', $prefix, $sequence),
                'fecha_devolucion' => $data['return_date'],
                'estado' => 'confirmed',
                'tipo_nota_credito' => $esDevolucionTotal ? '06' : '07',
                'moneda' => $venta->moneda,
                'tipo_cambio' => $venta->tipo_cambio,
                'motivo' => $data['reason'],
                'metodo_reembolso' => $metodoReembolso,
                'estado_reembolso' => $reembolsoCompletado ? 'completed' : 'pending',
                'reembolso_confirmado_en' => $reembolsoCompletado ? now() : null,
                'reembolso_confirmado_por_id' => $reembolsoCompletado ? $user->id : null,
                'referencia_reembolso' => $reembolsoCompletado ? 'EFECTIVO-CAJA-'.$sesion?->id : null,
                'notas' => $data['notes'] ?? null,
                ...$documento,
            ]);

            foreach ($items as $item) {
                /** @var DetalleVenta $detalleVenta */
                $detalleVenta = $venta->detalles->firstWhere('id', (int) $item['sale_item_id']);
                $calculos = $calculadora->calcular(
                    $detalleVenta,
                    (int) $item['quantity'],
                    $devueltos->get($detalleVenta->id, collect()),
                );

                $detalleDevolucion = $devolucion->detalles()->create([
                    'detalle_venta_id' => $detalleVenta->id,
                    'producto_id' => $detalleVenta->producto_id,
                    'destino_inventario' => $item['inventory_destination'],
                    ...$calculos,
                ]);

                if ($item['inventory_destination'] === 'stock') {
                    $inventario->entradaDevolucion($devolucion, $detalleDevolucion);
                }
            }

            $devolucion->calcularTotales();

            return $devolucion->refresh();
        }, attempts: 5);

        EmitirNotaCreditoJob::dispatch($devolucion->id, $tiendaId)->afterCommit();

        return redirect()
            ->route('devoluciones.index')
            ->with('success', 'Devolución registrada. La nota de crédito se enviará a SUNAT.');
    }

    public function confirmRefund(
        ConfirmReturnRefundRequest $request,
        Devolucion $return,
    ): RedirectResponse {
        $this->authorize('update', $return);

        if (
            $return->estado !== 'confirmed'
            || $return->estado_reembolso !== 'pending'
            || $return->metodo_reembolso === 'efectivo'
        ) {
            throw ValidationException::withMessages([
                'reference' => 'Este reembolso digital no está pendiente.',
            ]);
        }

        $return->update([
            'estado_reembolso' => 'completed',
            'reembolso_confirmado_en' => now(),
            'reembolso_confirmado_por_id' => $request->user()->id,
            'referencia_reembolso' => $request->validated('reference'),
        ]);

        return back()->with('success', 'Reembolso confirmado.');
    }

    public function retry(Devolucion $return): RedirectResponse
    {
        $this->authorize('update', $return);

        if ($return->estado === 'cancelled' || $return->estado_sunat === 'accepted') {
            throw ValidationException::withMessages([
                'sunat' => 'Esta nota de crédito no puede reenviarse.',
            ]);
        }

        $return->update(['estado_sunat' => 'pending', 'descripcion_sunat' => null]);
        EmitirNotaCreditoJob::dispatch($return->id, (int) $return->tienda_id)->afterCommit();

        return back()->with('success', 'La nota de crédito fue puesta en cola nuevamente.');
    }

    public function cancel(
        CancelReturnRequest $request,
        Devolucion $return,
        InventarioService $inventario,
    ): RedirectResponse {
        $this->authorize('update', $return);

        DB::transaction(function () use ($request, $return, $inventario): void {
            $return = Devolucion::query()
                ->with('detalles')
                ->lockForUpdate()
                ->findOrFail($return->id);

            if ($return->estado_sunat === 'accepted') {
                throw ValidationException::withMessages([
                    'reason' => 'Una nota de crédito aceptada por SUNAT no se puede anular localmente.',
                ]);
            }

            if ($return->estado === 'cancelled') {
                throw ValidationException::withMessages(['reason' => 'La devolución ya está anulada.']);
            }

            if ($return->estado_reembolso === 'completed' && ! $request->boolean('refund_reversed')) {
                throw ValidationException::withMessages([
                    'refund_reversed' => 'Confirma que el reembolso fue revertido antes de anular.',
                ]);
            }

            foreach ($return->detalles->where('destino_inventario', 'stock') as $detalle) {
                $inventario->revertirEntradaDevolucion($return, $detalle);
            }

            $return->update([
                'estado' => 'cancelled',
                'estado_reembolso' => 'cancelled',
                'anulado_en' => now(),
                'anulado_por_id' => $request->user()->id,
                'motivo_anulacion' => $request->validated('reason'),
            ]);
        }, attempts: 5);

        return back()->with('success', 'Devolución anulada y stock revertido.');
    }

    /**
     * @param  Collection<int, array{sale_item_id: int, quantity: int, inventory_destination: string}>  $items
     * @param  Collection<int, Collection<int, \stdClass>>  $devueltos
     */
    private function validarItems(Venta $venta, Collection $items, Collection $devueltos): void
    {
        foreach ($items as $index => $item) {
            $detalle = $venta->detalles->firstWhere('id', (int) $item['sale_item_id']);

            if (! $detalle) {
                throw ValidationException::withMessages([
                    "items.{$index}.sale_item_id" => 'La línea no pertenece a esta venta.',
                ]);
            }

            $devuelto = (int) $devueltos->get($detalle->id, collect())->sum('cantidad');
            $disponible = (int) $detalle->cantidad - $devuelto;

            if ((int) $item['quantity'] > $disponible) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => "Solo puedes devolver hasta {$disponible} unidades de {$detalle->producto->nombre}.",
                ]);
            }
        }
    }
}
