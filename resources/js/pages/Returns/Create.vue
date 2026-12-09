<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Search } from '@lucide/vue';

interface ReturnableItem {
    sale_item_id: number;
    product_id: number;
    product_name: string;
    quantity: number;
    returned_quantity: number;
    available_quantity: number;
    unit_price: number;
    tax_affectation_type: string;
}

interface ReturnableSale {
    id: number;
    document_type: 'factura' | 'boleta';
    invoice_number: string;
    invoice_date: string;
    customer: string;
    payment_method: string;
    currency: string;
    total: number;
    items: ReturnableItem[];
}

const today = new Intl.DateTimeFormat('en-CA').format(new Date());
const documentType = ref<'factura' | 'boleta'>('boleta');
const comprobante = ref('');
const sale = ref<ReturnableSale | null>(null);
const searchError = ref('');
const searching = ref(false);
const quantities = ref<Record<number, number>>({});
const destinations = ref<Record<number, 'stock' | 'merma'>>({});

const form = useForm({
    sale_id: 0,
    return_date: today,
    reason: '',
    metodo_reembolso: 'efectivo',
    notes: '',
    items: [] as Array<{
        sale_item_id: number;
        quantity: number;
        inventory_destination: 'stock' | 'merma';
    }>,
});

const formatCurrency = (value: number, currency = 'PEN') =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency,
    }).format(value);

const total = computed(
    () =>
        sale.value?.items.reduce(
            (sum, item) =>
                sum +
                (quantities.value[item.sale_item_id] ?? 0) * item.unit_price,
            0,
        ) ?? 0,
);

const searchSale = async () => {
    searchError.value = '';
    sale.value = null;
    searching.value = true;

    try {
        const params = new URLSearchParams({
            document_type: documentType.value,
            comprobante: comprobante.value,
        });
        const response = await fetch(
            `/devoluciones/buscar?${params.toString()}`,
            {
                headers: { Accept: 'application/json' },
            },
        );
        const body = await response.json();

        if (!response.ok) {
            searchError.value =
                body.errors?.comprobante?.[0] ??
                body.message ??
                'No se pudo buscar el comprobante.';
            return;
        }

        sale.value = body.sale as ReturnableSale;
        form.sale_id = sale.value.id;
        form.metodo_reembolso = sale.value.payment_method;
        quantities.value = Object.fromEntries(
            sale.value.items.map((item) => [item.sale_item_id, 0]),
        );
        destinations.value = Object.fromEntries(
            sale.value.items.map((item) => [item.sale_item_id, 'stock']),
        );
        form.clearErrors();
    } catch {
        searchError.value = 'No se pudo conectar con el servidor.';
    } finally {
        searching.value = false;
    }
};

const returnAll = () => {
    sale.value?.items.forEach((item) => {
        quantities.value[item.sale_item_id] = item.available_quantity;
    });
};

const clearItems = () => {
    sale.value?.items.forEach((item) => {
        quantities.value[item.sale_item_id] = 0;
    });
};

const submit = () => {
    if (!sale.value) {
        searchError.value = 'Busca primero una boleta o factura.';
        return;
    }

    form.items = sale.value.items
        .filter((item) => (quantities.value[item.sale_item_id] ?? 0) > 0)
        .map((item) => ({
            sale_item_id: item.sale_item_id,
            quantity: quantities.value[item.sale_item_id],
            inventory_destination:
                destinations.value[item.sale_item_id] ?? 'stock',
        }));

    form.post('/devoluciones');
};
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-foreground">
                Nueva devolución
            </h1>
            <p class="mt-1 text-muted-foreground">
                Busca un comprobante aceptado por SUNAT para emitir su nota de
                crédito.
            </p>
        </div>

        <section class="rounded-xl border border-border bg-card p-6">
            <h2 class="font-medium text-foreground">Buscar venta</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-[180px_1fr_auto]">
                <select
                    v-model="documentType"
                    class="rounded-lg border border-input px-4 py-2 text-foreground"
                >
                    <option value="boleta">Boleta</option>
                    <option value="factura">Factura</option>
                </select>
                <input
                    v-model="comprobante"
                    type="text"
                    placeholder="B001-25"
                    class="rounded-lg border border-input px-4 py-2 text-foreground uppercase"
                    @keyup.enter="searchSale"
                />
                <button
                    type="button"
                    :disabled="searching"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50"
                    @click="searchSale"
                >
                    <Search class="h-4 w-4" />
                    {{ searching ? 'Buscando...' : 'Buscar' }}
                </button>
            </div>
            <p v-if="searchError" class="mt-2 text-sm text-danger">
                {{ searchError }}
            </p>
        </section>

        <form
            v-if="sale"
            class="space-y-6 rounded-xl border border-border bg-card p-6"
            @submit.prevent="submit"
        >
            <div class="grid gap-3 rounded-lg bg-muted/50 p-4 md:grid-cols-4">
                <div>
                    <div class="text-xs text-muted-foreground">Comprobante</div>
                    <div class="font-medium">{{ sale.invoice_number }}</div>
                </div>
                <div>
                    <div class="text-xs text-muted-foreground">Cliente</div>
                    <div class="font-medium">{{ sale.customer }}</div>
                </div>
                <div>
                    <div class="text-xs text-muted-foreground">Fecha</div>
                    <div class="font-medium">{{ sale.invoice_date }}</div>
                </div>
                <div>
                    <div class="text-xs text-muted-foreground">
                        Total original
                    </div>
                    <div class="font-medium">
                        {{ formatCurrency(sale.total, sale.currency) }}
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="text-sm font-medium"
                        >Fecha de devolución</label
                    >
                    <input
                        v-model="form.return_date"
                        type="date"
                        :max="today"
                        class="mt-1 block w-full rounded-lg border border-input px-4 py-2"
                    />
                    <p
                        v-if="form.errors.return_date"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ form.errors.return_date }}
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium">Motivo</label>
                    <select
                        v-model="form.reason"
                        class="mt-1 block w-full rounded-lg border border-input px-4 py-2"
                    >
                        <option value="">Selecciona un motivo</option>
                        <option value="Producto defectuoso">
                            Producto defectuoso
                        </option>
                        <option value="Producto equivocado">
                            Producto equivocado
                        </option>
                        <option value="Cliente insatisfecho">
                            Cliente insatisfecho
                        </option>
                        <option value="Otro">Otro</option>
                    </select>
                    <p
                        v-if="form.errors.reason"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ form.errors.reason }}
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium"
                        >Método de reembolso</label
                    >
                    <select
                        v-model="form.metodo_reembolso"
                        class="mt-1 block w-full rounded-lg border border-input px-4 py-2"
                    >
                        <option value="efectivo">Efectivo</option>
                        <option value="yape">Yape</option>
                        <option value="plin">Plin</option>
                        <option value="tarjeta">Tarjeta</option>
                    </select>
                    <p
                        v-if="form.errors.metodo_reembolso"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ form.errors.metodo_reembolso }}
                    </p>
                </div>
            </div>

            <div>
                <div
                    class="mb-3 flex flex-wrap items-center justify-between gap-2"
                >
                    <h2 class="font-medium">Productos disponibles</h2>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="rounded-lg border border-input px-3 py-1.5 text-sm"
                            @click="returnAll"
                        >
                            Devolver todo
                        </button>
                        <button
                            type="button"
                            class="rounded-lg border border-input px-3 py-1.5 text-sm"
                            @click="clearItems"
                        >
                            Limpiar
                        </button>
                    </div>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="item in sale.items"
                        :key="item.sale_item_id"
                        class="grid gap-3 rounded-xl border border-border p-3 md:grid-cols-[1fr_110px_150px_120px] md:items-center"
                    >
                        <div>
                            <div class="font-medium">
                                {{ item.product_name }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                Vendidos: {{ item.quantity }} · Devueltos:
                                {{ item.returned_quantity }} · Disponibles:
                                {{ item.available_quantity }}
                            </div>
                        </div>
                        <input
                            v-model.number="quantities[item.sale_item_id]"
                            type="number"
                            min="0"
                            :max="item.available_quantity"
                            class="rounded-lg border border-input px-3 py-2"
                        />
                        <select
                            v-model="destinations[item.sale_item_id]"
                            class="rounded-lg border border-input px-3 py-2 text-sm"
                        >
                            <option value="stock">Reingresa a stock</option>
                            <option value="merma">Registrar como merma</option>
                        </select>
                        <div class="text-right font-medium">
                            {{
                                formatCurrency(
                                    (quantities[item.sale_item_id] ?? 0) *
                                        item.unit_price,
                                    sale.currency,
                                )
                            }}
                        </div>
                    </div>
                </div>
                <p v-if="form.errors.items" class="mt-2 text-sm text-danger">
                    {{ form.errors.items }}
                </p>
                <p
                    v-for="(message, key) in form.errors"
                    v-show="key.startsWith('items.')"
                    :key="key"
                    class="mt-1 text-sm text-danger"
                >
                    {{ message }}
                </p>
            </div>

            <div>
                <label class="text-sm font-medium">Notas</label>
                <textarea
                    v-model="form.notes"
                    rows="3"
                    class="mt-1 block w-full rounded-lg border border-input px-4 py-2"
                    placeholder="Detalles adicionales..."
                />
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-4 border-t pt-4"
            >
                <div>
                    <div class="text-sm text-muted-foreground">
                        Total estimado
                    </div>
                    <div class="text-xl font-semibold">
                        {{ formatCurrency(total, sale.currency) }}
                    </div>
                </div>
                <div class="flex gap-3">
                    <Link
                        href="/devoluciones"
                        class="rounded-lg border border-input px-4 py-2"
                    >
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground disabled:opacity-50"
                    >
                        {{
                            form.processing
                                ? 'Registrando...'
                                : 'Registrar devolución'
                        }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>
