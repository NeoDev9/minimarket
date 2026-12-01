<?php

namespace App\Models;

use App\Concerns\MapsEnglishAttributes;
use App\Services\Ventas\CalculadoraVenta;
use Database\Factories\DetalleVentaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleVenta extends Model
{
    /** @use HasFactory<DetalleVentaFactory> */
    use HasFactory, MapsEnglishAttributes;

    protected $table = 'detalle_ventas';

    protected function englishAliases(): array
    {
        return [
            'sale_id' => 'venta_id',
            'product_id' => 'producto_id',
            'quantity' => 'cantidad',
            'tax_affectation_type' => 'tipo_afectacion_igv',
            'unit_code' => 'unidad_medida',
            'tax_percentage' => 'porcentaje_igv',
            'unit_value' => 'valor_unitario',
            'unit_price' => 'precio_unitario',
            'sale_value' => 'valor_venta',
            'tax' => 'igv',
            'discount' => 'descuento',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'venta_id',
        'producto_id',
        'cantidad',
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

    /** @return BelongsTo<Venta, $this> */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    protected static function booted(): void
    {
        static::creating(function (DetalleVenta $detalle): void {
            if ($detalle->isDirty('valor_unitario') && $detalle->isDirty('valor_venta')) {
                return;
            }

            $producto = Producto::findOrFail($detalle->producto_id);
            $calculos = app(CalculadoraVenta::class)->calcularDetalle(
                $producto,
                (int) $detalle->cantidad,
                (float) ($detalle->descuento ?? 0),
            );

            $detalle->fill($calculos);
        });
    }
}
