<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Database\Factories\DevolucionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Devolucion extends Model
{
    /** @use HasFactory<DevolucionFactory> */
    use Auditable, BelongsToTenant, HasFactory, MapsEnglishAttributes;

    protected $table = 'devoluciones';

    protected function englishAliases(): array
    {
        return [
            'sale_id' => 'venta_id',
            'return_number' => 'numero_devolucion',
            'return_date' => 'fecha_devolucion',
            'reason' => 'motivo',
            'notes' => 'notas',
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
        'venta_id',
        'sesion_caja_id',
        'registrado_por_id',
        'numero_devolucion',
        'fecha_devolucion',
        'estado',
        'estado_sunat',
        'tipo_nota_credito',
        'serie',
        'numero',
        'numero_comprobante',
        'moneda',
        'tipo_cambio',
        'op_gravadas',
        'op_exoneradas',
        'op_inafectas',
        'total_descuentos',
        'subtotal',
        'igv',
        'total',
        'motivo',
        'metodo_reembolso',
        'estado_reembolso',
        'reembolso_confirmado_en',
        'reembolso_confirmado_por_id',
        'referencia_reembolso',
        'notas',
        'codigo_sunat',
        'descripcion_sunat',
        'hash_sunat',
        'pdf_url',
        'xml_url',
        'cdr_url',
        'emitido_en',
        'respuesta_sunat',
        'anulado_en',
        'anulado_por_id',
        'motivo_anulacion',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_devolucion' => 'date',
        'tipo_cambio' => 'decimal:6',
        'op_gravadas' => 'decimal:2',
        'op_exoneradas' => 'decimal:2',
        'op_inafectas' => 'decimal:2',
        'total_descuentos' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'igv' => 'decimal:2',
        'total' => 'decimal:2',
        'numero' => 'integer',
        'reembolso_confirmado_en' => 'datetime',
        'emitido_en' => 'datetime',
        'respuesta_sunat' => 'array',
        'anulado_en' => 'datetime',
    ];

    /** @return BelongsTo<Tienda, $this> */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    /** @return BelongsTo<Venta, $this> */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    /** @return BelongsTo<SesionCaja, $this> */
    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(SesionCaja::class, 'sesion_caja_id');
    }

    /** @return BelongsTo<User, $this> */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por_id');
    }

    /** @return HasMany<DetalleDevolucion, $this> */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleDevolucion::class, 'devolucion_id');
    }

    /** @return BelongsTo<Venta, $this> */
    public function sale(): BelongsTo
    {
        return $this->venta();
    }

    /** @return HasMany<DetalleDevolucion, $this> */
    public function items(): HasMany
    {
        return $this->detalles();
    }

    public function calcularTotales(): void
    {
        $detalles = $this->detalles()->get();

        $gravadas = $detalles->where('tipo_afectacion_igv', 'gravado')->sum('valor_venta');
        $exoneradas = $detalles->where('tipo_afectacion_igv', 'exonerado')->sum('valor_venta');
        $inafectas = $detalles->where('tipo_afectacion_igv', 'inafecto')->sum('valor_venta');

        $this->forceFill([
            'op_gravadas' => round((float) $gravadas, 2),
            'op_exoneradas' => round((float) $exoneradas, 2),
            'op_inafectas' => round((float) $inafectas, 2),
            'total_descuentos' => round((float) $detalles->sum('descuento'), 2),
            'subtotal' => round((float) $detalles->sum('valor_venta'), 2),
            'igv' => round((float) $detalles->sum('igv'), 2),
            'total' => round((float) $detalles->sum('total'), 2),
        ])->save();
    }
}
