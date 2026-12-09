<?php

namespace App\Services\Reportes;

use App\Models\Devolucion;
use App\Models\Producto;
use App\Models\Venta;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReporteService
{
    public const PRESETS = ['hoy', '7d', 'mes', 'mes_anterior', 'anio'];

    public const MAX_DAYS = 366;

    /**
     * Gather every dataset required by the reports page and its exports.
     *
     * @return array<string, mixed>
     */
    public function gather(
        ?string $range,
        ?string $from,
        ?string $to,
        ?string $status = null,
        ?string $search = null,
        int $perPage = 50,
    ): array {
        $period = $this->resolvePeriod($range, $from, $to);
        $tiendaId = auth()->user()?->tienda_id;

        $currentQuery = $this->salesQuery($period['start'], $period['end']);
        $previousQuery = $this->salesQuery($period['previous_start'], $period['previous_end']);

        $currentSeries = $this->dailyTotals($currentQuery, $period['start'], $period['end']);
        $previousSeries = $this->dailyTotals($previousQuery, $period['previous_start'], $period['previous_end']);

        $series = array_map(
            fn (array $point, int $index): array => [
                'date' => $point['date'],
                'total' => $point['total'],
                'previous_total' => $previousSeries[$index]['total'] ?? 0.0,
            ],
            $currentSeries,
            array_keys($currentSeries),
        );

        return [
            'from' => $period['start']->toDateString(),
            'to' => $period['end']->toDateString(),
            'range' => $period['range'],
            'previous_from' => $period['previous_start']->toDateString(),
            'previous_to' => $period['previous_end']->toDateString(),
            'kpis' => $this->kpis($currentQuery, $period['start'], $period['end']),
            'previousKpis' => $this->kpis($previousQuery, $period['previous_start'], $period['previous_end']),
            'series' => $series,
            'categories' => $this->categoryTotals($period['start'], $period['end'], $tiendaId),
            'topProducts' => $this->topProducts($period['start'], $period['end'], $tiendaId),
            'paymentMethods' => $this->paymentMethods($currentQuery),
            'sales' => $this->sales($currentQuery, $status, $search, $perPage),
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ];
    }

    /**
     * Resolve the active period and the matching previous comparison period.
     *
     * @return array{start: CarbonInterface, end: CarbonInterface, previous_start: CarbonInterface, previous_end: CarbonInterface, range: string|null}
     */
    private function resolvePeriod(?string $range, ?string $from, ?string $to): array
    {
        $now = now();
        $resolvedRange = $range;

        switch ($range) {
            case 'hoy':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case '7d':
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'mes_anterior':
                $start = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $end = $now->copy()->subMonthNoOverflow()->endOfMonth();
                break;
            case 'anio':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfDay();
                break;
            case 'mes':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfDay();
                break;
            default:
                $resolvedRange = null;
                $start = $from
                    ? Carbon::parse($from)->startOfDay()
                    : $now->copy()->startOfMonth();
                $end = $to
                    ? Carbon::parse($to)->endOfDay()
                    : $now->copy()->endOfDay();
        }

        $days = (int) $start->diffInDays($end) + 1;

        if ($days > self::MAX_DAYS) {
            throw ValidationException::withMessages([
                'to' => 'El periodo no puede superar los '.self::MAX_DAYS.' días.',
            ]);
        }

        $previousEnd = $start->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();

        return [
            'start' => $start,
            'end' => $end,
            'previous_start' => $previousStart,
            'previous_end' => $previousEnd,
            'range' => $resolvedRange,
        ];
    }

    /**
     * @return Builder<Venta>
     */
    private function salesQuery(CarbonInterface $start, CarbonInterface $end): Builder
    {
        return Venta::query()
            ->whereBetween('fecha_emision', [$start->toDateString(), $end->toDateString()])
            ->where('estado', '!=', 'cancelled');
    }

    /**
     * @param  Builder<Venta>  $query
     * @return array{gross_sales: float, returns_total: float, total_sales: float, sales_count: int, average_ticket: float, total_tax: float, low_stock_count: int}
     */
    private function kpis(Builder $query, CarbonInterface $start, CarbonInterface $end): array
    {
        $grossSales = (float) (clone $query)->sum('total');
        $grossTax = (float) (clone $query)->sum('igv');
        $returnsTotal = (float) $this->acceptedReturnsQuery($start, $end)->sum('total');
        $returnsTax = (float) $this->acceptedReturnsQuery($start, $end)->sum('igv');
        $totalSales = round($grossSales - $returnsTotal, 2);
        $totalTax = round($grossTax - $returnsTax, 2);
        $salesCount = (clone $query)->count();

        return [
            'gross_sales' => round($grossSales, 2),
            'returns_total' => round($returnsTotal, 2),
            'total_sales' => $totalSales,
            'sales_count' => $salesCount,
            'average_ticket' => $salesCount > 0 ? round($totalSales / $salesCount, 2) : 0.0,
            'total_tax' => $totalTax,
            'low_stock_count' => Producto::whereColumn('stock', '<=', 'stock_minimo')->count(),
        ];
    }

    /**
     * @param  Builder<Venta>  $query
     * @return list<array{date: string, total: float}>
     */
    private function dailyTotals(Builder $query, CarbonInterface $start, CarbonInterface $end): array
    {
        $daily = (clone $query)
            ->selectRaw('DATE(fecha_emision) as day, SUM(total) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');
        $returns = $this->acceptedReturnsQuery($start, $end)
            ->selectRaw('DATE(fecha_devolucion) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = [];
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            $key = $cursor->toDateString();
            $series[] = [
                'date' => $key,
                'total' => round((float) ($daily[$key] ?? 0) - (float) ($returns[$key] ?? 0), 2),
            ];
            $cursor = $cursor->addDay();
        }

        return $series;
    }

    /** @return Builder<Devolucion> */
    private function acceptedReturnsQuery(CarbonInterface $start, CarbonInterface $end): Builder
    {
        return Devolucion::query()
            ->where('estado', 'confirmed')
            ->where('estado_sunat', 'accepted')
            ->whereBetween('fecha_devolucion', [$start->toDateString(), $end->toDateString()]);
    }

    /**
     * @return Collection<int, array{name: string, value: float}>
     */
    private function categoryTotals(CarbonInterface $start, CarbonInterface $end, ?int $tiendaId): Collection
    {
        $rows = DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->join('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->where('ventas.tienda_id', $tiendaId)
            ->where('ventas.estado', '!=', 'cancelled')
            ->whereBetween('ventas.fecha_emision', [$start->toDateString(), $end->toDateString()])
            ->select(
                DB::raw("COALESCE(categorias.nombre, 'Sin categoría') as name"),
                DB::raw('SUM(detalle_ventas.total) as total')
            )
            ->groupByRaw("COALESCE(categorias.nombre, 'Sin categoría')")
            ->orderByDesc('total')
            ->get();

        $maxCategories = 10;

        $categories = $rows
            ->take($maxCategories)
            ->map(fn ($row) => [
                'name' => (string) $row->name,
                'value' => (float) $row->total,
            ])
            ->values();

        $remaining = $rows->slice($maxCategories);

        if ($remaining->isNotEmpty()) {
            $categories->push([
                'name' => 'Otros',
                'value' => (float) $remaining->sum('total'),
            ]);
        }

        return $categories;
    }

    /**
     * @return Collection<int, array{name: string, quantity: int, total: float}>
     */
    private function topProducts(CarbonInterface $start, CarbonInterface $end, ?int $tiendaId): Collection
    {
        return DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->join('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->where('ventas.tienda_id', $tiendaId)
            ->where('ventas.estado', '!=', 'cancelled')
            ->whereBetween('ventas.fecha_emision', [$start->toDateString(), $end->toDateString()])
            ->select(
                'productos.nombre as name',
                DB::raw('SUM(detalle_ventas.cantidad) as quantity'),
                DB::raw('SUM(detalle_ventas.total) as total')
            )
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'name' => (string) $row->name,
                'quantity' => (int) $row->quantity,
                'total' => (float) $row->total,
            ])
            ->values();
    }

    /**
     * @param  Builder<Venta>  $query
     * @return Collection<int, array{method: string|null, total: float, count: int}>
     */
    private function paymentMethods(Builder $query): Collection
    {
        return (clone $query)
            ->toBase()
            ->select(
                'metodo_pago as method',
                DB::raw('SUM(total) as total'),
                DB::raw('COUNT(*) as count'),
            )
            ->groupBy('metodo_pago')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'method' => $row->method !== null ? (string) $row->method : null,
                'total' => (float) $row->total,
                'count' => (int) $row->count,
            ])
            ->values();
    }

    /**
     * @param  Builder<Venta>  $query
     * @return LengthAwarePaginator<int, array{
     *     id: int,
     *     invoice_number: string|null,
     *     invoice_date: string,
     *     customer: string,
     *     status: string,
     *     subtotal: float,
     *     tax: float,
     *     total: float,
     *     amount_paid: float
     * }>
     */
    private function sales(Builder $query, ?string $status, ?string $search, int $perPage): LengthAwarePaginator
    {
        return (clone $query)
            ->with('cliente')
            ->when($status, fn (Builder $query) => $query->where('estado', $status))
            ->when($search, function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('numero_comprobante', 'like', $term)
                        ->orWhereHas('cliente', fn (Builder $cliente) => $cliente->where('nombre', 'like', $term));
                });
            })
            ->latest('fecha_emision')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Venta $venta) => [
                'id' => $venta->id,
                'invoice_number' => $venta->numero_comprobante,
                'invoice_date' => $venta->fecha_emision->format('Y-m-d'),
                'customer' => $venta->cliente->nombre,
                'status' => $venta->estado,
                'subtotal' => (float) $venta->subtotal,
                'tax' => (float) $venta->igv,
                'total' => (float) $venta->total,
                'amount_paid' => (float) $venta->monto_pagado,
            ]);
    }
}
