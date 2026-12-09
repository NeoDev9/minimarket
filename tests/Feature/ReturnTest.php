<?php

namespace Tests\Feature;

use App\Jobs\EmitirNotaCreditoJob;
use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\Devolucion;
use App\Models\Producto;
use App\Models\SesionCaja;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use App\Services\Nubefact\NubefactCreditNoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReturnTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Tienda $tenant;

    private Cliente $cliente;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->tenant = Tienda::factory()->create();
        $this->admin = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => User::ROLE_CASHIER,
        ]);
        $this->cliente = Cliente::factory()->create(['tienda_id' => $this->tenant->id]);
        $this->producto = Producto::factory()->create([
            'tienda_id' => $this->tenant->id,
            'price' => 100,
            'stock' => 10,
        ]);
    }

    /** @return array{0: Venta, 1: DetalleVenta} */
    private function createSale(
        int $quantity = 5,
        string $sunatStatus = 'accepted',
        string $documentType = 'boleta',
        int $number = 25,
    ): array {
        $series = $documentType === 'factura' ? 'F001' : 'B001';
        $sale = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create([
                'estado' => 'paid',
                'tipo_comprobante' => $documentType,
                'serie' => $series,
                'numero' => $number,
                'numero_comprobante' => sprintf('%s-%08d', $series, $number),
                'estado_sunat' => $sunatStatus,
                'metodo_pago' => 'yape',
                'fecha_emision' => now()->toDateString(),
            ]);

        $detail = $sale->detalles()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => $quantity,
            'precio_unitario' => 100,
            'total' => $quantity * 100,
        ]);

        $sale->calcularTotales();

        return [$sale->refresh(), $detail->refresh()];
    }

    /**
     * @param  array<int, array{sale_item_id: int, quantity: int, inventory_destination: string}>|null  $items
     * @return array<string, mixed>
     */
    private function payload(Venta $sale, DetalleVenta $detail, ?array $items = null): array
    {
        return [
            'sale_id' => $sale->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Producto defectuoso',
            'metodo_reembolso' => 'yape',
            'items' => $items ?? [[
                'sale_item_id' => $detail->id,
                'quantity' => 2,
                'inventory_destination' => 'stock',
            ]],
        ];
    }

    public function test_solo_cajeros_pueden_acceder_a_devoluciones(): void
    {
        $admin = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($this->admin)->get('/devoluciones')->assertOk();
        $this->actingAs($this->admin)->get('/devoluciones/create')->assertOk();
        $this->actingAs($admin)->get('/devoluciones')->assertForbidden();
        $this->actingAs($admin)->get('/devoluciones/create')->assertForbidden();
    }

    public function test_busca_comprobante_aceptado_normalizando_serie_y_numero(): void
    {
        [$sale, $detail] = $this->createSale();

        $response = $this->actingAs($this->admin)->getJson(
            '/devoluciones/buscar?document_type=boleta&comprobante=b001-00025',
        );

        $response->assertOk()
            ->assertJsonPath('sale.id', $sale->id)
            ->assertJsonPath('sale.invoice_number', 'B001-00000025')
            ->assertJsonPath('sale.items.0.sale_item_id', $detail->id)
            ->assertJsonPath('sale.items.0.available_quantity', 5);
    }

    public function test_busqueda_rechaza_comprobante_no_aceptado_por_sunat(): void
    {
        $this->createSale(sunatStatus: 'pending');

        $this->actingAs($this->admin)
            ->getJson('/devoluciones/buscar?document_type=boleta&comprobante=B001-25')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('comprobante');
    }

    public function test_busqueda_no_revela_comprobantes_de_otra_tienda(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create(['tienda_id' => $otherTenant->id]);
        Venta::factory()->for($otherTenant)->for($otherCustomer)->create([
            'estado' => 'paid',
            'tipo_comprobante' => 'boleta',
            'serie' => 'B001',
            'numero' => 25,
            'numero_comprobante' => 'B001-00000025',
            'estado_sunat' => 'accepted',
        ]);

        $this->actingAs($this->admin)
            ->getJson('/devoluciones/buscar?document_type=boleta&comprobante=B001-25')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('comprobante');
    }

    public function test_registra_devolucion_por_linea_y_repone_stock(): void
    {
        [$sale, $detail] = $this->createSale();

        $this->actingAs($this->admin)
            ->post('/devoluciones', $this->payload($sale, $detail))
            ->assertRedirect('/devoluciones');

        $return = Devolucion::with('detalles')->firstOrFail();
        $this->assertSame('07', $return->tipo_nota_credito);
        $this->assertSame('pending', $return->estado_sunat);
        $this->assertSame('pending', $return->estado_reembolso);
        $this->assertSame($detail->id, $return->detalles->first()->detalle_venta_id);
        $this->assertEquals(200, (float) $return->total);
        $this->assertEquals(12, $this->producto->fresh()->stock);
        Queue::assertPushed(EmitirNotaCreditoJob::class);
    }

    public function test_devolucion_total_usa_motivo_sunat_06(): void
    {
        [$sale, $detail] = $this->createSale(quantity: 2);
        $payload = $this->payload($sale, $detail);
        $payload['items'][0]['quantity'] = 2;

        $this->actingAs($this->admin)->post('/devoluciones', $payload);

        $this->assertSame('06', Devolucion::firstOrFail()->tipo_nota_credito);
    }

    public function test_merma_no_incrementa_el_stock_vendible(): void
    {
        [$sale, $detail] = $this->createSale();
        $payload = $this->payload($sale, $detail);
        $payload['items'][0]['inventory_destination'] = 'merma';

        $this->actingAs($this->admin)
            ->post('/devoluciones', $payload)
            ->assertRedirect('/devoluciones');

        $this->assertEquals(10, $this->producto->fresh()->stock);
        $this->assertDatabaseHas('detalle_devoluciones', [
            'detalle_venta_id' => $detail->id,
            'destino_inventario' => 'merma',
        ]);
    }

    public function test_no_permite_repetir_la_misma_linea_para_evadir_el_limite(): void
    {
        [$sale, $detail] = $this->createSale(quantity: 2);
        $item = [
            'sale_item_id' => $detail->id,
            'quantity' => 2,
            'inventory_destination' => 'stock',
        ];

        $this->actingAs($this->admin)
            ->post('/devoluciones', $this->payload($sale, $detail, [$item, $item]))
            ->assertSessionHasErrors('items.1.sale_item_id');

        $this->assertDatabaseCount('devoluciones', 0);
    }

    public function test_no_permite_devolver_mas_del_saldo_disponible(): void
    {
        [$sale, $detail] = $this->createSale(quantity: 5);
        $first = $this->payload($sale, $detail);
        $first['items'][0]['quantity'] = 3;
        $this->actingAs($this->admin)->post('/devoluciones', $first);

        $second = $this->payload($sale, $detail);
        $second['items'][0]['quantity'] = 3;
        $this->actingAs($this->admin)
            ->post('/devoluciones', $second)
            ->assertSessionHasErrors('items.0.quantity');

        $this->assertEquals(1, Devolucion::count());
    }

    public function test_reembolso_efectivo_exige_caja_propia_abierta(): void
    {
        [$sale, $detail] = $this->createSale();
        $payload = $this->payload($sale, $detail);
        $payload['metodo_reembolso'] = 'efectivo';

        $this->actingAs($this->admin)
            ->post('/devoluciones', $payload)
            ->assertSessionHasErrors('metodo_reembolso');
    }

    public function test_reembolso_efectivo_se_confirma_y_asocia_a_caja(): void
    {
        $session = SesionCaja::create([
            'tienda_id' => $this->tenant->id,
            'abierta_por_id' => $this->admin->id,
            'estado' => 'abierta',
            'activa' => true,
            'monto_inicial' => 0,
            'abierta_en' => now(),
        ]);
        [$sale, $detail] = $this->createSale();
        $payload = $this->payload($sale, $detail);
        $payload['metodo_reembolso'] = 'efectivo';

        $this->actingAs($this->admin)->post('/devoluciones', $payload);

        $return = Devolucion::firstOrFail();
        $this->assertSame($session->id, $return->sesion_caja_id);
        $this->assertSame('completed', $return->estado_reembolso);
        $this->assertNotNull($return->reembolso_confirmado_en);
    }

    public function test_reembolso_digital_queda_pendiente_hasta_confirmarlo(): void
    {
        [$sale, $detail] = $this->createSale();
        $this->actingAs($this->admin)->post('/devoluciones', $this->payload($sale, $detail));
        $return = Devolucion::firstOrFail();

        $this->actingAs($this->admin)
            ->patch("/devoluciones/{$return->id}/confirmar-reembolso", [
                'reference' => 'YAPE-123',
            ])
            ->assertRedirect();

        $return->refresh();
        $this->assertSame('completed', $return->estado_reembolso);
        $this->assertSame('YAPE-123', $return->referencia_reembolso);
    }

    public function test_anular_antes_de_aceptacion_revierte_el_stock(): void
    {
        [$sale, $detail] = $this->createSale();
        $this->actingAs($this->admin)->post('/devoluciones', $this->payload($sale, $detail));
        $return = Devolucion::firstOrFail();
        $this->assertEquals(12, $this->producto->fresh()->stock);

        $this->actingAs($this->admin)
            ->patch("/devoluciones/{$return->id}/anular", [
                'reason' => 'Registro duplicado',
                'refund_reversed' => true,
            ])
            ->assertRedirect();

        $this->assertSame('cancelled', $return->fresh()->estado);
        $this->assertEquals(10, $this->producto->fresh()->stock);
    }

    public function test_no_se_puede_anular_una_nota_aceptada_por_sunat(): void
    {
        [$sale, $detail] = $this->createSale();
        $this->actingAs($this->admin)->post('/devoluciones', $this->payload($sale, $detail));
        $return = Devolucion::firstOrFail();
        $return->update(['estado_sunat' => 'accepted']);

        $this->actingAs($this->admin)
            ->patch("/devoluciones/{$return->id}/anular", [
                'reason' => 'Intento inválido',
                'refund_reversed' => true,
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame('confirmed', $return->fresh()->estado);
    }

    public function test_la_ultima_devolucion_toma_el_saldo_fiscal_restante(): void
    {
        [$sale, $detail] = $this->createSale(quantity: 3);
        $detail->update([
            'valor_venta' => 8.47,
            'igv' => 1.53,
            'total' => 10,
            'precio_unitario' => 3.33,
            'valor_unitario' => 2.824858,
        ]);
        $sale->calcularTotales();

        $one = $this->payload($sale, $detail);
        $one['items'][0]['quantity'] = 1;
        $this->actingAs($this->admin)->post('/devoluciones', $one);
        $this->actingAs($this->admin)->post('/devoluciones', $one);
        $this->actingAs($this->admin)->post('/devoluciones', $one);

        $this->assertEquals(10, (float) DB::table('detalle_devoluciones')->sum('total'));
        $this->assertEquals(8.47, (float) DB::table('detalle_devoluciones')->sum('valor_venta'));
        $this->assertEquals(1.53, (float) DB::table('detalle_devoluciones')->sum('igv'));
    }

    public function test_emite_nota_de_credito_con_referencia_al_comprobante_original(): void
    {
        config([
            'nubefact.enabled' => true,
            'nubefact.ruta' => 'https://api.nubefact.com/api/v1/test-ruta',
            'nubefact.token' => 'test-token',
        ]);
        Http::fake([
            'api.nubefact.com/*' => Http::response([
                'aceptada_por_sunat' => true,
                'sunat_responsecode' => '0',
                'enlace_del_pdf' => 'https://example.com/nota.pdf',
                'enlace_del_xml' => 'https://example.com/nota.xml',
                'enlace_del_cdr' => 'https://example.com/nota-cdr.zip',
            ]),
        ]);
        [$sale, $detail] = $this->createSale();
        $this->actingAs($this->admin)->post('/devoluciones', $this->payload($sale, $detail));
        $return = Devolucion::firstOrFail();

        $result = app(NubefactCreditNoteService::class)->emit($return);

        $this->assertTrue($result['ok']);
        $this->assertSame('accepted', $return->fresh()->estado_sunat);
        $this->assertSame('https://example.com/nota.pdf', $return->fresh()->pdf_url);
        Http::assertSent(fn ($request): bool => $request['tipo_de_comprobante'] === 3
            && $request['documento_que_se_modifica_tipo'] === 2
            && $request['documento_que_se_modifica_serie'] === 'B001'
            && $request['documento_que_se_modifica_numero'] === 25
            && $request['tipo_de_nota_de_credito'] === 7
            && $request['total'] === 200.0);
    }

    public function test_ventas_y_reportes_reflejan_devolucion_parcial_aceptada(): void
    {
        [$sale, $detail] = $this->createSale();
        $this->actingAs($this->admin)->post('/devoluciones', $this->payload($sale, $detail));
        Devolucion::firstOrFail()->update(['estado_sunat' => 'accepted']);

        $this->actingAs($this->admin)
            ->get('/ventas')
            ->assertInertia(fn ($page) => $page
                ->where('sales.data.0.return_status', 'partial'));

        $manager = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => User::ROLE_ADMIN,
        ]);
        $date = now()->toDateString();
        $this->actingAs($manager)
            ->get("/reportes?from={$date}&to={$date}")
            ->assertInertia(fn ($page) => $page
                ->where('kpis.gross_sales', 500)
                ->where('kpis.returns_total', 200)
                ->where('kpis.total_sales', 300));
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/devoluciones')->assertRedirect(route('login'));
    }
}
