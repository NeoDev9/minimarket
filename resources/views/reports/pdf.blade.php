<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Ventas</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { color: #1f2937; font-size: 11px; margin: 0; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #0f766e; }
        .muted { color: #6b7280; font-size: 10px; }
        .section { margin-top: 16px; }
        .section h2 { font-size: 12px; color: #0f766e; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 4px 6px; border-bottom: 1px solid #e5e7eb; }
        th { background: #f3f4f6; font-size: 9px; text-transform: uppercase; color: #4b5563; }
        .right { text-align: right; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin-top: 10px; }
        .kpis td { background: #f0fdfa; border: 1px solid #99f6e4; padding: 8px; width: 20%; }
        .kpis .label { font-size: 9px; color: #0f766e; text-transform: uppercase; }
        .kpis .value { font-size: 14px; font-weight: bold; margin-top: 3px; }
        .footer { margin-top: 14px; font-size: 9px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    @php
        $statusLabels = [
            'draft' => 'Borrador',
            'pending' => 'Pendiente',
            'paid' => 'Pagada',
            'cancelled' => 'Cancelada',
        ];
        $paymentLabels = [
            'efectivo' => 'Efectivo',
            'yape' => 'Yape',
            'plin' => 'Plin',
            'tarjeta' => 'Tarjeta',
        ];
    @endphp

    <h1>Reporte de Ventas</h1>
    <div class="muted">
        Periodo: {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}
        &middot; Generado: {{ now()->format('d/m/Y H:i') }}
    </div>

    <table class="kpis">
        <tr>
            <td>
                <div class="label">Ventas brutas</div>
                <div class="value">S/ {{ number_format($kpis['gross_sales'], 2) }}</div>
            </td>
            <td>
                <div class="label">Notas de crédito</div>
                <div class="value">S/ {{ number_format($kpis['returns_total'], 2) }}</div>
            </td>
            <td>
                <div class="label">Ventas netas</div>
                <div class="value">S/ {{ number_format($kpis['total_sales'], 2) }}</div>
            </td>
            <td>
                <div class="label">N° de ventas</div>
                <div class="value">{{ $kpis['sales_count'] }}</div>
            </td>
            <td>
                <div class="label">Impuestos</div>
                <div class="value">S/ {{ number_format($kpis['total_tax'], 2) }}</div>
            </td>
        </tr>
    </table>

    <div class="section">
        <h2>Ventas por categoría</h2>
        <table>
            <thead>
                <tr>
                    <th>Categoría</th>
                    <th class="right">Importe</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category['name'] }}</td>
                        <td class="right">S/ {{ number_format($category['value'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2">Sin datos en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Productos más vendidos</h2>
        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th class="right">Cantidad</th>
                    <th class="right">Importe</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($topProducts as $product)
                    <tr>
                        <td>{{ $product['name'] }}</td>
                        <td class="right">{{ $product['quantity'] }}</td>
                        <td class="right">S/ {{ number_format($product['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Sin datos en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Métodos de pago</h2>
        <table>
            <thead>
                <tr>
                    <th>Método</th>
                    <th class="right">Cantidad</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($paymentMethods as $payment)
                    <tr>
                        <td>{{ $paymentLabels[$payment['method']] ?? 'Otro' }}</td>
                        <td class="right">{{ $payment['count'] }}</td>
                        <td class="right">S/ {{ number_format($payment['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Sin datos en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Ventas del periodo</h2>
        <table>
            <thead>
                <tr>
                    <th>Comprobante</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Estado</th>
                    <th class="right">Subtotal</th>
                    <th class="right">Impuesto</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr>
                        <td>{{ $sale['invoice_number'] }}</td>
                        <td>{{ \Carbon\Carbon::parse($sale['invoice_date'])->format('d/m/Y') }}</td>
                        <td>{{ $sale['customer'] }}</td>
                        <td>{{ $statusLabels[$sale['status']] ?? $sale['status'] }}</td>
                        <td class="right">S/ {{ number_format($sale['subtotal'], 2) }}</td>
                        <td class="right">S/ {{ number_format($sale['tax'], 2) }}</td>
                        <td class="right">S/ {{ number_format($sale['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Sin ventas en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="footer">
        Documento generado automáticamente por el sistema de minimarket.
    </div>
</body>
</html>
