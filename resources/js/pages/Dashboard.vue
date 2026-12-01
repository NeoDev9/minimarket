<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Edit2,
    PackageCheck,
    ScanBarcode,
    Store,
    TrendingUp,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import DashboardChart from '@/components/charts/DashboardChart.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Panel',
                href: dashboard(),
            },
        ],
    },
});

interface Stats {
    today_total: number;
    today_count: number;
    month_total: number;
    month_count: number;
    products_count: number;
    low_stock_count: number;
    pending_count: number;
    customers_count: number;
}

interface RecentSale {
    id: number;
    invoice_number: string;
    customer: string;
    status: string;
    invoice_date: string;
    total: number;
}

interface LowStockProduct {
    id: number;
    name: string;
    stock: number;
    min_stock: number;
}

interface TopProduct {
    name: string;
    quantity: number;
    total: number;
}

interface PlatformStore {
    id: number;
    name: string;
    is_active: boolean;
    max_cashiers: number;
    cashiers_count: number;
    users_count: number;
}

interface PlatformStats {
    stores_total: number;
    stores_active: number;
    users_total: number;
    cashiers_total: number;
    cashier_limit_total: number;
    month_total: number;
    month_count: number;
    stores: PlatformStore[];
}

interface DailySalesChart {
    dates: string[];
    amounts: number[];
    previous_amounts?: number[];
}

interface CategoryDistribution {
    categories: Array<{ name: string; value: number }>;
}

interface TopProductsChart {
    products: string[];
    quantities: number[];
}

interface Props {
    stats: Stats;
    recentSales: RecentSale[];
    lowStockProducts: LowStockProduct[];
    topProducts: TopProduct[];
    platform?: PlatformStats;
    dailySalesChart?: DailySalesChart;
    categoryDistribution?: CategoryDistribution;
    paymentMethodsChart?: CategoryDistribution;
    topProductsChart?: TopProductsChart;
}

const {
    stats,
    recentSales,
    lowStockProducts,
    platform,
    dailySalesChart,
    categoryDistribution,
    paymentMethodsChart,
    topProductsChart,
} = defineProps<Props>();

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDate = (date: string) => new Date(date).toLocaleDateString('es-PE');

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        paid: 'Pagada',
        cancelled: 'Cancelada',
    };
    return labels[status] || status;
};

const getStatusVariant = (status: string) => {
    const variants: Record<string, 'secondary' | 'outline' | 'destructive'> = {
        draft: 'outline',
        pending: 'outline',
        paid: 'secondary',
        cancelled: 'destructive',
    };
    return variants[status] || 'outline';
};
</script>

<template>
    <Head title="Panel" />

    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Panel de plataforma (superadmin) -->
        <template v-if="platform">
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Panel</h1>
                    <p class="text-sm text-muted-foreground">
                        Resumen de la plataforma
                    </p>
                </div>
                <Button as-child>
                    <Link href="/tiendas">
                        <Store class="h-4 w-4" />
                        Administrar tiendas
                    </Link>
                </Button>
            </div>

            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <Card
                    class="border-2 border-teal-600 bg-gradient-to-br from-teal-600 to-teal-700 text-white shadow-lg shadow-teal-600/50"
                >
                    <CardHeader>
                        <CardDescription class="text-teal-100"
                            >Tiendas activas</CardDescription
                        >
                        <CardTitle
                            class="font-mono text-2xl font-semibold text-white"
                        >
                            {{ platform.stores_active }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-teal-50">
                        de {{ platform.stores_total }} en total
                    </CardContent>
                </Card>

                <Card
                    class="border-2 border-cyan-600 bg-gradient-to-br from-cyan-600 to-cyan-700 text-white shadow-lg shadow-cyan-600/50"
                >
                    <CardHeader>
                        <CardDescription class="text-cyan-100"
                            >Usuarios</CardDescription
                        >
                        <CardTitle
                            class="font-mono text-2xl font-semibold text-white"
                        >
                            {{ platform.users_total }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-cyan-50">
                        {{ platform.cashiers_total }} cajeros en
                        {{ platform.stores_active }} tiendas activas
                    </CardContent>
                </Card>

                <Card
                    class="border-2 border-emerald-600 bg-gradient-to-br from-emerald-600 to-emerald-700 text-white shadow-lg shadow-emerald-600/50"
                >
                    <CardHeader>
                        <CardDescription class="text-emerald-100"
                            >Ventas del mes</CardDescription
                        >
                        <CardTitle
                            class="font-mono text-2xl font-semibold text-white"
                        >
                            {{ formatCurrency(platform.month_total) }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-emerald-50">
                        {{ platform.month_count }} facturas
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0"
                >
                    <div>
                        <CardTitle>Tiendas</CardTitle>
                        <CardDescription>
                            {{ platform.cashiers_total }} de
                            {{ platform.cashier_limit_total }} cajeros usados en
                            total
                        </CardDescription>
                    </div>
                    <Link
                        href="/tiendas"
                        class="text-sm font-medium text-primary hover:underline"
                    >
                        Ver todas
                    </Link>
                </CardHeader>

                <CardContent class="p-0">
                    <p
                        v-if="platform.stores.length === 0"
                        class="p-6 text-sm text-muted-foreground"
                    >
                        Todavía no hay tiendas registradas.
                    </p>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-y border-border bg-muted/50">
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Tienda
                                    </th>
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Estado
                                    </th>
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Cajeros
                                    </th>
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Usuarios
                                    </th>
                                    <th
                                        class="px-4 py-2 text-right text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="store in platform.stores"
                                    :key="store.id"
                                    class="hover:bg-muted/50"
                                >
                                    <td class="px-4 py-3 text-sm font-medium">
                                        {{ store.name }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <Badge
                                            :variant="
                                                store.is_active
                                                    ? 'secondary'
                                                    : 'destructive'
                                            "
                                        >
                                            {{
                                                store.is_active
                                                    ? 'Activa'
                                                    : 'Inactiva'
                                            }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ store.cashiers_count }} /
                                        {{ store.max_cashiers }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ store.users_count }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        <Link
                                            :href="`/tiendas/${store.id}/edit`"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted"
                                            title="Editar tienda"
                                        >
                                            <Edit2 class="h-4 w-4" />
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </template>

        <!-- Panel de tienda (admin y cajero) -->
        <template v-else>
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Panel</h1>
                    <p class="text-sm text-muted-foreground">
                        Resumen de la actividad de tu tienda
                    </p>
                </div>
                <Button as-child>
                    <Link href="/punto-de-venta">
                        <ScanBarcode class="h-4 w-4" />
                        Abrir punto de venta
                    </Link>
                </Button>
            </div>

            <div class="grid auto-rows-min gap-4 md:grid-cols-2 xl:grid-cols-4">
                <Card
                    class="border-2 border-emerald-600 bg-gradient-to-br from-emerald-600 to-emerald-700 text-white shadow-lg shadow-emerald-600/50"
                >
                    <CardHeader>
                        <CardDescription class="text-emerald-100"
                            >Ventas de hoy</CardDescription
                        >
                        <CardTitle
                            class="font-mono text-2xl font-semibold text-white"
                        >
                            {{ formatCurrency(stats.today_total) }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-emerald-50">
                        {{ stats.today_count }} facturas
                    </CardContent>
                </Card>

                <Card
                    class="border-2 border-teal-600 bg-gradient-to-br from-teal-600 to-teal-700 text-white shadow-lg shadow-teal-600/50"
                >
                    <CardHeader>
                        <CardDescription class="text-teal-100"
                            >Ventas del mes</CardDescription
                        >
                        <CardTitle
                            class="font-mono text-2xl font-semibold text-white"
                        >
                            {{ formatCurrency(stats.month_total) }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-teal-50">
                        {{ stats.month_count }} facturas
                    </CardContent>
                </Card>

                <Card
                    class="border-2 border-amber-600 bg-gradient-to-br from-amber-600 to-amber-700 text-white shadow-lg shadow-amber-600/50"
                >
                    <CardHeader>
                        <CardDescription class="text-amber-100"
                            >Productos</CardDescription
                        >
                        <CardTitle
                            class="font-mono text-2xl font-semibold text-white"
                        >
                            {{ stats.products_count }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-amber-50">
                        {{ stats.low_stock_count }} con stock bajo
                    </CardContent>
                </Card>

                <Card
                    class="border-2 border-slate-600 bg-gradient-to-br from-slate-600 to-slate-700 text-white shadow-lg shadow-slate-600/50"
                >
                    <CardHeader>
                        <CardDescription class="text-slate-100"
                            >Pendientes</CardDescription
                        >
                        <CardTitle
                            class="font-mono text-2xl font-semibold text-white"
                        >
                            {{ stats.pending_count }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-slate-50">
                        {{ stats.customers_count }} clientes registrados
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardContent class="p-4">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <DashboardChart
                            v-if="dailySalesChart"
                            type="line"
                            title="Ventas del Mes"
                            subtitle="Ingresos diarios del mes actual"
                            :data="{
                                xAxisData: dailySalesChart.dates,
                                seriesData: dailySalesChart.amounts,
                                previousSeriesData:
                                    dailySalesChart.previous_amounts,
                            }"
                            :options="{
                                yAxisName: 'Monto (PEN)',
                                showArea: true,
                            }"
                            height="320px"
                            frameless
                        />

                        <DashboardChart
                            v-if="categoryDistribution"
                            type="bar"
                            title="Ventas por Categoría"
                            :data="{
                                xAxisData: categoryDistribution.categories.map(
                                    (c) => c.name,
                                ),
                                seriesData: categoryDistribution.categories.map(
                                    (c) => c.value,
                                ),
                            }"
                            :options="{
                                yAxisName: 'Monto (PEN)',
                                currency: true,
                            }"
                            height="320px"
                            frameless
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Gráficos -->
            <div class="grid gap-4 lg:grid-cols-2">
                <DashboardChart
                    v-if="paymentMethodsChart"
                    type="pie"
                    title="Métodos de Pago"
                    subtitle="Ventas del mes por método de pago"
                    :data="paymentMethodsChart"
                    :options="{
                        donut: true,
                        showLegend: true,
                        currency: true,
                    }"
                    height="320px"
                />

                <DashboardChart
                    v-if="topProductsChart"
                    type="bar"
                    title="Más vendidos del mes"
                    :data="{
                        xAxisData: topProductsChart.products,
                        seriesData: topProductsChart.quantities,
                    }"
                    :options="{
                        yAxisName: 'Unidades',
                        showDataLabel: true,
                    }"
                    height="320px"
                />
            </div>

            <!-- Tablas -->
            <div class="grid gap-4 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Últimas ventas</CardTitle>
                        <Link
                            href="/ventas"
                            class="text-sm font-medium text-primary hover:underline"
                        >
                            Ver todas
                        </Link>
                    </CardHeader>

                    <CardContent class="p-0">
                        <p
                            v-if="recentSales.length === 0"
                            class="p-6 text-sm text-muted-foreground"
                        >
                            Todavía no hay ventas registradas.
                        </p>

                        <div v-else class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr
                                        class="border-y border-border bg-muted/50"
                                    >
                                        <th
                                            class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Factura
                                        </th>
                                        <th
                                            class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Cliente
                                        </th>
                                        <th
                                            class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Estado
                                        </th>
                                        <th
                                            class="px-4 py-2 text-right text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Total
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    <tr
                                        v-for="sale in recentSales"
                                        :key="sale.id"
                                        class="hover:bg-muted/50"
                                    >
                                        <td class="px-4 py-3 text-sm">
                                            <Link
                                                :href="`/ventas/${sale.id}`"
                                                class="font-medium text-primary hover:underline"
                                            >
                                                {{ sale.invoice_number }}
                                            </Link>
                                            <div
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{
                                                    formatDate(
                                                        sale.invoice_date,
                                                    )
                                                }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            {{ sale.customer }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <Badge
                                                :variant="
                                                    getStatusVariant(
                                                        sale.status,
                                                    )
                                                "
                                            >
                                                {{
                                                    getStatusLabel(sale.status)
                                                }}
                                            </Badge>
                                        </td>
                                        <td
                                            class="px-4 py-3 text-right text-sm font-medium"
                                        >
                                            {{ formatCurrency(sale.total) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <Card class="flex flex-col">
                    <CardHeader>
                        <div class="flex items-center justify-between gap-2">
                            <CardTitle>Productos con stock bajo</CardTitle>
                            <Badge variant="secondary">
                                {{ lowStockProducts?.length ?? 0 }}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent class="flex flex-1 flex-col p-0">
                        <div
                            v-if="!lowStockProducts?.length"
                            class="flex flex-1 flex-col items-center justify-center gap-2 p-6 text-center text-muted-foreground"
                        >
                            <PackageCheck class="h-8 w-8 text-emerald-600" />
                            <p class="text-sm">
                                Todos los productos tienen stock suficiente.
                            </p>
                        </div>
                        <ul v-else class="divide-y divide-border">
                            <li
                                v-for="product in lowStockProducts"
                                :key="product.id"
                                class="flex items-center justify-between px-4 py-3 text-sm"
                            >
                                <span>{{ product.name }}</span>
                                <span class="text-muted-foreground">
                                    {{ product.stock }} / mín.
                                    {{ product.min_stock }}
                                </span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </template>
    </div>
</template>
