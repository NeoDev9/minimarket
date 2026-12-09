<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use BelongsToTenant, HasFactory, MapsEnglishAttributes;

    protected $table = 'clientes';

    protected function englishAliases(): array
    {
        return [
            'name' => 'nombre',
            'address' => 'direccion',
            'document_type' => 'tipo_documento',
            'identification_number' => 'numero_documento',
            'is_generic' => 'es_generico',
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
        'nombre',
        'email',
        'direccion',
        'tipo_documento',
        'numero_documento',
        'es_generico',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'es_generico' => 'boolean',
    ];

    /** @return BelongsTo<Tienda, $this> */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function getFullNameAttribute(): string
    {
        return $this->nombre;
    }

    public function getIdentificationNumberAttribute(): ?string
    {
        return $this->numero_documento;
    }

    public function getAddressAttribute(): ?string
    {
        return $this->direccion;
    }
}
