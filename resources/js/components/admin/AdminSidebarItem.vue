<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { computed, onBeforeUnmount, ref } from 'vue';
import type { AdminSidebarMode, ResolvedAdminNavigationItem } from '@/types/admin';

/**
 * Entrada de la navegación lateral.
 *
 * Los módulos disponibles son enlaces Inertia reales. Los pendientes son
 * botones con `aria-disabled` que no navegan y muestran «Próximamente».
 * En el riel contraído la etiqueta queda para lectores de pantalla y se
 * muestra un tooltip con posición fija (no lo recorta el scroll del menú).
 */
const props = defineProps<{
    item: ResolvedAdminNavigationItem;
    mode: AdminSidebarMode;
}>();

const isAvailable = computed(() => props.item.availability === 'available' && Boolean(props.item.href));
const isCollapsed = computed(() => props.mode === 'collapsed');

const tooltipPosition = ref<{ top: number; left: number } | null>(null);

/** Listeners activos solo mientras el tooltip está visible. */
let stopTooltipListeners: Array<() => void> = [];

function showTooltip(event: Event): void {
    if (!isCollapsed.value) {
        return;
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    tooltipPosition.value = { top: rect.top + rect.height / 2, left: rect.right + 10 };

    if (stopTooltipListeners.length === 0) {
        stopTooltipListeners = [
            useEventListener(document, 'keydown', (keyboardEvent: KeyboardEvent) => {
                if (keyboardEvent.key === 'Escape') {
                    hideTooltip();
                }
            }),
            useEventListener(window, 'scroll', hideTooltip, { capture: true, passive: true }),
        ];
    }
}

function hideTooltip(): void {
    tooltipPosition.value = null;
    stopTooltipListeners.forEach((stop) => stop());
    stopTooltipListeners = [];
}

onBeforeUnmount(hideTooltip);

const itemClasses = computed(() => [
    'group/item relative flex items-center rounded-admin-item text-sm transition-colors duration-200 focus-visible:outline-2',
    isCollapsed.value ? 'mx-auto h-11 w-14 justify-center rounded-[10px]' : 'w-full gap-3 px-3 text-left',
    props.mode === 'drawer' ? 'min-h-11 py-1' : !isCollapsed.value ? (isAvailable.value ? 'h-[38px]' : 'min-h-[38px] py-1.5') : '',
    props.item.isActive
        ? 'bg-[rgb(201_162_74/0.16)] text-admin-sidebar-active shadow-[inset_2px_0_0_var(--color-admin-gold)]'
        : isAvailable.value
          ? 'text-admin-sidebar-ink hover:bg-white/6 hover:text-ivory-50'
          : 'cursor-not-allowed text-admin-sidebar-ink/75',
]);
</script>

<template>
    <li>
        <Link
            v-if="isAvailable && item.href"
            :href="item.href"
            :class="itemClasses"
            :aria-current="item.isActive ? 'page' : undefined"
            @mouseenter="showTooltip"
            @mouseleave="hideTooltip"
            @focus="showTooltip"
            @blur="hideTooltip"
        >
            <component :is="item.icon" class="size-4.5 shrink-0" aria-hidden="true" />
            <span :class="isCollapsed ? 'sr-only' : 'min-w-0 flex-1 truncate'">{{ item.label }}</span>
        </Link>

        <button
            v-else
            type="button"
            aria-disabled="true"
            :class="itemClasses"
            @click.prevent
            @mouseenter="showTooltip"
            @mouseleave="hideTooltip"
            @focus="showTooltip"
            @blur="hideTooltip"
        >
            <component :is="item.icon" class="size-4.5 shrink-0" aria-hidden="true" />
            <span :class="isCollapsed ? 'sr-only' : 'flex min-w-0 flex-1 flex-col leading-tight'">
                <span class="truncate">{{ item.label }}<span class="sr-only">, próximamente</span></span>
                <span
                    v-if="!isCollapsed"
                    aria-hidden="true"
                    class="mt-0.5 text-[10px] tracking-wide text-admin-sidebar-muted"
                >
                    Próximamente
                </span>
            </span>
        </button>

        <span
            v-if="isCollapsed && tooltipPosition"
            aria-hidden="true"
            class="pointer-events-none fixed z-50 -translate-y-1/2 rounded-[7px] bg-forest-900 px-2.5 py-1.5 text-xs whitespace-nowrap text-ivory-50 shadow-admin-tip ring-1 ring-gold-500/25"
            :style="{ top: `${tooltipPosition.top}px`, left: `${tooltipPosition.left}px` }"
        >
            {{ item.label }}<template v-if="!isAvailable"> · Próximamente</template>
        </span>
    </li>
</template>
