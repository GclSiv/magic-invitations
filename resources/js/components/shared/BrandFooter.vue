<script setup lang="ts">
import { Heart } from '@lucide/vue';

/**
 * Pie de página corporativo: CarbaFix como empresa desarrolladora
 * de Magic Invitations. Sin posición fija: el layout lo empuja al
 * final de la pantalla cuando hay poco contenido.
 */
withDefaults(
    defineProps<{
        variant?: 'dark' | 'light';
    }>(),
    {
        variant: 'dark',
    },
);

const currentYear = new Date().getFullYear();
</script>

<template>
    <footer
        :class="[
            'flex flex-col items-center gap-1 px-6 pt-6 pb-8 text-center text-xs leading-relaxed tracking-wide',
            variant === 'dark' ? 'text-ivory-200/85' : 'text-forest-800',
        ]"
    >
        <p class="inline-flex flex-wrap items-center justify-center gap-x-1.5">
            Desarrollado con
            <Heart
                :class="[
                    'size-3.5 animate-heartbeat fill-current motion-reduce:animate-none',
                    variant === 'dark' ? 'text-gold-400' : 'text-gold-600',
                ]"
                aria-hidden="true"
            />
            <span class="sr-only">amor</span>
            por
            <span :class="['font-semibold', variant === 'dark' ? 'text-ivory-50' : 'text-forest-950']">CarbaFix</span>
        </p>
        <p>&copy; {{ currentYear }} CarbaFix. Todos los derechos reservados.</p>
    </footer>
</template>
