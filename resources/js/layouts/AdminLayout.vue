<script setup lang="ts">
import AdminBreadcrumbs from '@/components/admin/AdminBreadcrumbs.vue';
import AdminEventSelector from '@/components/admin/AdminEventSelector.vue';
import AdminMobileNavigation from '@/components/admin/AdminMobileNavigation.vue';
import AdminSidebar from '@/components/admin/AdminSidebar.vue';
import AdminTopbar from '@/components/admin/AdminTopbar.vue';
import BrandFooter from '@/components/shared/BrandFooter.vue';
import { useAdminSidebar } from '@/composables/useAdminSidebar';
import { useAdminTheme } from '@/composables/useAdminTheme';
import type { AdminBreadcrumb } from '@/types/admin';

/**
 * Layout del área administrativa (ADMIN-01A, referencias D01).
 *
 * El tema se aplica con `data-admin-theme` sobre `.admin-shell`, así que
 * nunca alcanza al login, la portada ni las invitaciones públicas.
 */
withDefaults(
    defineProps<{
        breadcrumbs?: AdminBreadcrumb[];
    }>(),
    {
        breadcrumbs: () => [{ label: 'Inicio' }],
    },
);

const { resolvedTheme } = useAdminTheme();
const { isDesktop, isCollapsed, isMobileNavigationOpen } = useAdminSidebar();
</script>

<template>
    <div
        class="admin-shell flex min-h-dvh overflow-x-clip bg-admin-canvas font-sans text-admin-ink antialiased"
        :data-admin-theme="resolvedTheme"
    >
        <a
            href="#contenido"
            class="fixed top-3 left-3 z-[60] -translate-y-[200%] rounded-full bg-admin-surface px-4 py-2 text-sm font-semibold text-admin-ink shadow-admin-pop ring-1 ring-admin-border-strong transition-transform focus:translate-y-0"
        >
            Saltar al contenido
        </a>

        <aside
            id="admin-sidebar"
            :class="[
                'sticky top-0 hidden h-dvh shrink-0 overflow-hidden border-r border-admin-sidebar-edge transition-[width] duration-300 ease-out lg:block',
                isCollapsed ? 'w-[84px]' : 'w-[260px]',
            ]"
        >
            <AdminSidebar :mode="isCollapsed ? 'collapsed' : 'expanded'" />
        </aside>

        <AdminMobileNavigation v-if="!isDesktop" />

        <div class="flex min-w-0 flex-1 flex-col" :inert="isMobileNavigationOpen || undefined">
            <AdminTopbar :breadcrumbs="breadcrumbs" />

            <div v-if="!isDesktop" class="flex flex-col gap-3 px-4 pt-4 md:flex-row md:items-center md:justify-between md:px-7 md:pt-5">
                <AdminBreadcrumbs :items="breadcrumbs" />
                <AdminEventSelector block class="md:w-auto md:max-w-[320px]" />
            </div>

            <main
                id="contenido"
                tabindex="-1"
                class="flex-1 px-4 pt-5 pb-8 focus:outline-none md:px-7 md:pt-6 lg:px-9 lg:pt-[30px] lg:pb-10"
            >
                <div class="mx-auto w-full max-w-[1440px]">
                    <slot />
                </div>
            </main>

            <BrandFooter variant="admin" />
        </div>
    </div>
</template>
