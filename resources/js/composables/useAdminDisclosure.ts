import { router } from '@inertiajs/vue3';
import { onClickOutside, onKeyStroke } from '@vueuse/core';
import { nextTick, onBeforeUnmount, ref, type Ref } from 'vue';

/**
 * Comportamiento común de los desplegables de la barra superior
 * (menú de usuario y selector de evento): patrón «disclosure».
 *
 * - Se cierra al pulsar fuera, con Escape y al navegar con Inertia.
 * - Al abrir enfoca el primer control; al cerrar con teclado devuelve
 *   el foco al botón que lo abrió.
 * - Flechas arriba/abajo, Inicio y Fin recorren los controles del panel.
 *
 * Todos los listeners se eliminan al desmontar el componente.
 */
const focusableSelector = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

export function focusableElements(container: HTMLElement | null | undefined): HTMLElement[] {
    if (!container) {
        return [];
    }

    return Array.from(container.querySelectorAll<HTMLElement>(focusableSelector)).filter(
        (element) => !element.hasAttribute('inert') && element.getClientRects().length > 0,
    );
}

export function useAdminDisclosure(trigger: Ref<HTMLElement | null>, panel: Ref<HTMLElement | null>): {
    isOpen: Ref<boolean>;
    open: () => Promise<void>;
    close: (options?: { restoreFocus?: boolean }) => void;
    toggle: () => void;
    onPanelKeydown: (event: KeyboardEvent) => void;
} {
    const isOpen = ref(false);

    async function open(): Promise<void> {
        isOpen.value = true;
        await nextTick();
        focusableElements(panel.value)[0]?.focus();
    }

    function close(options: { restoreFocus?: boolean } = {}): void {
        if (!isOpen.value) {
            return;
        }

        isOpen.value = false;

        if (options.restoreFocus) {
            trigger.value?.focus();
        }
    }

    function toggle(): void {
        if (isOpen.value) {
            close();
        } else {
            void open();
        }
    }

    function onPanelKeydown(event: KeyboardEvent): void {
        const items = focusableElements(panel.value);
        const target = event.target;

        // Los grupos de radio conservan su navegación nativa con flechas.
        if (target instanceof HTMLInputElement && target.type === 'radio' && event.key.startsWith('Arrow')) {
            return;
        }

        if (items.length === 0) {
            return;
        }

        const current = items.indexOf(document.activeElement as HTMLElement);
        let next: HTMLElement | undefined;

        switch (event.key) {
            case 'ArrowDown':
                next = items[(current + 1) % items.length];
                break;
            case 'ArrowUp':
                next = items[(current - 1 + items.length) % items.length];
                break;
            case 'Home':
                next = items[0];
                break;
            case 'End':
                next = items[items.length - 1];
                break;
            case 'Tab':
                // Salir del panel con Tab lo cierra sin robar el foco.
                if ((event.shiftKey && current === 0) || (!event.shiftKey && current === items.length - 1)) {
                    close();
                }

                return;
            default:
                return;
        }

        event.preventDefault();
        next?.focus();
    }

    onClickOutside(panel, () => close(), { ignore: [trigger] });

    onKeyStroke('Escape', () => {
        if (isOpen.value) {
            close({ restoreFocus: true });
        }
    });

    const stopListeningToNavigation = router.on('navigate', () => close());

    onBeforeUnmount(stopListeningToNavigation);

    return { isOpen, open, close, toggle, onPanelKeydown };
}
