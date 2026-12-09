<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()->create(['tienda_id' => $this->tenant->id]);
        $this->cliente = Cliente::factory()->create(['tienda_id' => $this->tenant->id]);
    }

    private function createSale(float $total, string $status = 'paid', ?Cliente $customer = null, ?Tienda $tenant = null, ?string $date = null): Venta
    {
        $tenant ??= $this->tenant;
        $customer ??= $this->cliente;

        $sale = Venta::factory()
            ->for($tenant)
            ->for($customer)
            ->create([
                'status' => $status,
                'invoice_date' => $date ?? now()->toDateString(),
                'subtotal' => $total / 1.18,
                'tax' => $total - ($total / 1.18),
                'total' => $total,
            ]);

        $product = Producto::factory()->create([
            'tienda_id' => $tenant->id,
            'price' => $total,
        ]);

        $sale->detalles()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $total,
            'total' => $total,
        ]);

        return $sale;
    }

    public function test_usuario_puede_ver_el_reporte(): void
    {
        $this->createSale(1000);

        $response = $this->actingAs($this->user)->get('/reportes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/Index')
            ->where('kpis.sales_count', 1)
            ->where('kpis.total_sales', 1000));
    }

    public function test_reporte_calcula_kpis_del_periodo(): void
    {
        $this->createSale(1000);
        $this->createSale(500);
        $this->createSale(999, 'cancelled');

        $response = $this->actingAs($this->user)->get('/reportes?from='.now()->startOfMonth()->toDateString().'&to='.now()->toDateString());

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('kpis.total_sales', 1500)
            ->where('kpis.sales_count', 2)
            ->where('kpis.average_ticket', 750)
            ->has('series')
            ->has('topProducts'));
    }

    public function test_reporte_no_incluye_ventas_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create(['tienda_id' => $otherTenant->id]);
        $this->createSale(5000, 'paid', $otherCustomer, $otherTenant);

        $response = $this->actingAs($this->user)->get('/reportes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('kpis.total_sales', 0)
            ->where('kpis.sales_count', 0));
    }

    public function test_exporta_el_reporte_en_csv(): void
    {
        $sale = $this->createSale(1000);
        $sale->update(['numero_comprobante' => 'B001-00000001']);

        $response = $this->actingAs($this->user)->get('/reportes/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type') ?? '');

        $content = $response->streamedContent();
        $this->assertStringContainsString('REPORTE DE VENTAS', $content);
        $this->assertStringContainsString($sale->numero_comprobante, $content);
    }

    public function test_validacion_de_fechas_del_reporte(): void
    {
        $response = $this->actingAs($this->user)->get('/reportes?from=2026-01-10&to=2026-01-01');

        $response->assertSessionHasErrors('to');
    }

    public function test_dashboard_muestra_los_kpis_del_tenant(): void
    {
        $this->createSale(1000);

        $response = $this->actingAs($this->user)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('stats.month_total', 1000)
            ->where('stats.month_count', 1)
            ->has('recentSales', 1));
    }

    public function test_dashboard_no_mezcla_datos_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create(['tienda_id' => $otherTenant->id]);
        $this->createSale(5000, 'paid', $otherCustomer, $otherTenant);

        $response = $this->actingAs($this->user)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('stats.month_total', 0)
            ->has('recentSales', 0));
    }

    public function test_invitado_no_puede_ver_reportes(): void
    {
        $this->get('/reportes')->assertRedirect(route('login'));
    }

    public function test_reporte_compara_con_el_periodo_anterior_y_aplica_presets(): void
    {
        $this->createSale(1000);
        $this->createSale(400, 'paid', null, null, now()->subMonthNoOverflow()->endOfMonth()->toDateString());

        $current = $this->actingAs($this->user)->get('/reportes?range=mes');

        $current->assertOk();
        $current->assertInertia(fn ($page) => $page
            ->where('range', 'mes')
            ->where('kpis.total_sales', 1000)
            ->where('previousKpis.total_sales', 400)
            ->has('series')
            ->has('categories'));

        $previous = $this->actingAs($this->user)->get('/reportes?range=mes_anterior');

        $previous->assertOk();
        $previous->assertInertia(fn ($page) => $page
            ->where('range', 'mes_anterior')
            ->where('kpis.total_sales', 400));
    }

    public function test_reporte_expone_categorias_y_serie_con_comparacion(): void
    {
        $this->createSale(1000);

        $response = $this->actingAs($this->user)->get('/reportes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('categories', 1)
            ->where('categories.0.value', 1000)
            ->has('series')
            ->has('series.0.previous_total')
            ->has('paymentMethods'));
    }

    public function test_reporte_pagina_las_ventas(): void
    {
        Venta::factory()
            ->count(55)
            ->for($this->tenant)
            ->for($this->cliente)
            ->create([
                'status' => 'paid',
                'invoice_date' => now()->toDateString(),
                'subtotal' => 8.47,
                'tax' => 1.53,
                'total' => 10,
            ]);

        $response = $this->actingAs($this->user)->get('/reportes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('sales.data', 50)
            ->where('sales.current_page', 1)
            ->where('sales.last_page', 2)
            ->where('sales.total', 55));
    }

    public function test_exporta_el_reporte_en_excel(): void
    {
        $this->createSale(1000);

        $response = $this->actingAs($this->user)->get('/reportes/export/excel');

        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheet',
            $response->headers->get('Content-Type') ?? ''
        );
    }

    public function test_exporta_el_reporte_en_pdf(): void
    {
        $this->createSale(1000);

        $response = $this->actingAs($this->user)->get('/reportes/export/pdf');

        $response->assertOk();
        $this->assertStringContainsString(
            'application/pdf',
            $response->headers->get('Content-Type') ?? ''
        );
    }
}
