<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Plus, RotateCcw } from '@lucide/vue';
import AppPagination from '@/components/AppPagination.vue';
import type { PaginatedResponse } from '@/types';

interface ReturnRow {
    id: number;
    sale_id: number;
    return_number: string;
    credit_note_number: string;
    invoice_number: string;
    return_date: string;
    items_count: number;
    total: number;
    reason: string;
    refund_method: string;
    refund_status: 'pending' | 'completed' | 'cancelled';
    status: 'confirmed' | 'cancelled';
    sunat_status: 'pending' | 'accepted' | 'rejected' | 'error';
    sunat_description?: string | null;
}

defineProps<{
    returns: PaginatedResponse<ReturnRow>;
}>();

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDate = (date: string) =>
    new Date(`${date}T00:00:00`).toLocaleDateString('es-PE');

const labels: Record<string, string> = {
    efectivo: 'Efectivo',
    yape: 'Yape',
    plin: 'Plin',
    tarjeta: 'Tarjeta',
    pending: 'Pendiente',
    completed: 'Completado',
    accepted: 'Aceptada',
    rejected: 'Rechazada',
    error: 'Error',
    cancelled: 'Anulada',
    confirmed: 'Confirmada',
};

const confirmRefund = (ret: ReturnRow) => {
    const reference = window.prompt(
        'Ingresa la referencia o constancia del reembolso:',
    );

    if (reference?.trim()) {
        router.patch(
            `/devoluciones/${ret.id}/confirmar-reembolso`,
            { reference: reference.trim() },
            { preserveScroll: true },
        );
    }
};

const retry = (ret: ReturnRow) => {
    router.post(
        `/devoluciones/${ret.id}/reenviar-nota`,
        {},
        { preserveScroll: true },
    );
};

const cancelReturn = (ret: ReturnRow) => {
    const reason = window.prompt('Motivo de la anulación:');

    if (!reason?.trim()) {
        return;
    }

    const refundReversed =
        ret.refund_status !== 'completed' ||
        window.confirm(
            '¿Confirmas que el dinero reembolsado ya fue recuperado o revertido?',
        );

    if (!refundReversed) {
        return;
    }

    router.patch(
        `/devoluciones/${ret.id}/anular`,
        { reason: reason.trim(), refund_reversed: true },
        { preserveScroll: true },
    );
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
                <h1 class="text-2xl font-semibold tracking-tight">
                    Devoluciones
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Devoluciones, reembolsos y notas de crédito
                </p>
            </div>
            <Link
                href="/devoluciones/create"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground"
            >
                <Plus class="h-5 w-5" />
                Nueva devolución
            </Link>
        </div>

        <div
            v-if="returns.data.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <RotateCcw class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium">No hay devoluciones</h3>
            <p class="mt-1 text-muted-foreground">
                Busca una boleta o factura para registrar la primera.
            </p>
        </div>

        <div
            v-else
            class="overflow-hidden rounded-xl border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left text-sm">
                            <th class="px-4 py-3">Devolución / nota</th>
                            <th class="px-4 py-3">Venta</th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Reembolso</th>
                            <th class="px-4 py-3">SUNAT</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="ret in returns.data"
                            :key="ret.id"
                            class="text-sm"
                        >
                            <td class="px-4 py-4">
                                <div class="font-medium">
                                    {{ ret.return_number }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ ret.credit_note_number }}
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <Link
                                    :href="`/ventas/${ret.sale_id}`"
                                    class="text-primary hover:underline"
                                >
                                    {{ ret.invoice_number }}
                                </Link>
                            </td>
                            <td class="px-4 py-4">
                                {{ formatDate(ret.return_date) }}
                            </td>
                            <td class="px-4 py-4 font-medium">
                                {{ formatCurrency(ret.total) }}
                            </td>
                            <td class="px-4 py-4">
                                <div>{{ labels[ret.refund_method] }}</div>
                                <span class="text-xs text-muted-foreground">
                                    {{ labels[ret.refund_status] }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        ret.sunat_status === 'accepted'
                                            ? 'bg-success/10 text-success'
                                            : ret.sunat_status === 'rejected' ||
                                                ret.sunat_status === 'error'
                                              ? 'bg-danger/10 text-danger'
                                              : 'bg-warning/10 text-warning',
                                    ]"
                                    :title="ret.sunat_description ?? undefined"
                                >
                                    {{ labels[ret.sunat_status] }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <div
                                    v-if="ret.status !== 'cancelled'"
                                    class="flex justify-end gap-2"
                                >
                                    <button
                                        v-if="ret.refund_status === 'pending'"
                                        type="button"
                                        class="rounded border px-2 py-1 text-xs"
                                        @click="confirmRefund(ret)"
                                    >
                                        Confirmar reembolso
                                    </button>
                                    <button
                                        v-if="
                                            ret.sunat_status === 'rejected' ||
                                            ret.sunat_status === 'error'
                                        "
                                        type="button"
                                        class="rounded border px-2 py-1 text-xs"
                                        @click="retry(ret)"
                                    >
                                        Reenviar
                                    </button>
                                    <button
                                        v-if="ret.sunat_status !== 'accepted'"
                                        type="button"
                                        class="rounded border border-danger/30 px-2 py-1 text-xs text-danger"
                                        @click="cancelReturn(ret)"
                                    >
                                        Anular
                                    </button>
                                </div>
                                <span
                                    v-else
                                    class="block text-right text-xs text-muted-foreground"
                                >
                                    Anulada
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <AppPagination :pagination="returns" />
    </div>
</template>
