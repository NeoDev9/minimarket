<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesionCaja extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'sesiones_caja';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tienda_id',
        'abierta_por_id',
        'cerrada_por_id',
        'estado',
        'activa',
        'monto_inicial',
        'monto_esperado_efectivo',
        'monto_contado',
        'diferencia',
        'abierta_en',
        'cerrada_en',
        'notas',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'monto_inicial' => 'decimal:2',
        'monto_esperado_efectivo' => 'decimal:2',
        'monto_contado' => 'decimal:2',
        'diferencia' => 'decimal:2',
        'abierta_en' => 'datetime',
        'cerrada_en' => 'datetime',
        'activa' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (SesionCaja $sesion): void {
            $sesion->activa = $sesion->estado === 'abierta' ? true : null;
        });
    }

    /** @return BelongsTo<Tienda, $this> */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    /** @return BelongsTo<User, $this> */
    public function abiertaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'abierta_por_id');
    }

    /** @return BelongsTo<User, $this> */
    public function cerradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrada_por_id');
    }

    /** @return HasMany<Venta, $this> */
    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'sesion_caja_id');
    }

    public function estaAbierta(): bool
    {
        return $this->estado === 'abierta';
    }
}
