<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consecutivo extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'tienda_id',
        'tipo',
        'clave',
        'ultimo_numero',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ultimo_numero' => 'integer',
    ];

    /** @return BelongsTo<Tienda, $this> */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }
}
