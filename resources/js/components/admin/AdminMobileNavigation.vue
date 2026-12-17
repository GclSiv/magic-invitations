<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { onKeyStroke, useScrollLock } from '@vueuse/core';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AdminSidebar from '@/components/admin/AdminSidebar.vue';
import { focusableElements } from '@/composables/useAdminDisclosure';
import { useAdminSidebar } from '@/composables/useAdminSidebar';

/**
 * Menú lateral temporal para móvil y tablet vertical.
 *
 * Reutiliza AdminSidebar (misma configuración que escritorio). Diálogo
 * modal con overlay: bloquea el desplazamiento del fondo, mantiene el
 * foco dentro, se cierra con el botón, Escape, el overlay o al navegar,
 * y devuelve el foco al botón que lo abrió.
 */
const { isMobileNavigationOpen, closeMobileNavigation } = useAdminSidebar();

const panel = ref<HTMLElement | null>(null);
const closeButton = ref<HTMLButtonElement | null>(null);
const isBodyLocked = useScrollLock(typeof document === 'undefined' ? null : document.body);

let previouslyFocused: HTMLElement | null = null;

watch(isMobileNavigationOpen, async (isOpen) => {
    isBodyLocked.value = isOpen;

    if (isOpen) {
        previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        await nextTick();
        closeButton.value?.focus();

        return;
    }

    previouslyFocused?.focus();
    previouslyFocused = null;
});

onKeyStroke('Escape', () => {
    if (isMobileNavigationOpen.value) {
        closeMobileNavigation();
    }
});

function trapFocus(event: KeyboardEvent): void {
    if (event.key !== 'Tab') {
        return;
    }

    const items = focusableElements(panel.value);
    const first = items[0];
    const last = items[items.length - 1];

    if (!first || !last) {
        return;
    }

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

const stopListeningToNavigation = router.on('navigate', () => {
    // Al elegir una ruta el foco va al contenido nuevo, no al botón.
    previouslyFocused = null;
    closeMobileNavigation();
});

onBeforeUnmount(() => {
    stopListeningToNavigation();
    isBodyLocked.value = false;
});
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-200 ease-out"
        enter-from-class="opacity-0"
        leave-active-class="transition-opacity duration-150 ease-in"
        leave-to-class="opacity-0"
    >
        <div
            v-if="isMobileNavigationOpen"
            aria-hidden="true"
            class="fixed inset-0 z-40 bg-forest-950/55 backdrop-blur-[2px] lg:hidden"
            @click="closeMobileNavigation"
        />
    </Transition>

    <Transition
        enter-active-class="transition-transform duration-250 ease-out"
        enter-from-class="-translate-x-full"
        leave-active-class="transition-transform duration-200 ease-in"
        leave-to-class="-translate-x-full"
    >
        <div
            v-if="isMobileNavigationOpen"
            id="admin-mobile-navigation"
            ref="panel"
            role="dialog"
            aria-modal="true"
            aria-label="Menú de navegación"
            class="fixed inset-y-0 left-0 z-50 flex w-[min(300px,86vw)] flex-col bg-admin-sidebar pt-[env(safe-area-inset-top)] pl-[env(safe-area-inset-left)] shadow-admin-pop lg:hidden"
            @keydown="trapFocus"
        >
            <AdminSidebar mode="drawer">
                <template #header-action>
                    <button
                        ref="closeButton"
                        type="button"
                        class="-mr-2 inline-flex size-11 shrink-0 items-center justify-center rounded-[10px] text-admin-sidebar-ink transition-colors hover:bg-white/8 focus-visible:outline-2"
                        aria-label="Cerrar menú"
                        @click="closeMobileNavigation"
                    >
                        <X class="size-5" aria-hidden="true" />
                    </button>
                </template>
            </AdminSidebar>
        </div>
    </Transition>
</template>
