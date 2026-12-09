<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Database\Factories\VentaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    /** @use HasFactory<VentaFactory> */
    use Auditable, BelongsToTenant, HasFactory, MapsEnglishAttributes;

    public const METODOS_PAGO = ['efectivo', 'yape', 'plin', 'tarjeta'];

    protected $table = 'ventas';

    protected function englishAliases(): array
    {
        return [
            'customer_id' => 'cliente_id',
            'customer_document_type' => 'tipo_documento',
            'customer_document_number' => 'numero_documento',
            'customer_name' => 'cliente_nombre',
            'customer_address' => 'cliente_direccion',
            'invoice_number' => 'numero_comprobante',
            'status' => 'estado',
            'source' => 'origen',
            'document_type' => 'tipo_comprobante',
            'document_series' => 'serie',
            'document_number' => 'numero',
            'sunat_status' => 'estado_sunat',
            'sunat_code' => 'codigo_sunat',
            'sunat_description' => 'descripcion_sunat',
            'sunat_hash' => 'hash_sunat',
            'sunat_pdf_url' => 'pdf_url',
            'sunat_xml_url' => 'xml_url',
            'sunat_cdr_url' => 'cdr_url',
            'sunat_emitted_at' => 'emitido_en',
            'sunat_response' => 'respuesta_sunat',
            'invoice_date' => 'fecha_emision',
            'due_date' => 'fecha_vencimiento',
            'payment_date' => 'fecha_pago',
            'currency' => 'moneda',
            'exchange_rate' => 'tipo_cambio',
            'taxed_operations' => 'op_gravadas',
            'exempt_operations' => 'op_exoneradas',
            'unaffected_operations' => 'op_inafectas',
            'total_discounts' => 'total_descuentos',
            'tax' => 'igv',
            'amount_paid' => 'monto_pagado',
            'notes' => 'notas',
            'reference_number' => 'numero_referencia',
            'tenant_id' => 'tienda_id',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tienda_id',
        'cliente_id',
        'tipo_documento',
        'numero_documento',
        'cliente_nombre',
        'cliente_direccion',
        'numero_comprobante',
        'estado',
        'origen',
        'metodo_pago',
        'sesion_caja_id',
        'tipo_comprobante',
        'serie',
        'numero',
        'estado_sunat',
        'codigo_sunat',
        'descripcion_sunat',
        'hash_sunat',
        'pdf_url',
        'xml_url',
        'cdr_url',
        'emitido_en',
        'respuesta_sunat',
        'fecha_emision',
        'fecha_vencimiento',
        'fecha_pago',
        'moneda',
        'tipo_cambio',
        'op_gravadas',
        'op_exoneradas',
        'op_inafectas',
        'total_descuentos',
        'subtotal',
        'igv',
        'total',
        'monto_pagado',
        'vuelto',
        'notas',
        'numero_referencia',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
        'fecha_pago' => 'date',
        'tipo_cambio' => 'decimal:6',
        'op_gravadas' => 'decimal:2',
        'op_exoneradas' => 'decimal:2',
        'op_inafectas' => 'decimal:2',
        'total_descuentos' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'igv' => 'decimal:2',
        'total' => 'decimal:2',
        'monto_pagado' => 'decimal:2',
        'vuelto' => 'decimal:2',
        'sesion_caja_id' => 'integer',
        'numero' => 'integer',
        'emitido_en' => 'datetime',
        'respuesta_sunat' => 'array',
    ];

    /** @return BelongsTo<Tienda, $this> */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    /** @return BelongsTo<SesionCaja, $this> */
    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(SesionCaja::class, 'sesion_caja_id');
    }

    /** @return HasMany<DetalleVenta, $this> */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'venta_id');
    }

    /** @return HasMany<Devolucion, $this> */
    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class, 'venta_id');
    }

    /** @return BelongsTo<Cliente, $this> */
    public function customer(): BelongsTo
    {
        return $this->cliente();
    }

    /** @return HasMany<DetalleVenta, $this> */
    public function items(): HasMany
    {
        return $this->detalles();
    }

    /** @return HasMany<Devolucion, $this> */
    public function returns(): HasMany
    {
        return $this->devoluciones();
    }

    public function calcularTotales(): void
    {
        $detalles = $this->detalles()
            ->get(['tipo_afectacion_igv', 'valor_venta', 'igv', 'descuento', 'total']);

        $this->op_gravadas = round((float) $detalles->where('tipo_afectacion_igv', 'gravado')->sum('valor_venta'), 2);
        $this->op_exoneradas = round((float) $detalles->where('tipo_afectacion_igv', 'exonerado')->sum('valor_venta'), 2);
        $this->op_inafectas = round((float) $detalles->where('tipo_afectacion_igv', 'inafecto')->sum('valor_venta'), 2);
        $this->total_descuentos = round((float) $detalles->sum('descuento'), 2);
        $this->subtotal = round((float) $this->op_gravadas + (float) $this->op_exoneradas + (float) $this->op_inafectas, 2);
        $this->igv = round((float) $detalles->sum('igv'), 2);
        $this->total = round((float) $detalles->sum('total'), 2);
        $this->save();
    }

    public function isEditableDraft(): bool
    {
        return $this->estado === 'draft' && $this->estado_sunat !== 'accepted';
    }

    public function canBeVoided(): bool
    {
        return $this->estado !== 'cancelled' && ! $this->requiresCreditNote();
    }

    public function requiresCreditNote(): bool
    {
        return $this->estado_sunat === 'accepted';
    }

    public function getEstadoColorAttribute(): string
    {
        return match ($this->estado) {
            'draft' => 'gray',
            'pending' => 'yellow',
            'paid' => 'green',
            'cancelled' => 'red',
        };
    }

    public function getRemainingAmountAttribute(): string
    {
        $remaining = (float) $this->total - (float) $this->monto_pagado;

        return number_format(max(0, $remaining), 2);
    }

    public function isElectronic(): bool
    {
        return in_array($this->tipo_comprobante, ['factura', 'boleta'], true);
    }

    public function getElectronicNumberAttribute(): ?string
    {
        if (! $this->isElectronic() || $this->numero === null) {
            return null;
        }

        return sprintf('%s-%08d', $this->serie, $this->numero);
    }

    public function getDocumentLabelAttribute(): ?string
    {
        if (! $this->isElectronic()) {
            return null;
        }

        $label = $this->tipo_comprobante === 'factura' ? 'Factura' : 'Boleta';

        return $this->electronic_number
            ? "{$label} {$this->electronic_number}"
            : $label;
    }

    public function getSunatStatusLabelAttribute(): ?string
    {
        return match ($this->estado_sunat) {
            'pending' => 'Pendiente de envio',
            'accepted' => 'Aceptado por SUNAT',
            'rejected' => 'Rechazado por SUNAT',
            'error' => 'Error de envio',
            default => null,
        };
    }

    public function getSunatStatusColorAttribute(): string
    {
        return match ($this->estado_sunat) {
            'accepted' => 'green',
            'pending', 'generated' => 'yellow',
            'rejected', 'error' => 'red',
            default => 'gray',
        };
    }

    public function getMetodoPagoLabelAttribute(): string
    {
        return match ($this->metodo_pago) {
            'efectivo' => 'Efectivo',
            'yape' => 'Yape',
            'plin' => 'Plin',
            'tarjeta' => 'Tarjeta',
            default => ucfirst((string) $this->metodo_pago),
        };
    }
}
