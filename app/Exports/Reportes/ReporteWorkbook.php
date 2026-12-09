<?php

namespace App\Exports\Reportes;

use Illuminate\Pagination\LengthAwarePaginator;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReporteWorkbook implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private array $data) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return [
            new ReporteResumenExport($this->data),
            new ReporteVentasExport($this->saleRows()),
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function saleRows(): array
    {
        $sales = $this->data['sales'];

        if (! $sales instanceof LengthAwarePaginator) {
            return [];
        }

        $rows = [];

        foreach ($sales->items() as $sale) {
            if (! is_array($sale)) {
                continue;
            }

            $rows[] = [
                $sale['invoice_number'] ?? '',
                $sale['invoice_date'] ?? '',
                $sale['customer'] ?? '',
                $sale['status'] ?? '',
                $sale['subtotal'] ?? 0,
                $sale['tax'] ?? 0,
                $sale['total'] ?? 0,
                $sale['amount_paid'] ?? 0,
            ];
        }

        return $rows;
    }
}
