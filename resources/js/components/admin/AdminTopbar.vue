<script setup lang="ts">
import { Bell, Menu, PanelLeftClose, PanelLeftOpen, Search } from '@lucide/vue';
import AdminBrand from '@/components/admin/AdminBrand.vue';
import AdminBreadcrumbs from '@/components/admin/AdminBreadcrumbs.vue';
import AdminEventSelector from '@/components/admin/AdminEventSelector.vue';
import AdminThemeToggle from '@/components/admin/AdminThemeToggle.vue';
import AdminUserMenu from '@/components/admin/AdminUserMenu.vue';
import { useAdminSidebar } from '@/composables/useAdminSidebar';
import type { AdminBreadcrumb } from '@/types/admin';

/**
 * Barra superior del área administrativa.
 *
 * - Escritorio (≥ 1024 px): 72 px sobre superficie clara, con control de
 *   la barra lateral, ruta, selector de evento, tema y usuario. Búsqueda
 *   y notificaciones se muestran deshabilitadas («Próximamente»).
 * - Móvil y tablet vertical: barra verde con botón de menú, marca, tema
 *   y usuario (referencias d01-movil y d01-tablet-vertical).
 */
defineProps<{
    breadcrumbs: AdminBreadcrumb[];
}>();

const { isDesktop, isCollapsed, isMobileNavigationOpen, toggleCollapsed, openMobileNavigation } = useAdminSidebar();
</script>

<template>
    <header
        v-if="!isDesktop"
        class="sticky top-0 z-30 flex h-[calc(60px+env(safe-area-inset-top))] shrink-0 items-center gap-3 bg-admin-sidebar px-4 pt-[env(safe-area-inset-top)] text-ivory-50 md:h-[calc(76px+env(safe-area-inset-top))] md:px-7"
    >
        <button
            type="button"
            class="admin-sidebar-region -ml-1.5 inline-flex size-11 shrink-0 items-center justify-center rounded-[10px] transition-colors hover:bg-white/8 focus-visible:outline-2 md:size-12"
            aria-label="Abrir menú de navegación"
            aria-controls="admin-mobile-navigation"
            :aria-expanded="isMobileNavigationOpen"
            @click="openMobileNavigation"
        >
            <Menu class="size-5" aria-hidden="true" />
        </button>
        <AdminBrand :subtitle="false" class="min-w-0 flex-1" />
        <div class="admin-sidebar-region flex shrink-0 items-center gap-1.5">
            <AdminThemeToggle tone="sidebar" />
            <AdminUserMenu tone="sidebar" />
        </div>
    </header>

    <header
        v-else
        class="sticky top-0 z-30 flex h-[72px] shrink-0 items-center gap-4 border-b border-admin-border bg-admin-surface px-8"
    >
        <button
            type="button"
            class="-ml-2 inline-flex size-10 shrink-0 items-center justify-center rounded-admin-control text-admin-ink-muted transition-colors hover:bg-admin-hover hover:text-admin-ink focus-visible:outline-2"
            :aria-label="isCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral'"
            :title="isCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral'"
            aria-controls="admin-sidebar"
            :aria-expanded="!isCollapsed"
            @click="toggleCollapsed"
        >
            <PanelLeftOpen v-if="isCollapsed" class="size-4.5" aria-hidden="true" />
            <PanelLeftClose v-else class="size-4.5" aria-hidden="true" />
        </button>

        <AdminBreadcrumbs :items="breadcrumbs" class="shrink" />

        <div class="ml-auto flex min-w-0 items-center gap-2.5">
            <AdminEventSelector />

            <button
                type="button"
                aria-disabled="true"
                class="hidden h-10 w-[240px] cursor-not-allowed items-center gap-2 rounded-admin-control border border-admin-border-strong px-3 text-sm text-admin-ink-subtle focus-visible:outline-2 xl:flex 2xl:w-[280px]"
                title="La búsqueda estará disponible próximamente"
                @click.prevent
            >
                <Search class="size-4.5 shrink-0" aria-hidden="true" />
                <span class="flex-1 truncate text-left">Buscar en el panel…</span>
                <span class="rounded-full bg-admin-pill px-2 py-0.5 text-[10px] font-semibold text-admin-pill-ink">Próximamente</span>
            </button>

            <button
                type="button"
                aria-disabled="true"
                class="inline-flex size-10 shrink-0 cursor-not-allowed items-center justify-center rounded-admin-control border border-admin-border-strong text-admin-ink-subtle focus-visible:outline-2"
                aria-label="Notificaciones, próximamente"
                title="Notificaciones · Próximamente"
                @click.prevent
            >
                <Bell class="size-4.5" aria-hidden="true" />
            </button>

            <AdminThemeToggle />
            <AdminUserMenu />
        </div>
    </header>
</template>
