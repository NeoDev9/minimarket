<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="flex h-12 min-w-12 shrink-0 items-center justify-center group-data-[collapsible=icon]:h-10 group-data-[collapsible=icon]:min-w-10"
    >
        <AppLogoIcon
            class="hidden size-8 object-contain group-data-[collapsible=icon]:block"
        />
        <img
            src="/img/logo.png"
            alt="Minimarket"
            class="max-h-11 max-w-48 object-contain group-data-[collapsible=icon]:hidden"
        />
    </div>
</template>
