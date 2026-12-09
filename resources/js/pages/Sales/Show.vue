<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Ban,
    Edit2,
    ExternalLink,
    Printer,
    Send,
} from '@lucide/vue';
import ProductThumb from '@/components/ProductThumb.vue';
import { toast } from 'vue-sonner';
import type { Sale } from '@/types';

interface Props {
    sale: Sale;
}

const props = defineProps<Props>();
const emitProcessing = ref(false);
const logoFailed = ref(false);
const printedAt = ref(new Date());

const receiptNumber = computed(
    () =>
        props.sale.electronic_number ||
        props.sale.invoice_number ||
        String(props.sale.id).padStart(6, '0'),
);

const receiptMonth = computed(() => {
    const month = Number(props.sale.invoice_date.split('-')[1]);

    if (!Number.isInteger(month) || month < 1 || month > 12) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-PE', {
        month: 'long',
        timeZone: 'UTC',
    })
        .format(new Date(Date.UTC(2024, month - 1, 1)))
        .toUpperCase();
});

const receiptYear = computed(
    () => props.sale.invoice_date.split('-')[0] || '—',
);

const receiptConcept = computed(() => {
    if (props.sale.notes) {
        return props.sale.notes;
    }

    const productNames = (props.sale.items ?? []).map(
        (item) => item.product.name,
    );

    return productNames.length > 0
        ? productNames.join(', ')
        : 'Venta de productos';
});

const printDate = computed(() => printedAt.value.toLocaleDateString('es-PE'));

const printTime = computed(() =>
    printedAt.value.toLocaleTimeString('es-PE', {
        hour: '2-digit',
        minute: '2-digit',
    }),
);

const sunatHint = computed(() => {
    const description = (props.sale.sunat_description || '').toLowerCase();

    if (description.includes('baja de oficio')) {
        return 'El RUC del emisor está BAJA DE OFICIO en SUNAT. Regúlalo en SUNAT o usa una cuenta Nubefact válida.';
    }

    if (description.includes('serie')) {
        const series = props.sale.document_series;
        const label = series
            ? `La serie ${series}`
            : 'La serie del comprobante';

        return `${label} no está habilitada en la cuenta Nubefact. Usa una serie existente (por defecto BBB1 para boletas y FFF1 para facturas) o créala en Configuración → Locales y series.`;
    }

    return null;
});

const emitDocument = () => {
    emitProcessing.value = true;

    router.post(
        `/ventas/${props.sale.id}/emit`,
        {},
        {
            onSuccess: (page) => {
                const flash = page.props.flash as
                    | { success?: string; error?: string }
                    | undefined;

                if (flash?.error) {
                    toast.error(flash.error);
                } else {
                    toast.success(
                        flash?.success ?? 'Comprobante enviado a SUNAT',
                    );
                }
            },
            onError: () => toast.error('No se pudo emitir el comprobante'),
            onFinish: () => {
                emitProcessing.value = false;
            },
        },
    );
};

const anular = () => {
    if (!confirm('¿Anular esta venta? El registro permanecerá guardado.')) {
        return;
    }

    router.patch(
        `/ventas/${props.sale.id}/anular`,
        {},
        {
            onSuccess: () => toast.success('Venta anulada correctamente'),
            onError: () => toast.error('No se pudo anular la venta'),
        },
    );
};

const getSunatBadgeClass = (status?: string | null) => {
    const classes: Record<string, string> = {
        accepted: 'bg-success/10 text-success',
        generated: 'bg-warning/10 text-warning',
        pending: 'bg-warning/10 text-warning',
        rejected: 'bg-danger/10 text-danger',
        error: 'bg-danger/10 text-danger',
    };
    return classes[status ?? ''] || 'bg-muted/50 text-foreground/80';
};

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        paid: 'Pagada',
        cancelled: 'Cancelada',
    };
    return labels[status] || status;
};

const getStatusBadgeClass = (status: string) => {
    const classes: Record<string, string> = {
        draft: 'bg-muted/50 text-foreground/80',
        pending: 'bg-warning/10 text-warning',
        paid: 'bg-success/10 text-success',
        cancelled: 'bg-danger/10 text-danger',
    };
    return classes[status] || 'bg-muted/50 text-foreground/80';
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);
};

const formatAmount = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value);

const formatDate = (date?: string) => {
    return date ? new Date(date).toLocaleDateString('es-PE') : '—';
};

const printReceipt = async () => {
    printedAt.value = new Date();
    await nextTick();
    window.print();
};

const handleLogoError = () => {
    logoFailed.value = true;
};
</script>

<template>
    <div
        id="sale-receipt"
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <header class="receipt-print-header print-only">
            <div class="receipt-brand-mark">
                <img
                    v-if="!logoFailed"
                    :src="sale.store.logo_url || '/img/logo.png'"
                    :alt="`Logo de ${sale.store.name}`"
                    @error="handleLogoError"
                />
                <span v-else>{{ sale.store.name.slice(0, 1) }}</span>
            </div>
            <div class="receipt-store-details">
                <p class="receipt-store-name">{{ sale.store.name }}</p>
                <p v-if="sale.store.address">{{ sale.store.address }}</p>
                <p v-if="sale.store.phone || sale.store.email">
                    <span v-if="sale.store.phone">{{ sale.store.phone }}</span>
                    <span v-if="sale.store.phone && sale.store.email"> · </span>
                    <span v-if="sale.store.email">{{ sale.store.email }}</span>
                </p>
            </div>
            <div class="receipt-document-details">
                <p class="receipt-document-type">
                    {{ sale.document_label || 'RECIBO INTERNO' }}
                </p>
                <p v-if="sale.electronic_number">
                    {{ sale.electronic_number }}
                </p>
                <p v-else>Venta #{{ sale.id }}</p>
                <p>Fecha: {{ formatDate(sale.invoice_date) }}</p>
            </div>
        </header>

        <!-- Header -->
        <div
            class="screen-only flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-4">
                <Link
                    href="/ventas"
                    class="print-hidden inline-flex items-center justify-center rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted"
                >
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <div>
                    <h1
                        class="text-2xl font-semibold tracking-tight text-foreground"
                    >
                        {{
                            sale.document_label ||
                            sale.invoice_number ||
                            `Venta #${sale.id}`
                        }}
                    </h1>
                    <div class="mt-1 flex items-center gap-2">
                        <span
                            :class="[
                                'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                getStatusBadgeClass(sale.status),
                            ]"
                        >
                            {{ getStatusLabel(sale.status) }}
                        </span>
                        <span class="text-muted-foreground">
                            {{ formatDate(sale.invoice_date) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="print-hidden flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
                    @click="printReceipt"
                >
                    <Printer class="h-4 w-4" />
                    <span>Imprimir comprobante</span>
                </button>
                <Link
                    v-if="sale.can_edit_draft"
                    :href="`/ventas/${sale.id}/borrador`"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    <Edit2 class="h-4 w-4" />
                    <span>Editar borrador</span>
                </Link>
                <button
                    v-if="sale.can_anular"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg border border-danger/30 px-4 py-2 text-danger transition-colors hover:bg-danger/10"
                    @click="anular"
                >
                    <Ban class="h-4 w-4" />
                    <span>Anular</span>
                </button>
                <span
                    v-if="sale.requires_credit_note"
                    class="rounded-lg bg-warning/10 px-4 py-2 text-sm text-warning"
                >
                    Requiere nota de crédito
                </span>
            </div>
        </div>

        <div class="screen-summary grid gap-6 lg:grid-cols-3">
            <!-- Cliente -->
            <div class="rounded-xl border border-border bg-card p-6">
                <h2
                    class="text-sm font-semibold text-muted-foreground uppercase"
                >
                    Cliente
                </h2>
                <p class="mt-2 text-lg font-medium text-foreground">
                    {{ sale.customer.full_name }}
                </p>
                <dl class="mt-3 space-y-1 text-sm text-muted-foreground">
                    <div v-if="sale.customer.email">
                        {{ sale.customer.email }}
                    </div>
                    <div v-if="sale.customer.phone">
                        {{ sale.customer.phone }}
                    </div>
                    <div v-if="sale.customer.address">
                        {{ sale.customer.address }}
                    </div>
                    <div v-if="sale.customer.identification_number">
                        Doc: {{ sale.customer.identification_number }}
                    </div>
                </dl>
            </div>

            <!-- Fechas y referencia -->
            <div class="rounded-xl border border-border bg-card p-6">
                <h2
                    class="text-sm font-semibold text-muted-foreground uppercase"
                >
                    Fechas
                </h2>
                <dl class="mt-2 space-y-2 text-sm text-muted-foreground">
                    <div class="flex justify-between">
                        <dt>Vencimiento</dt>
                        <dd>{{ formatDate(sale.due_date) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Pago</dt>
                        <dd>{{ formatDate(sale.payment_date) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Referencia</dt>
                        <dd>{{ sale.reference_number || '—' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Totales -->
            <div class="rounded-xl border border-border bg-card p-6">
                <h2
                    class="text-sm font-semibold text-muted-foreground uppercase"
                >
                    Totales
                </h2>
                <dl class="mt-2 space-y-2 text-sm">
                    <div class="flex justify-between text-muted-foreground">
                        <dt>Operaciones gravadas</dt>
                        <dd>
                            {{ formatCurrency(sale.taxed_operations ?? 0) }}
                        </dd>
                    </div>
                    <div
                        v-if="(sale.exempt_operations ?? 0) > 0"
                        class="flex justify-between text-muted-foreground"
                    >
                        <dt>Operaciones exoneradas</dt>
                        <dd>
                            {{ formatCurrency(sale.exempt_operations ?? 0) }}
                        </dd>
                    </div>
                    <div
                        v-if="(sale.unaffected_operations ?? 0) > 0"
                        class="flex justify-between text-muted-foreground"
                    >
                        <dt>Operaciones inafectas</dt>
                        <dd>
                            {{
                                formatCurrency(sale.unaffected_operations ?? 0)
                            }}
                        </dd>
                    </div>
                    <div
                        v-if="(sale.total_discounts ?? 0) > 0"
                        class="flex justify-between text-muted-foreground"
                    >
                        <dt>Descuentos</dt>
                        <dd>{{ formatCurrency(sale.total_discounts ?? 0) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>Subtotal</dt>
                        <dd>{{ formatCurrency(sale.subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>IGV</dt>
                        <dd>{{ formatCurrency(sale.tax) }}</dd>
                    </div>
                    <div
                        class="flex justify-between border-t border-border pt-2 text-base font-semibold text-foreground"
                    >
                        <dt>Total</dt>
                        <dd>{{ formatCurrency(sale.total) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>Pagado</dt>
                        <dd>{{ formatCurrency(sale.amount_paid) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>Método de pago</dt>
                        <dd>{{ sale.payment_method_label || '—' }}</dd>
                    </div>
                    <div
                        v-if="(sale.change ?? 0) > 0"
                        class="flex justify-between text-muted-foreground"
                    >
                        <dt>Vuelto</dt>
                        <dd>{{ formatCurrency(sale.change ?? 0) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <section class="receipt-payment-form print-only">
            <h1>COMPROBANTE DE PAGO</h1>

            <div class="receipt-control-row">
                <table aria-label="Identificación del comprobante">
                    <tbody>
                        <tr>
                            <th>COMPROBANTE NRO:</th>
                            <td>{{ receiptNumber }}</td>
                        </tr>
                        <tr>
                            <th>MES:</th>
                            <td>{{ receiptMonth }}</td>
                        </tr>
                        <tr>
                            <th>AÑO:</th>
                            <td>{{ receiptYear }}</td>
                        </tr>
                    </tbody>
                </table>

                <table aria-label="Fecha y hora de impresión">
                    <tbody>
                        <tr>
                            <th>FECHA DE IMPRESIÓN:</th>
                            <td>{{ printDate }}</td>
                        </tr>
                        <tr>
                            <th>HORA DE IMPRESIÓN:</th>
                            <td>{{ printTime }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <table
                class="receipt-beneficiary-table"
                aria-label="Datos del beneficiario"
            >
                <tbody>
                    <tr>
                        <th>BENEFICIARIO:</th>
                        <td>{{ sale.customer.full_name }}</td>
                    </tr>
                    <tr>
                        <th>FECHA DEL COMPROBANTE:</th>
                        <td>{{ formatDate(sale.invoice_date) }}</td>
                    </tr>
                    <tr class="receipt-concept-row">
                        <th>CONCEPTO:</th>
                        <td>{{ receiptConcept }}</td>
                    </tr>
                    <tr>
                        <th>TRANSACCIÓN:</th>
                        <td>{{ sale.payment_method_label || '—' }}</td>
                    </tr>
                    <tr>
                        <th>FECHA DEL CHEQUE Y/O TRANSFERENCIA:</th>
                        <td>{{ formatDate(sale.payment_date) }}</td>
                    </tr>
                </tbody>
            </table>

            <table
                class="receipt-expense-table"
                aria-label="Detalle del comprobante"
            >
                <colgroup>
                    <col class="receipt-part-column" />
                    <col class="receipt-reference-column" />
                    <col class="receipt-beneficiary-column" />
                    <col class="receipt-amount-column" />
                </colgroup>
                <thead>
                    <tr class="receipt-identification-row">
                        <th>NRO. REC. Y/O FACT.</th>
                        <td>{{ sale.reference_number || receiptNumber }}</td>
                        <th>BENEFICIARIO</th>
                        <td>{{ sale.customer.full_name }}</td>
                    </tr>
                    <tr>
                        <th>PARTIDA</th>
                        <th colspan="2">CONCEPTO DE GASTO</th>
                        <th>MONTO</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="receipt-detail-content-row">
                        <td>
                            <div
                                v-for="item in sale.items"
                                :key="`part-${item.id}`"
                                class="receipt-product-line"
                            >
                                {{ item.product.sku || item.id }}
                            </div>
                            <div
                                v-if="!sale.items?.length"
                                class="receipt-product-line"
                            >
                                —
                            </div>
                        </td>
                        <td colspan="2">
                            <div
                                v-for="item in sale.items"
                                :key="`concept-${item.id}`"
                                class="receipt-product-line"
                            >
                                {{ item.quantity }} × {{ item.product.name }}
                            </div>
                            <div
                                v-if="!sale.items?.length"
                                class="receipt-product-line"
                            >
                                {{ receiptConcept }}
                            </div>
                        </td>
                        <td>
                            <div
                                v-for="item in sale.items"
                                :key="`amount-${item.id}`"
                                class="receipt-product-line"
                            >
                                {{ formatAmount(item.total) }}
                            </div>
                            <div
                                v-if="!sale.items?.length"
                                class="receipt-product-line"
                            >
                                {{ formatAmount(sale.total) }}
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">TOTAL:</th>
                        <td>{{ formatAmount(sale.subtotal) }}</td>
                        <td>{{ formatAmount(sale.total) }}</td>
                    </tr>
                </tfoot>
            </table>

            <table
                class="receipt-approval-table"
                aria-label="Aprobación y sello"
            >
                <colgroup>
                    <col class="receipt-approval-label-column" />
                    <col class="receipt-approval-value-column" />
                    <col class="receipt-seal-column" />
                </colgroup>
                <tbody>
                    <tr>
                        <td></td>
                        <td></td>
                        <th rowspan="3">SELLO DE LA EMPRESA:</th>
                    </tr>
                    <tr>
                        <th>APROBADO POR:</th>
                        <td></td>
                    </tr>
                    <tr>
                        <th>ELABORADO POR:</th>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- Comprobante electrónico -->
        <div
            class="receipt-electronic print-hidden rounded-xl border border-border bg-card p-6"
        >
            <div
                class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
            >
                <div>
                    <h2
                        class="text-sm font-semibold text-muted-foreground uppercase"
                    >
                        Comprobante electrónico
                    </h2>
                    <div
                        v-if="sale.document_label"
                        class="mt-2 flex flex-wrap items-center gap-2"
                    >
                        <span class="text-sm font-medium text-foreground">
                            {{ sale.document_label }}
                        </span>
                        <span
                            v-if="sale.sunat_status_label"
                            :class="[
                                'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                getSunatBadgeClass(sale.sunat_status),
                            ]"
                        >
                            {{ sale.sunat_status_label }}
                        </span>
                    </div>
                    <p v-else class="mt-2 text-sm text-muted-foreground">
                        Esta venta no tiene comprobante electrónico.
                    </p>
                    <p
                        v-if="sale.sunat_description"
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        {{ sale.sunat_description }}
                    </p>
                    <p v-if="sunatHint" class="mt-1 text-xs text-warning">
                        {{ sunatHint }}
                    </p>
                    <p
                        v-if="sale.document_type && !sale.nubefact_configured"
                        class="mt-1 text-xs text-warning"
                    >
                        Nubefact no está configurado, no se puede emitir.
                    </p>
                </div>

                <div class="print-hidden flex flex-wrap items-center gap-2">
                    <a
                        v-if="sale.sunat_pdf_url"
                        :href="sale.sunat_pdf_url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                    >
                        <Printer class="h-4 w-4" /> Imprimir PDF SUNAT
                    </a>
                    <a
                        v-if="sale.sunat_xml_url"
                        :href="sale.sunat_xml_url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                    >
                        <ExternalLink class="h-4 w-4" /> XML
                    </a>
                    <a
                        v-if="sale.sunat_cdr_url"
                        :href="sale.sunat_cdr_url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                    >
                        <ExternalLink class="h-4 w-4" /> CDR
                    </a>
                    <button
                        v-if="sale.can_emit"
                        type="button"
                        :disabled="emitProcessing"
                        @click="emitDocument"
                        class="inline-flex items-center gap-1 rounded-lg bg-primary px-3 py-1.5 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        <Send class="h-4 w-4" />
                        {{
                            emitProcessing
                                ? 'Enviando...'
                                : 'Emitir comprobante'
                        }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div
            class="print-hidden overflow-hidden rounded-xl border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border bg-muted/50">
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Producto
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Cantidad
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Precio
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="item in sale.items"
                            :key="item.id"
                            class="transition-colors hover:bg-muted/50"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <ProductThumb
                                        class="print-hidden"
                                        :src="
                                            item.product.thumbnail_url ||
                                            item.product.image_url
                                        "
                                        :alt="item.product.name"
                                        size="md"
                                    />
                                    <div>
                                        <div
                                            class="text-sm font-medium text-foreground"
                                        >
                                            {{ item.product.name }}
                                        </div>
                                        <div
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.product.sku }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm text-foreground"
                            >
                                {{ item.quantity }}
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm text-foreground"
                            >
                                {{ formatCurrency(item.unit_price) }}
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm font-medium text-foreground"
                            >
                                {{ formatCurrency(item.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Notas -->
        <div
            v-if="sale.notes"
            class="print-hidden rounded-xl border border-border bg-card p-6"
        >
            <h2 class="text-sm font-semibold text-muted-foreground uppercase">
                Notas
            </h2>
            <p class="mt-2 text-sm whitespace-pre-line text-foreground/80">
                {{ sale.notes }}
            </p>
        </div>
    </div>
</template>

<style>
.print-only {
    display: none;
}

.screen-only {
    display: flex;
}

@media print {
    @page {
        size: A4 portrait;
        margin: 0;
    }

    body * {
        visibility: hidden !important;
    }

    #sale-receipt,
    #sale-receipt * {
        visibility: visible !important;
    }

    #sale-receipt {
        position: relative;
        width: 100%;
        max-width: 186mm;
        min-height: 273mm;
        margin: 0 auto;
        padding: 3mm 2mm 8mm;
        overflow: visible;
        color: #17212b;
        background: #fff;
        box-sizing: border-box;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 9.5pt;
        line-height: 1.2;
    }

    #sale-receipt .print-hidden {
        display: none !important;
    }

    #sale-receipt .screen-only {
        display: none !important;
    }

    #sale-receipt .screen-summary {
        display: none !important;
    }

    #sale-receipt .print-only {
        display: flex;
    }

    .receipt-print-summary {
        display: flex;
        flex-direction: column;
        margin-bottom: 4mm;
        border: 1px solid #111;
    }

    .receipt-summary-row {
        display: grid;
        grid-template-columns: 48mm 1fr;
        align-items: baseline;
        min-height: 6mm;
        border-bottom: 1px solid #111;
    }

    .receipt-summary-row:last-child {
        border-bottom: 0;
    }

    .receipt-summary-row span {
        align-self: stretch;
        padding: 1.25mm 2mm;
        color: #111;
        background: #d9d9d9;
        border-right: 1px solid #111;
        font-size: 8pt;
        font-weight: 700;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    .receipt-summary-row strong {
        padding: 1.25mm 2mm;
        color: #111;
        font-size: 9.5pt;
        font-weight: 600;
    }

    .receipt-summary-total {
        border-top: 1px solid #111;
    }

    .receipt-summary-total span,
    .receipt-summary-total strong {
        color: #111;
        font-size: 10.5pt;
        font-weight: 800;
    }

    #sale-receipt .receipt-electronic {
        margin-bottom: 4mm;
        padding: 3mm;
        border: 1px solid #111;
        border-radius: 0;
        background: #fff;
    }

    #sale-receipt .receipt-electronic h2 {
        margin: 0;
        color: #111;
        font-size: 8pt;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    #sale-receipt > .grid {
        grid-template-columns: 1fr 1fr 1fr;
        gap: 8mm;
        align-items: start;
    }

    #sale-receipt > .grid > div,
    #sale-receipt > div.rounded-xl,
    #sale-receipt > div.overflow-hidden {
        border-color: #d8dee5;
        border-radius: 0;
        background: #fff;
        box-shadow: none;
        height: fit-content;
        min-height: 0;
        padding: 5mm;
    }

    #sale-receipt > .receipt-electronic {
        padding: 3mm;
        border-color: #111;
    }

    #sale-receipt > .grid > div h2 {
        margin-bottom: 3mm;
        padding-bottom: 2mm;
        border-bottom: 1px solid #d8dee5;
        color: #596575;
        font-size: 8pt;
        letter-spacing: 0.08em;
    }

    #sale-receipt > .grid > div dl {
        display: grid;
        gap: 1.5mm 5mm;
        grid-template-columns: minmax(max-content, 1fr) max-content;
        margin-top: 0;
    }

    #sale-receipt > .grid > div dl > div {
        display: contents;
    }

    #sale-receipt > .grid > div dl dt,
    #sale-receipt > .grid > div dl dd {
        margin: 0;
    }

    #sale-receipt > .grid > div dl dd {
        text-align: right;
    }

    #sale-receipt > .grid > div:first-child p {
        margin: 0 0 1.5mm;
    }

    #sale-receipt > .grid > div:first-child p:first-of-type {
        margin-bottom: 2mm;
        color: #17212b;
        font-size: 12pt;
        font-weight: 700;
    }

    #sale-receipt > .grid > div:last-child dl > div:nth-last-child(4) {
        margin-top: 1mm;
        padding-top: 2mm;
        border-top: 1px solid #d8dee5;
        font-weight: 700;
    }

    #sale-receipt table {
        border-collapse: collapse;
        border: 1px solid #111;
    }

    #sale-receipt th,
    #sale-receipt td {
        border: 1px solid #111;
    }

    #sale-receipt th {
        color: #111;
        background: #d9d9d9;
        font-size: 8pt;
        font-weight: 800;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    #sale-receipt td {
        color: #111;
        background: #fff;
    }

    .receipt-print-header {
        display: grid !important;
        grid-template-columns: 1fr 2fr 1fr;
        align-items: center;
        gap: 8mm;
        margin-bottom: 4mm;
        padding-bottom: 3mm;
        border-bottom: 2px solid #17212b;
        text-align: center;
    }

    .receipt-brand-mark {
        display: flex;
        width: 22mm;
        height: 22mm;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        margin: 0 auto;
        border: 1px solid #d8dee5;
        border-radius: 3mm;
        color: #17212b;
        font-size: 18pt;
        font-weight: 800;
    }

    .receipt-brand-mark img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 2mm;
    }

    .receipt-store-details {
        color: #596575;
        font-size: 8.5pt;
        line-height: 1.5;
    }

    .receipt-store-name,
    .receipt-document-type {
        color: #17212b;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .receipt-store-name {
        margin-bottom: 1mm;
        font-size: 13pt;
    }

    .receipt-document-details {
        min-width: 48mm;
        color: #596575;
        font-size: 8.5pt;
        line-height: 1.5;
        text-align: center;
    }

    .receipt-document-type {
        margin-bottom: 1mm;
        font-size: 10pt;
    }

    #sale-receipt .receipt-print-header,
    #sale-receipt .receipt-print-summary,
    #sale-receipt > .rounded-xl,
    #sale-receipt > .overflow-hidden {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    #sale-receipt > .overflow-hidden {
        break-inside: auto;
        page-break-inside: auto;
    }

    #sale-receipt table {
        width: 100%;
        page-break-inside: auto;
    }

    #sale-receipt thead {
        display: table-header-group;
    }

    #sale-receipt tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    #sale-receipt th,
    #sale-receipt td {
        padding: 1.25mm 2mm;
        line-height: 1.15;
    }

    #sale-receipt .receipt-payment-form {
        display: flex;
        width: 100%;
        flex-direction: column;
        color: #111;
    }

    #sale-receipt .receipt-payment-form h1 {
        margin: 1mm 0 5mm;
        color: #050505;
        font-size: 17pt;
        font-weight: 800;
        letter-spacing: 0.025em;
        line-height: 1;
        text-align: center;
    }

    #sale-receipt .receipt-control-row {
        display: grid;
        grid-template-columns: 46% 37%;
        align-items: start;
        justify-content: space-between;
        margin-bottom: 4mm;
    }

    #sale-receipt .receipt-payment-form table {
        width: 100%;
        table-layout: fixed;
        border: 0.35mm solid #111;
        border-collapse: collapse;
    }

    #sale-receipt .receipt-payment-form th,
    #sale-receipt .receipt-payment-form td {
        height: 4.2mm;
        padding: 0.45mm 0.8mm;
        border: 0.25mm solid #111;
        color: #111;
        font-size: 7.4pt;
        line-height: 1.05;
    }

    #sale-receipt .receipt-payment-form th {
        background: #d0d0d0;
        font-weight: 800;
    }

    #sale-receipt .receipt-control-row th {
        width: 45%;
        background: #fff;
        text-align: right;
    }

    #sale-receipt .receipt-control-row td {
        text-align: left;
    }

    #sale-receipt .receipt-control-row table:last-child th {
        width: 62%;
        background: #d0d0d0;
        text-align: left;
    }

    #sale-receipt .receipt-beneficiary-table th {
        width: 45%;
        text-align: left;
    }

    #sale-receipt .receipt-beneficiary-table td {
        text-align: left;
    }

    #sale-receipt .receipt-beneficiary-table .receipt-concept-row th,
    #sale-receipt .receipt-beneficiary-table .receipt-concept-row td {
        height: 24mm;
        vertical-align: top;
    }

    #sale-receipt .receipt-expense-table {
        margin-top: 7mm;
    }

    #sale-receipt .receipt-part-column {
        width: 20%;
    }

    #sale-receipt .receipt-reference-column {
        width: 25%;
    }

    #sale-receipt .receipt-beneficiary-column {
        width: 18%;
    }

    #sale-receipt .receipt-amount-column {
        width: 37%;
    }

    #sale-receipt .receipt-expense-table thead th,
    #sale-receipt .receipt-expense-table tfoot th {
        text-align: center;
    }

    #sale-receipt .receipt-expense-table .receipt-identification-row th {
        background: #c7c7c7;
    }

    #sale-receipt .receipt-expense-table .receipt-identification-row td {
        font-weight: 600;
        text-align: left;
    }

    #sale-receipt .receipt-expense-table .receipt-detail-content-row td {
        height: auto;
        padding-top: 1mm;
        padding-bottom: 1mm;
        vertical-align: top;
    }

    #sale-receipt .receipt-expense-table .receipt-product-line {
        display: flex;
        min-height: 4mm;
        align-items: flex-start;
        line-height: 1.15;
    }

    #sale-receipt
        .receipt-expense-table
        .receipt-detail-content-row
        td:first-child
        .receipt-product-line {
        justify-content: center;
        text-align: center;
    }

    #sale-receipt
        .receipt-expense-table
        .receipt-detail-content-row
        td:last-child
        .receipt-product-line {
        justify-content: flex-end;
        text-align: right;
    }

    #sale-receipt .receipt-expense-table tfoot td {
        text-align: right;
    }

    #sale-receipt .receipt-expense-table tfoot th,
    #sale-receipt .receipt-expense-table tfoot td {
        height: 4.5mm;
        font-weight: 800;
    }

    #sale-receipt .receipt-approval-table {
        margin-top: 8mm;
    }

    #sale-receipt .receipt-approval-label-column {
        width: 45%;
    }

    #sale-receipt .receipt-approval-value-column {
        width: 18%;
    }

    #sale-receipt .receipt-seal-column {
        width: 37%;
    }

    #sale-receipt .receipt-approval-table th,
    #sale-receipt .receipt-approval-table td {
        height: 5.5mm;
    }

    #sale-receipt .receipt-approval-table th {
        background: #fff;
        text-align: left;
    }

    #sale-receipt .receipt-approval-table th[rowspan] {
        padding-top: 1.4mm;
        text-align: center;
        vertical-align: top;
    }

    #sale-receipt .receipt-payment-form,
    #sale-receipt .receipt-control-row,
    #sale-receipt .receipt-beneficiary-table,
    #sale-receipt .receipt-approval-table {
        break-inside: avoid;
        page-break-inside: avoid;
    }
}
</style>
