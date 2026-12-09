<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, FileText } from '@lucide/vue';
import DashboardChart from '@/components/charts/DashboardChart.vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface Kpis {
    gross_sales: number;
    returns_total: number;
    total_sales: number;
    sales_count: number;
    average_ticket: number;
    total_tax: number;
    low_stock_count: number;
}

interface DayPoint {
    date: string;
    total: number;
    previous_total: number;
}

interface CategoryRow {
    name: string;
    value: number;
}

interface TopProduct {
    name: string;
    quantity: number;
    total: number;
}

interface PaymentMethod {
    method: string | null;
    total: number;
    count: number;
}

interface SaleRow {
    id: number;
    invoice_number: string;
    invoice_date: string;
    customer: string;
    status: string;
    subtotal: number;
    tax: number;
    total: number;
    amount_paid: number;
}

interface PaginatedSales {
    data: SaleRow[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    from: string;
    to: string;
    range: string | null;
    previous_from: string;
    previous_to: string;
    kpis: Kpis;
    previousKpis: Kpis;
    series: DayPoint[];
    categories: CategoryRow[];
    topProducts: TopProduct[];
    paymentMethods: PaymentMethod[];
    sales: PaginatedSales;
    filters: {
        status: string | null;
        search: string | null;
    };
}

const props = defineProps<Props>();

const presets = [
    { value: 'hoy', label: 'Hoy' },
    { value: '7d', label: '7 días' },
    { value: 'mes', label: 'Este mes' },
    { value: 'mes_anterior', label: 'Mes anterior' },
    { value: 'anio', label: 'Este año' },
] as const;

const from = ref(props.from);
const to = ref(props.to);
const status = ref(props.filters.status ?? '');
const search = ref(props.filters.search ?? '');
const errors = ref<Record<string, string>>({});

watch(
    () => props.from,
    (value) => (from.value = value),
);
watch(
    () => props.to,
    (value) => (to.value = value),
);
watch(
    () => props.filters.status,
    (value) => (status.value = value ?? ''),
);
watch(
    () => props.filters.search,
    (value) => (search.value = value ?? ''),
);

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDate = (value: string) => {
    const [year, month, day] = value.split('-').map(Number);
    return new Date(year, month - 1, day).toLocaleDateString('es-PE');
};

const formatShortDate = (value: string) => {
    const [, month, day] = value.split('-');
    return `${day}/${month}`;
};

const methodLabel = (method: string | null): string =>
    ({
        efectivo: 'Efectivo',
        yape: 'Yape',
        plin: 'Plin',
        tarjeta: 'Tarjeta',
    })[method ?? ''] ?? 'Otro';

const getStatusLabel = (value: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        paid: 'Pagada',
        cancelled: 'Cancelada',
    };
    return labels[value] || value;
};

const getStatusVariant = (value: string) => {
    const variants: Record<string, 'secondary' | 'outline' | 'destructive'> = {
        draft: 'outline',
        pending: 'outline',
        paid: 'secondary',
        cancelled: 'destructive',
    };
    return variants[value] || 'outline';
};

const variation = (current: number, previous: number): number => {
    if (previous === 0) {
        return current > 0 ? 100 : 0;
    }
    return ((current - previous) / previous) * 100;
};

const deltaClass = (value: number) =>
    value > 0
        ? 'text-emerald-600'
        : value < 0
          ? 'text-red-600'
          : 'text-muted-foreground';

const deltaLabel = (value: number) =>
    `${value > 0 ? '+' : ''}${value.toFixed(1)}%`;

const kpiCards = computed(() => [
    {
        label: 'Ventas brutas',
        value: formatCurrency(props.kpis.gross_sales),
        delta: variation(
            props.kpis.gross_sales,
            props.previousKpis.gross_sales,
        ),
    },
    {
        label: 'Notas de crédito',
        value: formatCurrency(props.kpis.returns_total),
        delta: variation(
            props.kpis.returns_total,
            props.previousKpis.returns_total,
        ),
    },
    {
        label: 'Ventas netas',
        value: formatCurrency(props.kpis.total_sales),
        delta: variation(
            props.kpis.total_sales,
            props.previousKpis.total_sales,
        ),
    },
    {
        label: 'N° de ventas',
        value: props.kpis.sales_count.toLocaleString('es-PE'),
        delta: variation(
            props.kpis.sales_count,
            props.previousKpis.sales_count,
        ),
    },
    {
        label: 'Impuestos',
        value: formatCurrency(props.kpis.total_tax),
        delta: variation(props.kpis.total_tax, props.previousKpis.total_tax),
    },
]);

const chartDates = computed(() =>
    props.series.map((point) => formatShortDate(point.date)),
);
const chartAmounts = computed(() => props.series.map((point) => point.total));
const previousAmounts = computed(() =>
    props.series.map((point) => point.previous_total),
);
const categoryLabels = computed(() =>
    props.categories.map((category) => category.name),
);
const categoryValues = computed(() =>
    props.categories.map((category) => category.value),
);
const productLabels = computed(() =>
    props.topProducts.map((product) => product.name),
);
const productQuantities = computed(() =>
    props.topProducts.map((product) => product.quantity),
);
const paymentRows = computed(() =>
    props.paymentMethods.map((payment) => ({
        name: methodLabel(payment.method),
        value: payment.total,
    })),
);

const periodParams = () =>
    props.range ? { range: props.range } : { from: props.from, to: props.to };

const visit = (params: Record<string, string | undefined>) => {
    errors.value = {};
    router.get('/reportes', params, {
        preserveState: true,
        preserveScroll: true,
        onError: (err) => {
            errors.value = err as Record<string, string>;
        },
    });
};

const applyPreset = (range: string) => {
    visit({
        range,
        status: status.value || undefined,
        search: search.value || undefined,
    });
};

const applyDates = () => {
    visit({
        from: from.value,
        to: to.value,
        status: status.value || undefined,
        search: search.value || undefined,
    });
};

const applySalesFilters = () => {
    visit({
        ...periodParams(),
        status: status.value || undefined,
        search: search.value || undefined,
    });
};

const exportUrl = (format: 'csv' | 'excel' | 'pdf') => {
    const base =
        format === 'csv' ? '/reportes/export' : `/reportes/export/${format}`;
    const params = new URLSearchParams();

    if (props.range) {
        params.set('range', props.range);
    } else {
        params.set('from', props.from);
        params.set('to', props.to);
    }

    if (props.filters.status) {
        params.set('status', props.filters.status);
    }

    if (props.filters.search) {
        params.set('search', props.filters.search);
    }

    return `${base}?${params.toString()}`;
};
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Reportes
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Ventas del {{ formatDate(props.from) }} al
                    {{ formatDate(props.to) }}
                    <span class="block text-xs text-muted-foreground">
                        Comparado con {{ formatDate(props.previous_from) }} –
                        {{ formatDate(props.previous_to) }}
                    </span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    :href="exportUrl('excel')"
                    class="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground transition-colors hover:bg-muted"
                >
                    <FileSpreadsheet class="h-4 w-4 text-emerald-600" />
                    Excel
                </a>
                <a
                    :href="exportUrl('pdf')"
                    class="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground transition-colors hover:bg-muted"
                >
                    <FileText class="h-4 w-4 text-red-600" />
                    PDF
                </a>
                <a
                    :href="exportUrl('csv')"
                    class="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground transition-colors hover:bg-muted"
                >
                    <Download class="h-4 w-4 text-muted-foreground" />
                    CSV
                </a>
            </div>
        </div>

        <Card>
            <CardContent class="space-y-4 p-4">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="preset in presets"
                        :key="preset.value"
                        type="button"
                        class="rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors"
                        :class="
                            props.range === preset.value
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border bg-card text-foreground hover:bg-muted'
                        "
                        @click="applyPreset(preset.value)"
                    >
                        {{ preset.label }}
                    </button>
                </div>

                <div class="flex flex-col gap-3 md:flex-row md:items-end">
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                            >Desde</label
                        >
                        <input
                            v-model="from"
                            type="date"
                            class="mt-1 rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                            >Hasta</label
                        >
                        <input
                            v-model="to"
                            type="date"
                            class="mt-1 rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        />
                    </div>
                    <button
                        type="button"
                        class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                        @click="applyDates"
                    >
                        Aplicar
                    </button>
                    <p v-if="errors.from" class="text-sm text-red-600">
                        {{ errors.from }}
                    </p>
                    <p v-if="errors.to" class="text-sm text-red-600">
                        {{ errors.to }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <Card v-for="card in kpiCards" :key="card.label">
                <CardHeader class="gap-1 pb-2">
                    <CardDescription>{{ card.label }}</CardDescription>
                    <CardTitle class="font-mono text-2xl font-semibold">
                        {{ card.value }}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div
                        class="flex items-center gap-1 text-xs font-medium"
                        :class="deltaClass(card.delta)"
                    >
                        <span>{{
                            card.delta > 0 ? '▲' : card.delta < 0 ? '▼' : '•'
                        }}</span>
                        <span>{{ deltaLabel(card.delta) }}</span>
                        <span class="text-muted-foreground"
                            >vs periodo anterior</span
                        >
                    </div>
                </CardContent>
            </Card>
        </div>

        <DashboardChart
            type="line"
            title="Ventas por día"
            subtitle="Comparación con el periodo anterior"
            :data="{
                xAxisData: chartDates,
                seriesData: chartAmounts,
                previousSeriesData: previousAmounts,
            }"
            :options="{ yAxisName: 'Monto (PEN)', showArea: true }"
            height="340px"
        />

        <div class="grid gap-4 lg:grid-cols-3">
            <DashboardChart
                v-if="categories.length"
                type="bar"
                title="Ventas por categoría"
                :data="{
                    xAxisData: categoryLabels,
                    seriesData: categoryValues,
                }"
                :options="{ yAxisName: 'Monto (PEN)', currency: true }"
                height="320px"
            />

            <DashboardChart
                v-if="topProducts.length"
                type="bar"
                title="Productos más vendidos"
                :data="{
                    xAxisData: productLabels,
                    seriesData: productQuantities,
                }"
                :options="{ yAxisName: 'Unidades', showDataLabel: true }"
                height="320px"
            />

            <DashboardChart
                v-if="paymentMethods.length"
                type="pie"
                title="Métodos de pago"
                :data="{ categories: paymentRows }"
                :options="{ donut: true, showLegend: true, currency: true }"
                height="320px"
            />
        </div>

        <Card>
            <CardHeader
                class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
            >
                <div>
                    <CardTitle>Ventas del periodo</CardTitle>
                    <CardDescription>
                        {{ props.sales.total }} ventas · página
                        {{ props.sales.current_page }} de
                        {{ props.sales.last_page }}
                    </CardDescription>
                </div>

                <form
                    class="flex flex-wrap items-center gap-2"
                    @submit.prevent="applySalesFilters"
                >
                    <select
                        v-model="status"
                        class="rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    >
                        <option value="">Todos los estados</option>
                        <option value="draft">Borrador</option>
                        <option value="pending">Pendiente</option>
                        <option value="paid">Pagada</option>
                        <option value="cancelled">Cancelada</option>
                    </select>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Comprobante o cliente"
                        class="rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    />
                    <button
                        type="submit"
                        class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        Filtrar
                    </button>
                </form>
            </CardHeader>

            <CardContent class="p-0">
                <p
                    v-if="sales.data.length === 0"
                    class="p-6 text-sm text-muted-foreground"
                >
                    Sin ventas en el periodo.
                </p>

                <div v-else class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-y border-border bg-muted/50">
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
                                v-for="sale in sales.data"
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
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatDate(sale.invoice_date) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    {{ sale.customer }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="getStatusVariant(sale.status)"
                                    >
                                        {{ getStatusLabel(sale.status) }}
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

                <div
                    v-if="sales.last_page > 1"
                    class="flex flex-col gap-2 border-t border-border px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <span class="text-muted-foreground">
                        Mostrando {{ sales.from }}–{{ sales.to }} de
                        {{ sales.total }}
                    </span>

                    <div class="flex items-center gap-2">
                        <Link
                            v-if="sales.prev_page_url"
                            :href="sales.prev_page_url"
                            preserve-scroll
                            class="rounded-lg border border-border px-3 py-1.5 font-medium text-foreground hover:bg-muted"
                        >
                            Anterior
                        </Link>
                        <span
                            v-else
                            class="rounded-lg border border-border px-3 py-1.5 text-muted-foreground"
                        >
                            Anterior
                        </span>

                        <span class="text-muted-foreground">
                            Página {{ sales.current_page }} de
                            {{ sales.last_page }}
                        </span>

                        <Link
                            v-if="sales.next_page_url"
                            :href="sales.next_page_url"
                            preserve-scroll
                            class="rounded-lg border border-border px-3 py-1.5 font-medium text-foreground hover:bg-muted"
                        >
                            Siguiente
                        </Link>
                        <span
                            v-else
                            class="rounded-lg border border-border px-3 py-1.5 text-muted-foreground"
                        >
                            Siguiente
                        </span>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
