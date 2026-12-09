<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Auditoria extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'tienda_id',
        'user_id',
        'auditable_type',
        'auditable_id',
        'accion',
        'antes',
        'despues',
        'ip',
        'user_agent',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'antes' => 'array',
        'despues' => 'array',
    ];

    /** @return BelongsTo<Tienda, $this> */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
