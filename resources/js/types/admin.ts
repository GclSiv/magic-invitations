import type { LucideIcon } from '@lucide/vue';
import type { AbilityName } from '@/types/inertia';

/**
 * Tipos del área administrativa (ADMIN-01A).
 */

/** Grupos de la navegación lateral, en el orden en que se muestran. */
export type AdminNavigationGroupId = 'principal' | 'diseno' | 'invitados' | 'celebracion' | 'experiencias' | 'administracion';

/**
 * Disponibilidad de un módulo.
 *
 * - `available`: tiene página Inertia real y se puede visitar.
 * - `upcoming`: se muestra deshabilitado con la etiqueta «Próximamente».
 */
export type AdminModuleAvailability = 'available' | 'upcoming';

export interface AdminNavigationItem {
    id: string;
    label: string;
    icon: LucideIcon;
    group: AdminNavigationGroupId;
    /**
     * Capacidades que permiten ver la entrada: basta con una.
     * Solo controla la visibilidad; Laravel sigue autorizando cada ruta.
     */
    abilities: readonly AbilityName[];
    availability: AdminModuleAvailability;
    /** Ruta de una página Inertia. Solo para módulos disponibles. */
    href?: string;
}

export interface AdminNavigationGroup {
    id: AdminNavigationGroupId;
    label: string;
}

/** Entrada ya filtrada por permisos y con su estado activo resuelto. */
export interface ResolvedAdminNavigationItem extends AdminNavigationItem {
    isActive: boolean;
}

export interface ResolvedAdminNavigationGroup extends AdminNavigationGroup {
    items: ResolvedAdminNavigationItem[];
}

export interface AdminBreadcrumb {
    label: string;
    href?: string;
}

/** Preferencia visual guardada en el navegador (nunca datos de sesión). */
export type AdminThemePreference = 'light' | 'dark' | 'system';

export type AdminResolvedTheme = 'light' | 'dark';

/** Presentación de la navegación lateral. */
export type AdminSidebarMode = 'expanded' | 'collapsed' | 'drawer';
