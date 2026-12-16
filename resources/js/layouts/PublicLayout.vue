<script setup lang="ts">
import BrandFooter from '@/components/shared/BrandFooter.vue';
</script>

<template>
    <div class="relative isolate flex min-h-dvh flex-col overflow-x-hidden">
        <a
            href="#contenido"
            class="absolute top-4 left-4 z-50 -translate-y-[200%] rounded-full bg-ivory-100 px-4 py-2 text-sm font-medium text-forest-900 transition-transform focus:translate-y-0"
        >
            Saltar al contenido
        </a>

        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <div
                class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,var(--color-forest-800)_0%,var(--color-forest-900)_45%,var(--color-forest-950)_100%)]"
            />
            <div
                class="absolute top-1/3 left-1/2 size-[36rem] max-w-[120vw] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gold-500/10 blur-3xl animate-shimmer"
            />
        </div>

        <header v-if="$slots.header" class="flex justify-end px-4 pt-4 sm:px-6 sm:pt-6">
            <slot name="header" />
        </header>

        <main id="contenido" tabindex="-1" class="flex flex-1 flex-col focus:outline-none">
            <slot />
        </main>

        <BrandFooter variant="dark" />
    </div>
</template>
