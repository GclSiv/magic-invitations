<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, useId } from 'vue';
import { useAdminTheme } from '@/composables/useAdminTheme';
import type { AdminThemePreference } from '@/types/admin';

/**
 * Control del tema administrativo.
 *
 * - `button`: botón de icono que alterna Claro → Oscuro → Sistema.
 * - `segmented`: grupo de opciones (radio) para el menú de usuario.
 */
const props = withDefaults(
    defineProps<{
        layout?: 'button' | 'segmented';
        tone?: 'surface' | 'sidebar';
    }>(),
    {
        layout: 'button',
        tone: 'surface',
    },
);

const { preference, setPreference, cyclePreference } = useAdminTheme();

const options: ReadonlyArray<{ value: AdminThemePreference; label: string; icon: LucideIcon }> = [
    { value: 'light', label: 'Claro', icon: Sun },
    { value: 'dark', label: 'Oscuro', icon: Moon },
    { value: 'system', label: 'Sistema', icon: Monitor },
];

const current = computed(() => options.find((option) => option.value === preference.value) ?? options[2]!);
const next = computed(() => options[(options.indexOf(current.value) + 1) % options.length]!);

const groupName = useId();

const buttonClasses = computed(() =>
    props.tone === 'sidebar'
        ? 'text-ivory-50 hover:bg-white/8'
        : 'border border-admin-border-strong text-admin-ink hover:bg-admin-hover',
);
</script>

<template>
    <button
        v-if="layout === 'button'"
        type="button"
        :class="[
            'inline-flex size-11 shrink-0 items-center justify-center rounded-admin-control transition-colors duration-200 focus-visible:outline-2 lg:size-10',
            buttonClasses,
        ]"
        :aria-label="`Tema: ${current.label}. Cambiar a ${next.label.toLowerCase()}`"
        :title="`Tema: ${current.label}`"
        @click="cyclePreference"
    >
        <component :is="current.icon" class="size-4.5" aria-hidden="true" />
    </button>

    <fieldset v-else class="min-w-0">
        <legend class="px-2.5 pb-1.5 text-[11px] font-semibold tracking-[0.12em] text-admin-label uppercase">Tema</legend>
        <div class="grid grid-cols-3 gap-1 rounded-[10px] bg-admin-canvas p-1">
            <label
                v-for="option in options"
                :key="option.value"
                :class="[
                    'flex min-h-10 cursor-pointer flex-col items-center justify-center gap-0.5 rounded-admin-item text-xs font-medium transition-colors duration-200 has-focus-visible:outline-2 has-focus-visible:outline-[var(--admin-focus)]',
                    preference === option.value
                        ? 'bg-admin-surface text-admin-ink shadow-admin-card ring-1 ring-admin-border'
                        : 'text-admin-ink-muted hover:text-admin-ink',
                ]"
            >
                <input
                    type="radio"
                    class="sr-only"
                    :name="groupName"
                    :value="option.value"
                    :checked="preference === option.value"
                    @change="setPreference(option.value)"
                />
                <component :is="option.icon" class="size-4" aria-hidden="true" />
                {{ option.label }}
            </label>
        </div>
    </fieldset>
</template>
