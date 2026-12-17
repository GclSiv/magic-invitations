import { useMediaQuery, useStorage } from '@vueuse/core';
import { computed, ref, watch, type ComputedRef, type Ref } from 'vue';

/**
 * Estado de la navegación lateral.
 *
 * - Escritorio (≥ 1024 px): barra fija expandida o contraída. La
 *   preferencia se guarda en el navegador; sin preferencia, se expande
 *   desde 1360 px y se contrae en laptops y tablets horizontales.
 * - Móvil y tablet vertical (< 1024 px): menú lateral temporal. Su
 *   estado nunca se guarda y es independiente de la preferencia anterior.
 */
export const ADMIN_SIDEBAR_STORAGE_KEY = 'magic-invitations:admin-sidebar';

export const ADMIN_DESKTOP_QUERY = '(min-width: 1024px)';

const ADMIN_WIDE_QUERY = '(min-width: 1360px)';

type StoredSidebarState = 'expanded' | 'collapsed';

let sharedState:
    | {
          isDesktop: Ref<boolean>;
          isCollapsed: ComputedRef<boolean>;
          isMobileNavigationOpen: Ref<boolean>;
          toggleCollapsed: () => void;
      }
    | undefined;

function createState(): NonNullable<typeof sharedState> {
    const isDesktop = useMediaQuery(ADMIN_DESKTOP_QUERY);
    const isWide = useMediaQuery(ADMIN_WIDE_QUERY);
    const stored = useStorage<string>(ADMIN_SIDEBAR_STORAGE_KEY, '', undefined, { writeDefaults: false });
    const isMobileNavigationOpen = ref(false);

    const isCollapsed = computed<boolean>(() => {
        if (stored.value === 'collapsed' || stored.value === 'expanded') {
            return stored.value === 'collapsed';
        }

        return !isWide.value;
    });

    function toggleCollapsed(): void {
        const next: StoredSidebarState = isCollapsed.value ? 'expanded' : 'collapsed';
        stored.value = next;
    }

    watch(isDesktop, (desktop) => {
        if (desktop) {
            isMobileNavigationOpen.value = false;
        }
    });

    return { isDesktop, isCollapsed, isMobileNavigationOpen, toggleCollapsed };
}

export function useAdminSidebar(): NonNullable<typeof sharedState> & {
    openMobileNavigation: () => void;
    closeMobileNavigation: () => void;
} {
    sharedState ??= createState();

    const state = sharedState;

    return {
        ...state,
        openMobileNavigation: () => {
            state.isMobileNavigationOpen.value = true;
        },
        closeMobileNavigation: () => {
            state.isMobileNavigationOpen.value = false;
        },
    };
}
