<script setup lang="ts">
import { useId } from 'vue';
import AdminSidebarItem from '@/components/admin/AdminSidebarItem.vue';
import type { AdminSidebarMode, ResolvedAdminNavigationGroup } from '@/types/admin';

/**
 * Grupo de la navegación lateral. En el riel contraído el título queda
 * solo para lectores de pantalla y los grupos se separan con una línea.
 */
defineProps<{
    group: ResolvedAdminNavigationGroup;
    mode: AdminSidebarMode;
    isFirst: boolean;
}>();

const headingId = useId();
</script>

<template>
    <div role="group" :aria-labelledby="headingId">
        <div
            v-if="mode === 'collapsed' && !isFirst"
            aria-hidden="true"
            class="mx-auto mb-2 h-px w-8 bg-admin-sidebar-line"
        />
        <p
            :id="headingId"
            :class="
                mode === 'collapsed'
                    ? 'sr-only'
                    : 'px-3 pb-1.5 text-[11px] font-semibold tracking-[0.14em] text-admin-sidebar-group uppercase'
            "
        >
            {{ group.label }}
        </p>
        <ul :class="['flex flex-col', mode === 'collapsed' ? 'gap-1.5' : 'gap-0.5']">
            <AdminSidebarItem v-for="item in group.items" :key="item.id" :item="item" :mode="mode" />
        </ul>
    </div>
</template>
