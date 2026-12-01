<?php

namespace App\Exports\Reportes;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReporteResumenExport implements FromArray, ShouldAutoSize, WithTitle
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private array $data) {}

    public function title(): string
    {
        return 'Resumen';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $data = $this->data;

        $rows = [
            ['REPORTE DE VENTAS'],
            ['Periodo', $data['from'], 'al', $data['to']],
            [],
            ['RESUMEN'],
            ['Indicador', 'Actual', 'Periodo anterior'],
            ['Ventas brutas', $data['kpis']['gross_sales'], $data['previousKpis']['gross_sales']],
            ['Notas de crédito aceptadas', $data['kpis']['returns_total'], $data['previousKpis']['returns_total']],
            ['Ventas netas', $data['kpis']['total_sales'], $data['previousKpis']['total_sales']],
            ['N° de ventas', $data['kpis']['sales_count'], $data['previousKpis']['sales_count']],
            ['Ticket promedio', $data['kpis']['average_ticket'], $data['previousKpis']['average_ticket']],
            ['Impuestos', $data['kpis']['total_tax'], $data['previousKpis']['total_tax']],
            ['Productos con stock bajo', $data['kpis']['low_stock_count'], $data['previousKpis']['low_stock_count']],
            [],
            ['VENTAS POR CATEGORÍA'],
            ['Categoría', 'Importe'],
        ];

        foreach ($data['categories'] as $category) {
            $rows[] = [$category['name'], $category['value']];
        }

        $rows[] = [];
        $rows[] = ['PRODUCTOS MÁS VENDIDOS'];
        $rows[] = ['Producto', 'Cantidad', 'Importe'];

        foreach ($data['topProducts'] as $product) {
            $rows[] = [$product['name'], $product['quantity'], $product['total']];
        }

        $rows[] = [];
        $rows[] = ['MÉTODOS DE PAGO'];
        $rows[] = ['Método', 'Cantidad', 'Total'];

        foreach ($data['paymentMethods'] as $payment) {
            $rows[] = [$this->paymentLabel($payment['method']), $payment['count'], $payment['total']];
        }

        return $rows;
    }

    private function paymentLabel(?string $method): string
    {
        return match ($method) {
            'efectivo' => 'Efectivo',
            'yape' => 'Yape',
            'plin' => 'Plin',
            'tarjeta' => 'Tarjeta',
            default => 'Otro',
        };
    }
}
