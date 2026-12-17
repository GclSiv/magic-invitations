<script setup lang="ts">
/**
 * Encabezado de página del área administrativa (título editorial en
 * Cormorant Garamond y descripción). La tipografía escala de 34 px en
 * móvil a 42 px en escritorio.
 */
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1
                class="font-display text-[34px] leading-[1.05] font-semibold text-balance break-words text-admin-ink md:text-[40px] lg:text-[42px]"
            >
                {{ title }}
            </h1>
            <p v-if="description" class="mt-1.5 text-sm text-admin-ink-muted md:text-[15px]">{{ description }}</p>
        </div>
        <div v-if="$slots.default" class="flex shrink-0 flex-wrap items-center gap-2">
            <slot />
        </div>
    </header>
</template>
