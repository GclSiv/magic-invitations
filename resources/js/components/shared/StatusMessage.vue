<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';

/**
 * Aviso informativo anunciado por lectores de pantalla.
 */
defineProps<{
    message?: string;
}>();
</script>

<template>
    <div role="status" aria-live="polite">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="-translate-y-1 opacity-0"
            leave-active-class="transition duration-200 ease-in"
            leave-to-class="opacity-0"
        >
            <p
                v-if="message"
                class="flex items-start gap-2 rounded-xl border border-forest-700/25 bg-forest-700/8 px-4 py-3 text-sm font-medium text-forest-900"
            >
                <CircleCheck class="mt-0.5 size-4 shrink-0 text-forest-700" aria-hidden="true" />
                <span>{{ message }}</span>
            </p>
        </Transition>
    </div>
</template>
