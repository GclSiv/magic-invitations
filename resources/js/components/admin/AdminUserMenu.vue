<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref, useId } from 'vue';
import AdminAvatar from '@/components/admin/AdminAvatar.vue';
import AdminThemeToggle from '@/components/admin/AdminThemeToggle.vue';
import LogoutButton from '@/components/shared/LogoutButton.vue';
import { useAdminDisclosure } from '@/composables/useAdminDisclosure';

/**
 * Menú de usuario de la barra superior (referencia d01-perfil).
 * Muestra datos reales de `auth.user`; no enlaza páginas inexistentes.
 */
withDefaults(
    defineProps<{
        tone?: 'surface' | 'sidebar';
    }>(),
    {
        tone: 'surface',
    },
);

const page = usePage();
const user = computed(() => page.props.auth?.user);

const trigger = ref<HTMLElement | null>(null);
const panel = ref<HTMLElement | null>(null);
const panelId = useId();
const { isOpen, toggle, onPanelKeydown } = useAdminDisclosure(trigger, panel);
</script>

<template>
    <div v-if="user" class="relative">
        <button
            ref="trigger"
            type="button"
            class="flex size-11 items-center justify-center rounded-full transition-shadow duration-200 hover:ring-2 hover:ring-admin-accent/50 focus-visible:outline-2 lg:size-10"
            :aria-expanded="isOpen"
            :aria-controls="panelId"
            :aria-label="`Menú de usuario: ${user.name}`"
            @click="toggle"
        >
            <AdminAvatar :name="user.name" :size="tone === 'sidebar' ? 'sm' : 'md'" :tone="tone === 'sidebar' ? 'sage' : 'forest'" />
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="-translate-y-1 opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-show="isOpen"
                :id="panelId"
                ref="panel"
                class="admin-popover absolute top-full right-0 z-40 mt-2 w-[300px] max-w-[calc(100vw-1.5rem)] rounded-xl border border-admin-border-strong bg-admin-surface p-2 text-admin-ink shadow-admin-pop"
                @keydown="onPanelKeydown"
            >
                <div class="flex items-center gap-3 p-2.5">
                    <AdminAvatar :name="user.name" size="lg" />
                    <div class="min-w-0 leading-snug">
                        <p class="truncate font-semibold" :title="user.name">{{ user.name }}</p>
                        <p class="truncate text-xs text-admin-ink-muted">Sesión administrativa</p>
                    </div>
                </div>
                <p
                    class="mx-2.5 mb-1.5 inline-flex max-w-[calc(100%-1.25rem)] rounded-full bg-admin-role px-2.5 py-1 text-xs font-semibold text-admin-role-ink"
                >
                    <span class="truncate">Rol: {{ user.roleLabel }}</span>
                </p>

                <div aria-hidden="true" class="mx-1 my-1.5 h-px bg-admin-border" />

                <AdminThemeToggle layout="segmented" />

                <div aria-hidden="true" class="mx-1 my-1.5 h-px bg-admin-border" />

                <LogoutButton variant="menu" />
            </div>
        </Transition>
    </div>
</template>
