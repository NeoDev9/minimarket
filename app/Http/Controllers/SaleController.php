<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\UpdateSaleDraftRequest;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\Caja\CajaService;
use App\Services\Clientes\ClienteResolver;
use App\Services\Inventario\InventarioService;
use App\Services\Nubefact\NubefactService;
use App\Services\Ventas\CalculadoraVenta;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly CalculadoraVenta $calculadora) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('Sales/Index', [
            'sales' => Venta::query()
                ->with(['cliente', 'detalles.producto'])
                ->addSelect([
                    'returned_quantity' => DB::table('detalle_devoluciones')
                        ->join('devoluciones', 'devoluciones.id', '=', 'detalle_devoluciones.devolucion_id')
                        ->whereColumn('devoluciones.venta_id', 'ventas.id')
                        ->where('devoluciones.estado', 'confirmed')
                        ->selectRaw('COALESCE(SUM(detalle_devoluciones.cantidad), 0)'),
                ])
                ->where('tienda_id', auth()->user()->tienda_id)
                ->latest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Venta $venta) => [
                    'id' => $venta->id,
                    'invoice_number' => $venta->numero_comprobante,
                    'customer' => [
                        'id' => $venta->cliente->id,
                        'full_name' => $venta->cliente->nombre,
                    ],
                    'status' => $venta->estado,
                    'status_color' => $venta->estado_color,
                    'can_edit_draft' => auth()->user()->can('editDraft', $venta),
                    'can_anular' => auth()->user()->can('anular', $venta) && $venta->canBeVoided(),
                    'requires_credit_note' => $venta->requiresCreditNote(),
                    'return_status' => $this->returnStatus($venta),
                    ...$this->electronicData($venta),
                    'invoice_date' => $venta->fecha_emision->format('Y-m-d'),
                    'due_date' => $venta->fecha_vencimiento?->format('Y-m-d'),
                    'total' => (float) $venta->total,
                    'amount_paid' => (float) $venta->monto_pagado,
                    'payment_method' => $venta->metodo_pago,
                    'payment_method_label' => $venta->metodo_pago_label,
                    'change' => (float) $venta->vuelto,
                    'items_count' => $venta->detalles->count(),
                    'product_images' => $venta->detalles
                        ->map(fn ($item) => [
                            'name' => $item->producto->nombre,
                            'image_url' => $item->producto->thumbnail_url ?? $item->producto->image_url,
                        ])
                        ->filter(fn ($item) => filled($item['image_url']))
                        ->take(3)
                        ->values(),
                ]),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    /**
     * Store a newly created resource in storage.
     */
    public function store(
        StoreSaleRequest $request,
        NubefactService $nubefact,
        ClienteResolver $clientes,
        CajaService $caja,
        InventarioService $inventario,
    ): RedirectResponse {
        $data = $request->validated();
        $items = $data['items'];
        $documento = filled($data['customer_document'] ?? null) ? $data['customer_document'] : null;
        $tipoDocumento = filled($data['customer_document_type'] ?? null) ? $data['customer_document_type'] : null;
        $nombre = filled($data['customer_name'] ?? null) ? $data['customer_name'] : null;
        $direccion = filled($data['customer_address'] ?? null) ? $data['customer_address'] : null;
        $tipo = $data['document_type'] ?? null;
        $metodoPago = $data['metodo_pago'] ?? 'efectivo';

        unset($data['items'], $data['customer_document'], $data['customer_document_type'], $data['customer_name'], $data['customer_address'], $data['document_type'], $data['metodo_pago']);

        $tiendaId = auth()->user()->tienda_id;

        $venta = DB::transaction(function () use ($data, $items, $documento, $tipoDocumento, $nombre, $direccion, $tipo, $metodoPago, $tiendaId, $nubefact, $clientes, $caja, $inventario) {
            $cliente = $clientes->resolver($tiendaId, $documento, $nombre, $direccion, $tipoDocumento);
            $sesion = $data['status'] === 'paid'
                ? $caja->sesionAbierta($tiendaId, auth()->user()->id)
                : null;

            $attributes = [
                'tienda_id' => $tiendaId,
                'cliente_id' => $cliente->id,
                'tipo_documento' => $cliente->tipo_documento,
                'numero_documento' => $cliente->numero_documento,
                'cliente_nombre' => $cliente->nombre,
                'cliente_direccion' => $cliente->direccion,
                'numero_comprobante' => null,
                'estado' => $data['status'],
                'origen' => 'manual',
                'metodo_pago' => $metodoPago,
                'sesion_caja_id' => $sesion?->id,
                'fecha_emision' => $data['invoice_date'],
                'fecha_vencimiento' => $data['due_date'] ?? null,
                'fecha_pago' => $data['payment_date'] ?? null,
                'moneda' => $data['currency'] ?? 'PEN',
                'tipo_cambio' => $data['exchange_rate'] ?? null,
                'monto_pagado' => $data['amount_paid'] ?? 0,
                'vuelto' => 0,
                'notas' => $data['notes'] ?? null,
                'numero_referencia' => $data['reference_number'] ?? null,
            ];

            if ($nubefact->supports($tipo) && $data['status'] === 'paid') {
                $attributes = array_merge(
                    $attributes,
                    $nubefact->prepareDocument($tiendaId, $tipo),
                );
            } elseif ($nubefact->supports($tipo)) {
                $attributes['tipo_comprobante'] = $tipo;
            }

            $venta = Venta::create($attributes);

            $this->syncItems($venta, $items);
            $this->assertBoletaDocument($venta, $cliente);
            $this->applyPaymentAndStock($venta, $metodoPago, $data['amount_paid'] ?? null, $inventario);

            return $venta;
        });

        if ($venta->tipo_comprobante && $venta->estado === 'paid') {
            $result = $nubefact->emit($venta);
            $venta->refresh();

            return redirect()
                ->route('ventas.show', $venta)
                ->with(
                    $result['ok'] ? 'success' : 'error',
                    'Venta creada. '.$result['message'],
                );
        }

        return redirect()
            ->route('ventas.index')
            ->with('success', 'Venta creada exitosamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Venta $sale, NubefactService $nubefact): Response
    {
        $this->authorize('view', $sale);

        $sale->load(['cliente', 'tienda', 'detalles.producto']);

        return Inertia::render('Sales/Show', [
            'sale' => [
                'id' => $sale->id,
                'store' => [
                    'name' => $sale->tienda->nombre,
                    'email' => $sale->tienda->email,
                    'phone' => $sale->tienda->telefono,
                    'address' => $sale->tienda->direccion,
                    'logo_url' => $sale->tienda->logo_url,
                ],
                'invoice_number' => $sale->numero_comprobante,
                ...$this->electronicData($sale),
                'can_emit' => $nubefact->canEmit($sale),
                'can_edit_draft' => auth()->user()->can('editDraft', $sale),
                'can_anular' => auth()->user()->can('anular', $sale) && $sale->canBeVoided(),
                'requires_credit_note' => $sale->requiresCreditNote(),
                'return_status' => $this->returnStatus($sale),
                'nubefact_configured' => $nubefact->isConfigured(),
                'customer' => [
                    'id' => $sale->cliente->id,
                    'full_name' => $sale->cliente_nombre,
                    'email' => $sale->cliente->email,
                    'address' => $sale->cliente_direccion,
                    'identification_number' => $sale->numero_documento,
                    'document_type' => $sale->tipo_documento,
                    'type' => $sale->tipo_documento === '6' ? 'business' : 'individual',
                ],
                'status' => $sale->estado,
                'status_color' => $sale->estado_color,
                'invoice_date' => $sale->fecha_emision->format('Y-m-d'),
                'due_date' => $sale->fecha_vencimiento?->format('Y-m-d'),
                'payment_date' => $sale->fecha_pago?->format('Y-m-d'),
                'subtotal' => (float) $sale->subtotal,
                'taxed_operations' => (float) $sale->op_gravadas,
                'exempt_operations' => (float) $sale->op_exoneradas,
                'unaffected_operations' => (float) $sale->op_inafectas,
                'total_discounts' => (float) $sale->total_descuentos,
                'tax' => (float) $sale->igv,
                'total' => (float) $sale->total,
                'amount_paid' => (float) $sale->monto_pagado,
                'payment_method' => $sale->metodo_pago,
                'payment_method_label' => $sale->metodo_pago_label,
                'change' => (float) $sale->vuelto,
                'notes' => $sale->notas,
                'reference_number' => $sale->numero_referencia,
                'items' => $sale->detalles->map(fn ($item) => [
                    'id' => $item->id,
                    'product' => [
                        'id' => $item->producto->id,
                        'name' => $item->producto->nombre,
                        'sku' => $item->producto->sku,
                        'image_url' => $item->producto->image_url,
                        'thumbnail_url' => $item->producto->thumbnail_url,
                    ],
                    'quantity' => $item->cantidad,
                    'tax_affectation_type' => $item->tipo_afectacion_igv,
                    'unit_code' => $item->unidad_medida,
                    'unit_value' => (float) $item->valor_unitario,
                    'unit_price' => (float) $item->precio_unitario,
                    'sale_value' => (float) $item->valor_venta,
                    'tax' => (float) $item->igv,
                    'discount' => (float) $item->descuento,
                    'total' => (float) $item->total,
                ]),
                'created_at' => $sale->created_at,
                'updated_at' => $sale->updated_at,
            ],
        ]);
    }

    public function editDraft(Venta $sale): Response
    {
        $this->authorize('editDraft', $sale);

        $sale->load('detalles');

        return Inertia::render('Sales/Drafts/Edit', [
            'sale' => [
                'id' => $sale->id,
                'document_type' => $sale->tipo_comprobante,
                'customer_document_type' => $sale->tipo_documento,
                'customer_document' => $sale->numero_documento,
                'customer_name' => $sale->cliente->es_generico ? '' : $sale->cliente_nombre,
                'customer_address' => $sale->cliente_direccion,
                'status' => $sale->estado,
                'invoice_date' => $sale->fecha_emision->format('Y-m-d'),
                'due_date' => $sale->fecha_vencimiento?->format('Y-m-d'),
                'payment_date' => $sale->fecha_pago?->format('Y-m-d'),
                'amount_paid' => (float) $sale->monto_pagado,
                'metodo_pago' => $sale->metodo_pago,
                'vuelto' => (float) $sale->vuelto,
                'notes' => $sale->notas,
                'reference_number' => $sale->numero_referencia,
                'currency' => $sale->moneda,
                'exchange_rate' => $sale->tipo_cambio === null ? null : (float) $sale->tipo_cambio,
                'items' => $sale->detalles->map(fn ($item) => [
                    'product_id' => $item->producto_id,
                    'quantity' => $item->cantidad,
                    'discount' => (float) $item->descuento,
                    'unit_price' => (float) $item->precio_unitario,
                ]),
            ],
            'products' => $this->products(),
            'igv_percentage' => (float) config('nubefact.igv_percentage', 18),
            'boleta_document_required_from' => (float) config('nubefact.boleta_document_required_from', 700),
        ]);
    }

    public function updateDraft(
        UpdateSaleDraftRequest $request,
        Venta $sale,
        NubefactService $nubefact,
        ClienteResolver $clientes,
        CajaService $caja,
        InventarioService $inventario,
    ): RedirectResponse {
        $data = $request->validated();
        $items = $data['items'];
        $documento = filled($data['customer_document'] ?? null) ? $data['customer_document'] : null;
        $tipoDocumento = filled($data['customer_document_type'] ?? null) ? $data['customer_document_type'] : null;
        $nombre = filled($data['customer_name'] ?? null) ? $data['customer_name'] : null;
        $direccion = filled($data['customer_address'] ?? null) ? $data['customer_address'] : null;
        $tipo = $data['document_type'] ?? null;
        $metodoPago = $data['metodo_pago'] ?? $sale->metodo_pago ?? 'efectivo';

        unset($data['items'], $data['customer_document'], $data['customer_document_type'], $data['customer_name'], $data['customer_address'], $data['document_type'], $data['metodo_pago']);

        DB::transaction(function () use ($sale, $data, $items, $documento, $tipoDocumento, $nombre, $direccion, $tipo, $metodoPago, $nubefact, $clientes, $caja, $inventario) {
            $sale = Venta::query()->lockForUpdate()->findOrFail($sale->id);

            if (! $sale->isEditableDraft()) {
                throw ValidationException::withMessages([
                    'sale' => 'Solo se pueden modificar ventas en borrador.',
                ]);
            }

            if ($documento === null && $nombre === null) {
                $cliente = $sale->cliente;

                if ($direccion !== null) {
                    $cliente->update(['direccion' => $direccion]);
                }
            } else {
                $cliente = $clientes->resolver($sale->tienda_id, $documento, $nombre, $direccion, $tipoDocumento);
            }

            $sesion = $sale->sesion_caja_id === null && $data['status'] === 'paid'
                ? $caja->sesionAbierta($sale->tienda_id, auth()->user()->id)
                : null;

            $attributes = [
                'cliente_id' => $cliente->id,
                'tipo_documento' => $cliente->tipo_documento,
                'numero_documento' => $cliente->numero_documento,
                'cliente_nombre' => $cliente->nombre,
                'cliente_direccion' => $cliente->direccion,
                'estado' => $data['status'],
                'metodo_pago' => $metodoPago,
                'sesion_caja_id' => $sale->sesion_caja_id ?? $sesion?->id,
                'fecha_emision' => $data['invoice_date'],
                'fecha_vencimiento' => $data['due_date'] ?? null,
                'fecha_pago' => $data['payment_date'] ?? null,
                'moneda' => $data['currency'] ?? 'PEN',
                'tipo_cambio' => $data['exchange_rate'] ?? null,
                'monto_pagado' => $data['amount_paid'] ?? 0,
                'notas' => $data['notes'] ?? null,
                'numero_referencia' => $data['reference_number'] ?? null,
            ];

            if ($nubefact->supports($tipo) && $data['status'] === 'paid') {
                $attributes = array_merge(
                    $attributes,
                    $nubefact->prepareDocument($sale->tienda_id, $tipo),
                );
            } elseif ($nubefact->supports($tipo)) {
                $attributes['tipo_comprobante'] = $tipo;
                $attributes['numero_comprobante'] = null;
                $attributes['serie'] = null;
                $attributes['numero'] = null;
                $attributes['estado_sunat'] = null;
            } else {
                $attributes['tipo_comprobante'] = null;
                $attributes['numero_comprobante'] = null;
                $attributes['serie'] = null;
                $attributes['numero'] = null;
                $attributes['estado_sunat'] = null;
            }

            $sale->update($attributes);

            $sale->detalles()->delete();
            $this->syncItems($sale, $items);
            $this->assertBoletaDocument($sale, $cliente);
            $this->applyPaymentAndStock($sale, $metodoPago, $data['amount_paid'] ?? null, $inventario);
        });

        $sale->refresh();

        if (
            $sale->estado === 'paid'
            && $sale->tipo_comprobante
            && in_array($sale->estado_sunat, [null, 'pending'], true)
        ) {
            $result = $nubefact->emit($sale);
            $sale->refresh();

            return redirect()
                ->route('ventas.show', $sale)
                ->with(
                    $result['ok'] ? 'success' : 'error',
                    'Borrador finalizado. '.$result['message'],
                );
        }

        return redirect()
            ->route('ventas.index')
            ->with('success', 'Borrador actualizado exitosamente.');
    }

    /**
     * Send the sale to Nubefact and store the SUNAT result.
     */
    public function emit(Venta $sale, NubefactService $nubefact): RedirectResponse
    {
        $this->authorize('emit', $sale);

        DB::transaction(function () use ($sale, $nubefact): void {
            $sale = Venta::query()->lockForUpdate()->findOrFail($sale->id);

            if ($sale->numero === null && $nubefact->supports($sale->tipo_comprobante)) {
                $sale->update(
                    $nubefact->prepareDocument($sale->tienda_id, $sale->tipo_comprobante),
                );
            }
        });

        $sale->refresh();
        $result = $nubefact->emit($sale);
        $sale->refresh();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Void the specified sale, restoring the stock when it came from the POS.
     */
    public function anular(Venta $sale, InventarioService $inventario): RedirectResponse
    {
        $this->authorize('anular', $sale);

        if ($sale->estado_sunat === 'accepted') {
            throw ValidationException::withMessages([
                'sale' => 'Un comprobante aceptado por SUNAT no puede anularse directamente. Debes emitir una nota de crédito.',
            ]);
        }

        if ($sale->estado === 'cancelled') {
            return redirect()
                ->route('ventas.index')
                ->with('error', 'Esta venta ya está anulada.');
        }

        DB::transaction(function () use ($sale, $inventario) {
            $sale = Venta::query()->lockForUpdate()->findOrFail($sale->id);

            if ($sale->estado === 'cancelled') {
                return;
            }

            if ($sale->estado_sunat === 'accepted') {
                throw ValidationException::withMessages([
                    'sale' => 'Un comprobante aceptado por SUNAT no puede anularse directamente. Debes emitir una nota de crédito.',
                ]);
            }

            $inventario->entradaAnulacion($sale);

            $sale->update(['estado' => 'cancelled']);
        }, attempts: 5);

        return redirect()
            ->route('ventas.index')
            ->with('success', 'Venta anulada y stock repuesto.');
    }

    /**
     * Apply the payment method, cash change and stock exit to a paid sale.
     */
    private function applyPaymentAndStock(
        Venta $venta,
        string $metodoPago,
        float|int|string|null $amountPaid,
        InventarioService $inventario,
    ): void {
        if ($venta->estado !== 'paid') {
            $inventario->sincronizarVenta($venta, false);

            return;
        }

        $total = (float) $venta->total;

        if ($metodoPago === 'efectivo') {
            $recibido = ($amountPaid === null || $amountPaid === '')
                ? $total
                : round((float) $amountPaid, 2);

            if ($recibido < $total) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'El monto pagado no puede ser menor al total.',
                ]);
            }

            $venta->update([
                'monto_pagado' => $recibido,
                'vuelto' => round($recibido - $total, 2),
            ]);
        } else {
            $venta->update([
                'monto_pagado' => $total,
                'vuelto' => 0,
            ]);
        }

        $inventario->salidaVenta($venta);
    }

    /**
     * Create the sale items using the product final price and recalculate totals.
     *
     * @param  array<int, array{product_id: int, quantity: int, discount?: float|int|string|null}>  $items
     */
    private function syncItems(Venta $venta, array $items): void
    {
        foreach ($items as $item) {
            $producto = Producto::findOrFail($item['product_id']);
            $cantidad = (int) $item['quantity'];

            $venta->detalles()->create($this->calculadora->calcularDetalle(
                $producto,
                $cantidad,
                (float) ($item['discount'] ?? 0),
            ));
        }

        $venta->calcularTotales();
    }

    /**
     * Boletas above the configured threshold require a document.
     */
    private function assertBoletaDocument(Venta $venta, Cliente $cliente): void
    {
        $umbral = (float) config('nubefact.boleta_document_required_from', 700);

        if (
            $umbral > 0
            && $venta->tipo_comprobante === 'boleta'
            && (float) $venta->total >= $umbral
            && $cliente->es_generico
        ) {
            throw ValidationException::withMessages([
                'customer_document' => 'Para boletas desde S/ '.number_format($umbral, 2).' debes ingresar DNI o RUC.',
            ]);
        }
    }

    /**
     * Electronic document fields shared by the index and show responses.
     *
     * @return array<string, mixed>
     */
    private function electronicData(Venta $venta): array
    {
        return [
            'document_type' => $venta->tipo_comprobante,
            'document_series' => $venta->serie,
            'document_number' => $venta->numero,
            'document_label' => $venta->document_label,
            'electronic_number' => $venta->electronic_number,
            'sunat_status' => $venta->estado_sunat,
            'sunat_status_label' => $venta->sunat_status_label,
            'sunat_status_color' => $venta->sunat_status_color,
            'sunat_code' => $venta->codigo_sunat,
            'sunat_description' => $venta->descripcion_sunat,
            'sunat_pdf_url' => $venta->pdf_url,
            'sunat_xml_url' => $venta->xml_url,
            'sunat_cdr_url' => $venta->cdr_url,
            'sunat_emitted_at' => $venta->emitido_en?->toDateTimeString(),
        ];
    }

    private function returnStatus(Venta $venta): string
    {
        $soldQuantity = (int) $venta->detalles->sum('cantidad');
        $returnedQuantity = $venta->getAttribute('returned_quantity');

        if ($returnedQuantity === null) {
            $returnedQuantity = DB::table('detalle_devoluciones')
                ->join('devoluciones', 'devoluciones.id', '=', 'detalle_devoluciones.devolucion_id')
                ->where('devoluciones.venta_id', $venta->id)
                ->where('devoluciones.estado', 'confirmed')
                ->sum('detalle_devoluciones.cantidad');
        }

        $returnedQuantity = (int) $returnedQuantity;

        if ($returnedQuantity === 0 || $soldQuantity === 0) {
            return 'none';
        }

        return $returnedQuantity >= $soldQuantity ? 'total' : 'partial';
    }

    /** @return Collection<int, array{id: int, name: string, sku: string|null, price: float, tax_affectation_type: string, unit_code: string, tax_percentage: float}> */
    private function products(): Collection
    {
        return Producto::where('tienda_id', auth()->user()->tienda_id)
            ->where('activo', true)
            ->select('id', 'nombre', 'sku', 'precio', 'tipo_afectacion_igv', 'unidad_medida', 'porcentaje_igv')
            ->get()
            ->map(fn (Producto $producto) => [
                'id' => $producto->id,
                'name' => $producto->nombre,
                'sku' => $producto->sku,
                'price' => (float) $producto->precio,
                'tax_affectation_type' => $producto->tipo_afectacion_igv,
                'unit_code' => $producto->unidad_medida,
                'tax_percentage' => (float) $producto->porcentaje_igv,
            ]);
    }
}
