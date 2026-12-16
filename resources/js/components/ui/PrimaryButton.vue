<script setup lang="ts">
import { LoaderCircle } from '@lucide/vue';

/**
 * Botón principal con estado de procesamiento accesible.
 *
 * Mientras procesa queda deshabilitado para impedir envíos dobles.
 */
withDefaults(
    defineProps<{
        type?: 'button' | 'submit';
        processing?: boolean;
        processingLabel?: string;
    }>(),
    {
        type: 'button',
        processing: false,
        processingLabel: 'Procesando…',
    },
);
</script>

<template>
    <button
        :type="type"
        :disabled="processing"
        :aria-busy="processing"
        class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-forest-900 px-6 py-3 text-base font-semibold text-ivory-50 shadow-lg shadow-forest-950/20 transition duration-200 hover:bg-forest-800 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-forest-700 active:translate-y-px disabled:cursor-wait disabled:opacity-80"
    >
        <LoaderCircle v-if="processing" class="size-5 animate-spin" aria-hidden="true" />
        <span>
            <template v-if="processing">{{ processingLabel }}</template>
            <slot v-else />
        </span>
    </button>
</template>
