<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { AdminBreadcrumb } from '@/types/admin';

/**
 * Ruta de navegación de la página actual. El último elemento es la
 * página actual y nunca es un enlace.
 */
defineProps<{
    items: AdminBreadcrumb[];
}>();
</script>

<template>
    <nav aria-label="Ruta de navegación" class="min-w-0">
        <ol class="flex min-w-0 items-center gap-1.5 text-[13px] text-admin-ink-muted">
            <li v-for="(item, index) in items" :key="`${index}-${item.label}`" class="flex min-w-0 items-center gap-1.5">
                <span v-if="index > 0" aria-hidden="true" class="mx-0.5">/</span>
                <span
                    v-if="index === items.length - 1"
                    aria-current="page"
                    class="truncate font-semibold text-admin-ink"
                >
                    {{ item.label }}
                </span>
                <Link
                    v-else-if="item.href"
                    :href="item.href"
                    class="truncate rounded-sm transition-colors hover:text-admin-ink focus-visible:outline-2"
                >
                    {{ item.label }}
                </Link>
                <span v-else class="truncate">{{ item.label }}</span>
            </li>
        </ol>
    </nav>
</template>
