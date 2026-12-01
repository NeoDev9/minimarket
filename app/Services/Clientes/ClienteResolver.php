<?php

namespace App\Services\Clientes;

use App\Models\Cliente;

class ClienteResolver
{
    /**
     * Find or create the customer for a sale.
     *
     * A blank document resolves to the store's generic "Consumidor final"
     * customer. Otherwise the customer is looked up by store + document and
     * created when it does not exist.
     */
    public function resolver(
        int $tiendaId,
        ?string $documento,
        ?string $nombre,
        ?string $direccion = null,
        ?string $tipoDocumento = null,
    ): Cliente {
        $documentoIngresado = trim((string) $documento);
        $nombre = trim((string) $nombre);
        $direccion = filled($direccion) ? trim((string) $direccion) : null;

        if ($documentoIngresado === '') {
            return $this->consumidorFinal($tiendaId);
        }

        $tipoDocumento = $this->resolverTipoDocumento($tipoDocumento, $documentoIngresado);
        $documento = in_array($tipoDocumento, ['1', '6'], true)
            ? preg_replace('/\D+/', '', $documentoIngresado)
            : preg_replace('/[^A-Z0-9]+/i', '', strtoupper($documentoIngresado));

        if (blank($documento)) {
            return $this->consumidorFinal($tiendaId);
        }

        $cliente = Cliente::withoutGlobalScopes()
            ->where('tienda_id', $tiendaId)
            ->where('tipo_documento', $tipoDocumento)
            ->where('numero_documento', $documento)
            ->first();

        if (! $cliente) {
            return Cliente::create([
                'tienda_id' => $tiendaId,
                'tipo_documento' => $tipoDocumento,
                'numero_documento' => $documento,
                'nombre' => $nombre !== '' ? $nombre : $this->nombrePorDefecto($documento),
                'direccion' => $direccion,
                'es_generico' => false,
            ]);
        }

        $changes = [];

        if ($nombre !== '' && $cliente->nombre !== $nombre) {
            $changes['nombre'] = $nombre;
        }

        if ($direccion !== null && $cliente->direccion !== $direccion) {
            $changes['direccion'] = $direccion;
        }

        if ($changes !== []) {
            $cliente->update($changes);
        }

        return $cliente;
    }

    /**
     * Get or create the generic customer of the store.
     */
    public function consumidorFinal(int $tiendaId): Cliente
    {
        return Cliente::withoutGlobalScopes()->firstOrCreate(
            [
                'tienda_id' => $tiendaId,
                'es_generico' => true,
            ],
            [
                'nombre' => 'Consumidor final',
                'tipo_documento' => null,
                'numero_documento' => null,
            ],
        );
    }

    private function nombrePorDefecto(string $documento): string
    {
        return strlen($documento) === 11
            ? "Cliente RUC {$documento}"
            : "Cliente DNI {$documento}";
    }

    private function resolverTipoDocumento(?string $tipoDocumento, string $documento): string
    {
        if (filled($tipoDocumento)) {
            return (string) $tipoDocumento;
        }

        $soloDigitos = preg_replace('/\D+/', '', $documento) ?? '';

        return match (strlen($soloDigitos)) {
            8 => '1',
            11 => '6',
            default => '0',
        };
    }
}
