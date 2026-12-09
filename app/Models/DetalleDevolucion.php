<?php

namespace App\Models;

use App\Concerns\MapsEnglishAttributes;
use Database\Factories\DetalleDevolucionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleDevolucion extends Model
{
    /** @use HasFactory<DetalleDevolucionFactory> */
    use HasFactory, MapsEnglishAttributes;

    protected $table = 'detalle_devoluciones';

    protected function englishAliases(): array
    {
        return [
            'sale_return_id' => 'devolucion_id',
            'sale_item_id' => 'detalle_venta_id',
            'product_id' => 'producto_id',
            'quantity' => 'cantidad',
            'unit_price' => 'precio_unitario',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'devolucion_id',
        'detalle_venta_id',
        'producto_id',
        'cantidad',
        'destino_inventario',
        'tipo_afectacion_igv',
        'unidad_medida',
        'porcentaje_igv',
        'valor_unitario',
        'precio_unitario',
        'valor_venta',
        'igv',
        'descuento',
        'total',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'porcentaje_igv' => 'decimal:2',
        'valor_unitario' => 'decimal:6',
        'precio_unitario' => 'decimal:2',
        'valor_venta' => 'decimal:2',
        'igv' => 'decimal:2',
        'descuento' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    /** @return BelongsTo<Devolucion, $this> */
    public function devolucion(): BelongsTo
    {
        return $this->belongsTo(Devolucion::class, 'devolucion_id');
    }

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /** @return BelongsTo<DetalleVenta, $this> */
    public function detalleVenta(): BelongsTo
    {
        return $this->belongsTo(DetalleVenta::class, 'detalle_venta_id');
    }
}
