<script setup lang="ts">
/**
 * Emblema y nombre de la plataforma en el área administrativa (D01).
 * `compact` muestra solo el emblema (riel contraído).
 */
withDefaults(
    defineProps<{
        compact?: boolean;
        subtitle?: boolean;
    }>(),
    {
        compact: false,
        subtitle: true,
    },
);
</script>

<template>
    <div class="flex min-w-0 items-center gap-3">
        <span
            aria-hidden="true"
            class="flex size-10 shrink-0 items-center justify-center rounded-full border border-admin-gold font-display text-[19px] font-semibold text-admin-gold"
        >
            M
        </span>
        <span :class="compact ? 'sr-only' : 'flex min-w-0 flex-col'">
            <span class="truncate font-display text-xl leading-none font-semibold text-ivory-50">Magic Invitations</span>
            <span v-if="subtitle" class="mt-1 truncate text-[11px] tracking-[0.04em] text-admin-sidebar-muted">
                Identidad administrativa
            </span>
        </span>
    </div>
</template>
