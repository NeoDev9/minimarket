<?php

namespace App\Http\Controllers;

use App\Exports\Reportes\ReporteWorkbook;
use App\Services\Reportes\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display the sales report for the selected period.
     */
    public function index(Request $request, ReporteService $service): InertiaResponse
    {
        return Inertia::render('Reports/Index', $this->gather($request, $service));
    }

    /**
     * Export the report as a CSV file (Excel friendly).
     */
    public function export(Request $request, ReporteService $service): StreamedResponse
    {
        $data = $this->gather($request, $service, 5000);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                throw new RuntimeException('No se pudo abrir la salida del reporte CSV.');
            }

            fwrite($out, "\xEF\xBB\xBF");

            $put = fn (array $row) => fputcsv($out, $row, ';');

            $put(['REPORTE DE VENTAS']);
            $put([
                'Periodo',
                Carbon::parse($data['from'])->format('d/m/Y'),
                'al',
                Carbon::parse($data['to'])->format('d/m/Y'),
            ]);
            $put([]);
            $put(['Ventas brutas', number_format($data['kpis']['gross_sales'], 2)]);
            $put(['Notas de crédito aceptadas', number_format($data['kpis']['returns_total'], 2)]);
            $put(['Ventas netas', number_format($data['kpis']['total_sales'], 2)]);
            $put(['N° de ventas', $data['kpis']['sales_count']]);
            $put(['Ticket promedio', number_format($data['kpis']['average_ticket'], 2)]);
            $put(['Impuestos', number_format($data['kpis']['total_tax'], 2)]);
            $put([]);

            $put(['VENTAS POR CATEGORÍA']);
            $put(['Categoría', 'Importe']);
            foreach ($data['categories'] as $category) {
                $put([$category['name'], number_format($category['value'], 2)]);
            }
            $put([]);

            $put(['PRODUCTOS MÁS VENDIDOS']);
            $put(['Producto', 'Cantidad', 'Importe']);
            foreach ($data['topProducts'] as $product) {
                $put([$product['name'], $product['quantity'], number_format($product['total'], 2)]);
            }
            $put([]);

            $put(['MÉTODOS DE PAGO']);
            $put(['Método', 'Cantidad', 'Total']);
            foreach ($data['paymentMethods'] as $payment) {
                $put([$this->paymentLabel($payment['method']), $payment['count'], number_format($payment['total'], 2)]);
            }
            $put([]);

            $put(['VENTAS DEL PERIODO']);
            $put(['Comprobante', 'Fecha', 'Cliente', 'Estado', 'Subtotal', 'Impuesto', 'Total', 'Pagado']);
            foreach ($data['sales'] as $sale) {
                $put([
                    $sale['invoice_number'],
                    $sale['invoice_date'],
                    $sale['customer'],
                    $sale['status'],
                    number_format($sale['subtotal'], 2),
                    number_format($sale['tax'], 2),
                    number_format($sale['total'], 2),
                    number_format($sale['amount_paid'], 2),
                ]);
            }

            fclose($out);
        }, $this->filename($data, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export the report as an Excel workbook.
     */
    public function exportExcel(Request $request, ReporteService $service): BinaryFileResponse
    {
        $data = $this->gather($request, $service, 5000);

        return Excel::download(new ReporteWorkbook($data), $this->filename($data, 'xlsx'));
    }

    /**
     * Export the report as a PDF document.
     */
    public function exportPdf(Request $request, ReporteService $service): Response
    {
        $data = $this->gather($request, $service, 500);

        $pdf = Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download($this->filename($data, 'pdf'));
    }

    /**
     * Validate the request and gather the report data.
     *
     * @return array<string, mixed>
     */
    private function gather(Request $request, ReporteService $service, int $perPage = 50): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'range' => ['nullable', 'in:'.implode(',', ReporteService::PRESETS)],
            'status' => ['nullable', 'in:draft,pending,paid,cancelled'],
            'search' => ['nullable', 'string', 'max:100'],
        ], [
            'from.date' => 'La fecha inicial no es válida.',
            'to.date' => 'La fecha final no es válida.',
            'to.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'range.in' => 'El periodo seleccionado no es válido.',
        ]);

        $range = $validated['range'] ?? null;

        if ($range === null && ! $request->filled('from') && ! $request->filled('to')) {
            $range = 'mes';
        }

        return $service->gather(
            $range,
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            $validated['status'] ?? null,
            $validated['search'] ?? null,
            $perPage,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function filename(array $data, string $extension): string
    {
        return 'reporte_'.str_replace('-', '', $data['from']).'_'.str_replace('-', '', $data['to']).'.'.$extension;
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
