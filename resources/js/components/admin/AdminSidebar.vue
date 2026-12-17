<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminAvatar from '@/components/admin/AdminAvatar.vue';
import AdminBrand from '@/components/admin/AdminBrand.vue';
import AdminSidebarGroup from '@/components/admin/AdminSidebarGroup.vue';
import LogoutButton from '@/components/shared/LogoutButton.vue';
import { useAdminNavigation } from '@/composables/useAdminNavigation';
import type { AdminSidebarMode } from '@/types/admin';

/**
 * Contenido de la navegación lateral, compartido por la barra fija de
 * escritorio (expandida o contraída) y por el menú móvil.
 *
 * Encabezado y perfil quedan fijos; solo la lista central se desplaza,
 * de modo que ambos siguen accesibles en pantallas de poca altura.
 */
const props = defineProps<{
    mode: AdminSidebarMode;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const { groups } = useAdminNavigation();

const isCollapsed = computed(() => props.mode === 'collapsed');
</script>

<template>
    <div class="admin-sidebar-region flex h-full min-h-0 flex-col bg-admin-sidebar text-ivory-50">
        <div
            :class="[
                'flex shrink-0 items-center border-b border-admin-sidebar-line',
                isCollapsed ? 'justify-center px-2 pt-[18px] pb-4' : 'gap-2 px-6 pt-[26px] pb-[22px]',
            ]"
        >
            <AdminBrand :compact="isCollapsed" class="flex-1" />
            <slot name="header-action" />
        </div>

        <nav
            aria-label="Navegación administrativa"
            class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto overscroll-contain py-[18px] [scrollbar-color:rgb(212_175_55/0.35)_transparent] [scrollbar-width:thin]"
            :class="isCollapsed ? 'px-2' : 'px-4'"
        >
            <AdminSidebarGroup
                v-for="(group, index) in groups"
                :key="group.id"
                :group="group"
                :mode="mode"
                :is-first="index === 0"
            />
        </nav>

        <div
            v-if="user"
            :class="[
                'flex shrink-0 border-t border-admin-sidebar-line',
                isCollapsed ? 'flex-col items-center gap-2 px-2 py-3' : 'items-center gap-2.5 px-4 pt-3 pb-4',
                mode === 'drawer' && 'pb-[max(1rem,env(safe-area-inset-bottom))]',
            ]"
        >
            <AdminAvatar :name="user.name" size="sm" tone="sage" />
            <div v-if="!isCollapsed" class="min-w-0 flex-1 leading-tight">
                <p class="truncate text-sm font-semibold" :title="user.name">{{ user.name }}</p>
                <p class="truncate text-xs text-admin-sidebar-muted">{{ user.roleLabel }}</p>
            </div>
            <p v-else class="sr-only">{{ user.name }}, {{ user.roleLabel }}</p>
            <LogoutButton variant="icon" />
        </div>
    </div>
</template>
