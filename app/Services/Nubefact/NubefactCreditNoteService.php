<?php

namespace App\Services\Nubefact;

use App\Models\Devolucion;
use App\Services\Numeracion\NumeracionService;
use Illuminate\Support\Facades\Log;
use Throwable;

class NubefactCreditNoteService
{
    public function __construct(
        private readonly NubefactClient $client,
        private readonly NumeracionService $numeracion,
    ) {}

    /** @return array{serie: string, numero: int, numero_comprobante: string, estado_sunat: string} */
    public function prepareDocument(int $tiendaId, string $tipoComprobante): array
    {
        $serie = (string) config(
            "nubefact.credit_note_series.{$tipoComprobante}",
            $tipoComprobante === 'factura' ? 'FC01' : 'BC01',
        );
        $ultimoNumero = (int) Devolucion::withoutGlobalScopes()
            ->where('tienda_id', $tiendaId)
            ->where('serie', $serie)
            ->max('numero');
        $numero = $this->numeracion->siguiente(
            $tiendaId,
            'sunat_nota_credito',
            $serie,
            $ultimoNumero,
        );

        return [
            'serie' => $serie,
            'numero' => $numero,
            'numero_comprobante' => sprintf('%s-%08d', $serie, $numero),
            'estado_sunat' => 'pending',
        ];
    }

    /** @return array{ok: bool, message: string} */
    public function emit(Devolucion $devolucion): array
    {
        if ($devolucion->estado === 'cancelled') {
            return ['ok' => false, 'message' => 'La devolución está anulada.'];
        }

        if ($devolucion->estado_sunat === 'accepted') {
            return ['ok' => true, 'message' => 'La nota de crédito ya fue aceptada por SUNAT.'];
        }

        if (! $this->isConfigured()) {
            $message = 'Nubefact no está configurado.';
            $devolucion->forceFill([
                'estado_sunat' => 'error',
                'descripcion_sunat' => $message,
            ])->save();

            return ['ok' => false, 'message' => $message];
        }

        $devolucion->loadMissing(['venta.cliente', 'detalles.producto']);

        try {
            $response = $this->client->send($this->buildPayload($devolucion));
            $accepted = $this->isAccepted($response);
            $status = $accepted ? 'accepted' : $this->statusFromResponse($response);

            $devolucion->forceFill([
                'estado_sunat' => $status,
                'codigo_sunat' => $response['sunat_responsecode'] ?? null,
                'descripcion_sunat' => $this->descriptionFrom($response),
                'hash_sunat' => $response['codigo_hash'] ?? null,
                'pdf_url' => $response['enlace_del_pdf'] ?? null,
                'xml_url' => $response['enlace_del_xml'] ?? null,
                'cdr_url' => $response['enlace_del_cdr'] ?? null,
                'emitido_en' => now(),
                'respuesta_sunat' => $response,
            ])->save();

            return [
                'ok' => $status !== 'rejected',
                'message' => $accepted
                    ? 'Nota de crédito aceptada por SUNAT.'
                    : ($status === 'pending' ? 'Nota de crédito generada y pendiente de SUNAT.' : 'SUNAT rechazó la nota de crédito.'),
            ];
        } catch (Throwable $exception) {
            $status = $exception instanceof NubefactException
                && $exception->status() !== null
                && $exception->status() >= 400
                && $exception->status() < 500
                && $exception->status() !== 429
                    ? 'rejected'
                    : 'error';

            $devolucion->forceFill([
                'estado_sunat' => $status,
                'descripcion_sunat' => $exception->getMessage(),
                'emitido_en' => now(),
            ])->save();

            Log::log($status === 'rejected' ? 'warning' : 'error', '[nubefact] No se pudo emitir la nota de crédito', [
                'devolucion_id' => $devolucion->id,
                'tienda_id' => $devolucion->tienda_id,
                'error' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => $exception->getMessage()];
        }
    }

    /** @return array<string, mixed> */
    public function buildPayload(Devolucion $devolucion): array
    {
        $venta = $devolucion->venta;
        $items = $devolucion->detalles->map(fn ($detalle): array => [
            'unidad_de_medida' => $detalle->unidad_medida,
            'codigo' => $detalle->producto->sku ?: 'P-'.$detalle->producto_id,
            'descripcion' => $detalle->producto->nombre,
            'cantidad' => (float) $detalle->cantidad,
            'valor_unitario' => (float) $detalle->valor_unitario,
            'precio_unitario' => (float) $detalle->precio_unitario,
            'descuento' => (float) $detalle->descuento,
            'subtotal' => (float) $detalle->valor_venta,
            'tipo_de_igv' => match ($detalle->tipo_afectacion_igv) {
                'exonerado' => 8,
                'inafecto' => 9,
                default => 1,
            },
            'igv' => (float) $detalle->igv,
            'total' => (float) $detalle->total,
            'anticipo_regularizacion' => false,
        ])->values()->all();

        return [
            'operacion' => 'generar_comprobante',
            'tipo_de_comprobante' => 3,
            'serie' => $devolucion->serie,
            'numero' => (int) $devolucion->numero,
            'sunat_transaction' => 1,
            'cliente_tipo_de_documento' => blank($venta->tipo_documento) ? '-' : (int) $venta->tipo_documento,
            'cliente_numero_de_documento' => $venta->numero_documento ?: '-',
            'cliente_denominacion' => $venta->cliente_nombre,
            'cliente_direccion' => $venta->cliente_direccion ?: '-',
            'cliente_email' => $venta->cliente->email ?: '',
            'fecha_de_emision' => $devolucion->fecha_devolucion->format('d-m-Y'),
            'moneda' => $devolucion->moneda === 'USD' ? 2 : 1,
            'porcentaje_de_igv' => (float) config('nubefact.igv_percentage', 18),
            'total_gravada' => (float) $devolucion->op_gravadas,
            'total_exonerada' => (float) $devolucion->op_exoneradas,
            'total_inafecta' => (float) $devolucion->op_inafectas,
            'total_descuento' => (float) $devolucion->total_descuentos,
            'total_igv' => (float) $devolucion->igv,
            'total' => (float) $devolucion->total,
            'documento_que_se_modifica_tipo' => $venta->tipo_comprobante === 'factura' ? 1 : 2,
            'documento_que_se_modifica_serie' => $venta->serie,
            'documento_que_se_modifica_numero' => (int) $venta->numero,
            'tipo_de_nota_de_credito' => (int) $devolucion->tipo_nota_credito,
            'motivo' => $devolucion->motivo,
            'enviar_automaticamente_a_la_sunat' => true,
            'enviar_automaticamente_al_cliente' => (bool) config('nubefact.send_to_customer', false),
            'codigo_unico' => 'devolucion-'.$devolucion->id,
            'observaciones' => $devolucion->notas ?: '',
            'items' => $items,
        ];
    }

    private function isConfigured(): bool
    {
        return (bool) config('nubefact.enabled')
            && filled(config('nubefact.ruta'))
            && filled(config('nubefact.token'));
    }

    /** @param array<string, mixed> $response */
    private function isAccepted(array $response): bool
    {
        if (array_key_exists('aceptada_por_sunat', $response)) {
            return filter_var($response['aceptada_por_sunat'], FILTER_VALIDATE_BOOLEAN);
        }

        return in_array((string) ($response['sunat_responsecode'] ?? ''), ['0', '0000'], true);
    }

    /** @param array<string, mixed> $response */
    private function statusFromResponse(array $response): string
    {
        $hasDocument = filled($response['enlace_del_pdf'] ?? null) || filled($response['codigo_hash'] ?? null);
        $hasError = filled($response['sunat_soap_error'] ?? null) || filled($response['errors'] ?? null);

        return $hasDocument && ! $hasError ? 'pending' : 'rejected';
    }

    /** @param array<string, mixed> $response */
    private function descriptionFrom(array $response): ?string
    {
        $description = $response['sunat_description'] ?? $response['sunat_soap_error'] ?? $response['errors'] ?? null;

        if (is_array($description)) {
            $description = implode(' ', array_map(static fn (mixed $item): string => (string) $item, $description));
        }

        return is_string($description) && trim($description) !== '' ? trim($description) : null;
    }
}
