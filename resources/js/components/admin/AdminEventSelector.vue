<script setup lang="ts">
import { CalendarPlus, ChevronDown } from '@lucide/vue';
import { ref, useId } from 'vue';
import { useAdminDisclosure } from '@/composables/useAdminDisclosure';

/**
 * Selector de evento en estado provisional (referencia d01-selector).
 *
 * Hasta ADMIN-01B no consulta eventos ni guarda una selección: muestra
 * el estado neutral «Sin evento seleccionado» y explica cuándo estará
 * disponible. No hay datos de demostración.
 */
withDefaults(
    defineProps<{
        block?: boolean;
    }>(),
    {
        block: false,
    },
);

const trigger = ref<HTMLElement | null>(null);
const panel = ref<HTMLElement | null>(null);
const panelId = useId();
const { isOpen, toggle, onPanelKeydown } = useAdminDisclosure(trigger, panel);
</script>

<template>
    <div :class="['relative', block ? 'w-full' : 'min-w-0']">
        <button
            ref="trigger"
            type="button"
            :class="[
                'flex min-h-11 items-center gap-2.5 rounded-admin-control border border-admin-border-strong bg-admin-surface px-3.5 text-sm text-admin-ink-subtle transition-colors duration-200 hover:bg-admin-hover focus-visible:outline-2 lg:min-h-10',
                block ? 'w-full' : 'max-w-[260px]',
            ]"
            :aria-expanded="isOpen"
            :aria-controls="panelId"
            @click="toggle"
        >
            <span aria-hidden="true" class="size-2 shrink-0 rounded-full border border-admin-ink-subtle" />
            <span class="min-w-0 flex-1 truncate text-left">
                <span class="sr-only">Evento activo: </span>Sin evento seleccionado
            </span>
            <ChevronDown
                :class="['size-4 shrink-0 transition-transform duration-200', isOpen && 'rotate-180']"
                aria-hidden="true"
            />
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="-translate-y-1 opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-show="isOpen"
                :id="panelId"
                ref="panel"
                :class="[
                    'admin-popover absolute top-full z-40 mt-2 rounded-xl border border-admin-border-strong bg-admin-surface p-2.5 text-admin-ink shadow-admin-pop',
                    block ? 'inset-x-0' : 'right-0 w-[380px] max-w-[calc(100vw-1.5rem)]',
                ]"
                @keydown="onPanelKeydown"
            >
                <p class="px-2 pt-1 pb-1.5 text-[11px] font-semibold tracking-[0.12em] text-admin-label uppercase">Eventos</p>
                <p class="px-2 pb-2 text-[13px] leading-relaxed text-admin-ink-muted">
                    Aún no hay un evento seleccionado. La selección de eventos se habilitará junto con el módulo
                    <span class="font-semibold text-admin-ink">Mis eventos</span>.
                </p>

                <div aria-hidden="true" class="mx-1 my-1.5 h-px bg-admin-border" />

                <button
                    type="button"
                    aria-disabled="true"
                    class="flex min-h-11 w-full cursor-not-allowed items-center gap-2.5 rounded-admin-control px-2.5 text-left text-sm font-semibold text-admin-success/80 focus-visible:outline-2"
                    @click.prevent
                >
                    <CalendarPlus class="size-4" aria-hidden="true" />
                    <span class="flex-1">Crear evento<span class="sr-only">, próximamente</span></span>
                    <span
                        aria-hidden="true"
                        class="rounded-full bg-admin-pill px-2 py-0.5 text-[10px] font-semibold text-admin-pill-ink"
                    >
                        Próximamente
                    </span>
                </button>
            </div>
        </Transition>
    </div>
</template>
