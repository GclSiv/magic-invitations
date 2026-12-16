<script setup lang="ts">
import { CircleAlert } from '@lucide/vue';

/**
 * Mensaje de error asociado a un campo mediante aria-describedby.
 */
defineProps<{
    id: string;
    message?: string;
}>();
</script>

<template>
    <p v-if="message" :id="id" class="flex items-start gap-1.5 text-sm font-medium text-red-800">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <span>{{ message }}</span>
    </p>
</template>
