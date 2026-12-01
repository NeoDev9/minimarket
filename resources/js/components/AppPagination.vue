<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import type { PaginatedResponse } from '@/types';

type PaginationData = Pick<
    PaginatedResponse<unknown>,
    | 'current_page'
    | 'from'
    | 'last_page'
    | 'links'
    | 'next_page_url'
    | 'prev_page_url'
    | 'to'
    | 'total'
>;

const props = withDefaults(
    defineProps<{
        pagination: PaginationData;
        preserveState?: boolean;
    }>(),
    {
        preserveState: false,
    },
);

const pageLinks = computed(() => props.pagination.links.slice(1, -1));
</script>

<template>
    <nav
        v-if="pagination.last_page > 1"
        class="flex flex-col gap-3 rounded-xl border border-border bg-card px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between"
        aria-label="Paginación"
    >
        <p class="text-center text-muted-foreground sm:text-left">
            Mostrando
            <span class="font-medium text-foreground">
                {{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }}
            </span>
            de
            <span class="font-medium text-foreground">
                {{ pagination.total }}
            </span>
            registros
        </p>

        <div class="flex items-center justify-center gap-1">
            <Link
                v-if="pagination.prev_page_url"
                :href="pagination.prev_page_url"
                preserve-scroll
                :preserve-state="preserveState"
                prefetch
                class="rounded-lg border border-input px-3 py-2 font-medium text-foreground transition-colors hover:bg-muted"
            >
                Anterior
            </Link>
            <span
                v-else
                class="cursor-not-allowed rounded-lg border border-input px-3 py-2 text-muted-foreground opacity-50"
                aria-disabled="true"
            >
                Anterior
            </span>

            <div class="hidden items-center gap-1 sm:flex">
                <template
                    v-for="(link, index) in pageLinks"
                    :key="`${link.label}-${index}`"
                >
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        :preserve-state="preserveState"
                        prefetch
                        :aria-current="link.active ? 'page' : undefined"
                        :class="[
                            'min-w-10 rounded-lg border px-3 py-2 text-center font-medium transition-colors',
                            link.active
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-input text-foreground hover:bg-muted',
                        ]"
                    >
                        {{ link.label }}
                    </Link>
                    <span
                        v-else
                        class="min-w-10 px-2 py-2 text-center text-muted-foreground"
                    >
                        …
                    </span>
                </template>
            </div>

            <span class="px-2 text-muted-foreground sm:hidden">
                {{ pagination.current_page }} / {{ pagination.last_page }}
            </span>

            <Link
                v-if="pagination.next_page_url"
                :href="pagination.next_page_url"
                preserve-scroll
                :preserve-state="preserveState"
                prefetch
                class="rounded-lg border border-input px-3 py-2 font-medium text-foreground transition-colors hover:bg-muted"
            >
                Siguiente
            </Link>
            <span
                v-else
                class="cursor-not-allowed rounded-lg border border-input px-3 py-2 text-muted-foreground opacity-50"
                aria-disabled="true"
            >
                Siguiente
            </span>
        </div>
    </nav>
</template>
