<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, Edit2, ImageOff, Trash2, XCircle } from '@lucide/vue';
import type { Product } from '@/types';

interface Props {
    product: Product;
}

defineProps<Props>();

defineEmits<{
    delete: [id: number];
}>();

function formatPrice(price: number): string {
    return new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(price);
}
</script>

<template>
    <article
        class="group relative flex h-full min-w-0 flex-col overflow-hidden rounded-lg border border-border bg-card text-center transition-shadow hover:shadow-sm"
    >
        <!-- La imagen conserva su proporción mientras la tarjeta cambia de columna. -->
        <div class="relative aspect-square w-full overflow-hidden bg-card">
            <img
                v-if="product.thumbnail_url || product.image_url"
                :src="product.thumbnail_url || product.image_url"
                :alt="product.name"
                loading="lazy"
                class="h-full w-full object-contain p-2 transition-transform duration-300 group-hover:scale-[1.03]"
            />
            <div
                v-else
                class="flex h-full w-full flex-col items-center justify-center gap-2 text-muted-foreground"
            >
                <ImageOff class="h-8 w-8" />
                <span class="text-xs">Sin imagen</span>
            </div>

            <!-- Agotado / stock bajo -->
            <span
                v-if="product.stock <= 0"
                class="absolute top-0 right-0 flex items-center gap-1 bg-danger px-2 py-1 text-xs text-danger-foreground"
            >
                <XCircle class="h-4 w-4" />
                Agotado
            </span>
            <span
                v-else-if="
                    product.min_stock && product.stock <= product.min_stock
                "
                class="absolute top-0 right-0 flex items-center gap-1 bg-warning px-2 py-1 text-xs text-warning-foreground"
            >
                <AlertTriangle class="h-4 w-4" />
                Stock bajo
            </span>

            <!-- Acciones de administración (solo al pasar el mouse) -->
            <div
                class="absolute top-1 left-1 flex gap-1 opacity-100 transition-opacity duration-200 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-within:opacity-100"
            >
                <Link
                    :href="`/productos/${product.id}/edit`"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-card/95 text-foreground shadow-sm transition-colors hover:bg-accent"
                    :aria-label="`Editar ${product.name}`"
                >
                    <Edit2 class="h-4 w-4" />
                </Link>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-card/95 text-muted-foreground shadow-sm transition-colors hover:bg-destructive hover:text-destructive-foreground"
                    :aria-label="`Eliminar ${product.name}`"
                    @click="$emit('delete', product.id)"
                >
                    <Trash2 class="h-4 w-4" />
                </button>
            </div>
        </div>

        <!-- Contenido compacto para mantener más productos visibles. -->
        <div class="flex min-w-0 flex-1 flex-col gap-1 p-2">
            <p class="truncate text-xs text-muted-foreground">
                {{ product.category?.name || 'Sin categoría' }}
            </p>

            <h3
                class="line-clamp-2 min-h-10 text-sm leading-5 font-medium text-foreground"
            >
                <Link
                    :href="`/productos/${product.id}`"
                    class="hover:underline"
                >
                    {{ product.name }}
                </Link>
            </h3>

            <p
                class="mt-auto pt-1 font-mono text-base font-semibold text-foreground"
            >
                {{ formatPrice(product.price) }}
            </p>
        </div>
    </article>
</template>
