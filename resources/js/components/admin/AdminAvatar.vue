<script setup lang="ts">
import { computed } from 'vue';

/**
 * Avatar con las iniciales del nombre real del usuario.
 * Es decorativo: el nombre siempre aparece como texto junto a él o en
 * el nombre accesible del botón que lo contiene.
 */
const props = withDefaults(
    defineProps<{
        name: string;
        size?: 'sm' | 'md' | 'lg';
        tone?: 'forest' | 'sage';
    }>(),
    {
        size: 'md',
        tone: 'forest',
    },
);

const initials = computed(() => {
    const words = props.name.trim().split(/\s+/u).filter(Boolean);
    const letters = words.length > 1 ? [words[0], words[words.length - 1]] : [words[0]];

    return letters
        .map((word) => Array.from(word ?? '')[0] ?? '')
        .join('')
        .toLocaleUpperCase('es');
});
</script>

<template>
    <span
        aria-hidden="true"
        :class="[
            'flex shrink-0 items-center justify-center rounded-full font-semibold select-none',
            size === 'sm' && 'size-9 text-sm',
            size === 'md' && 'size-10 text-sm',
            size === 'lg' && 'size-11 text-[17px]',
            tone === 'forest' ? 'bg-admin-primary text-admin-on-primary' : 'bg-admin-avatar text-ivory-50',
        ]"
    >
        {{ initials || '·' }}
    </span>
</template>
