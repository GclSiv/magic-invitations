import { usePage } from '@inertiajs/vue3';
import { computed, type ComputedRef } from 'vue';
import { adminNavigationGroups, adminNavigationItems } from '@/config/adminNavigation';
import type { AdminNavigationItem, ResolvedAdminNavigationGroup } from '@/types/admin';
import type { AbilityName } from '@/types/inertia';

/**
 * Navegación administrativa filtrada por las capacidades compartidas en
 * `auth.can` (ShareAuthenticatedUser).
 *
 * Ocultar una entrada es solo una ayuda visual: cada ruta sigue protegida
 * por los Gates y Policies de Laravel.
 */
export function useAdminNavigation(): {
    groups: ComputedRef<ResolvedAdminNavigationGroup[]>;
} {
    const page = usePage();

    const currentPath = computed(() => normalizePath(page.url));

    function canSee(item: AdminNavigationItem): boolean {
        const capabilities = page.props.auth?.can;

        if (!capabilities) {
            return false;
        }

        return item.abilities.some((ability: AbilityName) => capabilities[ability] === true);
    }

    function isActive(item: AdminNavigationItem): boolean {
        if (item.availability !== 'available' || !item.href) {
            return false;
        }

        const target = normalizePath(item.href);

        if (target === '/admin') {
            return currentPath.value === target;
        }

        return currentPath.value === target || currentPath.value.startsWith(`${target}/`);
    }

    const groups = computed<ResolvedAdminNavigationGroup[]>(() =>
        adminNavigationGroups
            .map((group) => ({
                ...group,
                items: adminNavigationItems
                    .filter((item) => item.group === group.id && canSee(item))
                    .map((item) => ({ ...item, isActive: isActive(item) })),
            }))
            .filter((group) => group.items.length > 0),
    );

    return { groups };
}

/**
 * Ruta sin query string, hash ni barra final.
 */
function normalizePath(url: string): string {
    const path = url.split(/[?#]/)[0] ?? '';
    const trimmed = path.replace(/\/+$/, '');

    return trimmed === '' ? '/' : trimmed;
}
